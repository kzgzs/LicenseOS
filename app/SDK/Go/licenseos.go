/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */
// LicenseOS Go SDK v1.0
//
// 适用于：Go Script、Go Source Code
//
// 使用方法：
//   import "github.com/yourorg/licenseos-sdk-go"
//
//   client := licenseos.New("https://your-api.com", "your-api-key")
//   result, _ := client.Activate("LICENSE-KEY", "my-domain.com")
//   if client.IsValid() { /* 允许使用 */ }
package licenseos

import (
	"archive/zip"
	"bytes"
	"crypto/sha256"
	"encoding/json"
	"fmt"
	"io"
	"net/http"
	"os"
	"path/filepath"
	"strings"
	"time"
)

// LICENSEOS-CONFIG-BEGIN（一键注入时平台填实；干净包为空，不启用）
var ConfigJSON = ""
var ManifestJSON = ""
// LICENSEOS-CONFIG-END

// Tampered：入口钩子检测到 SDK 被改/被删时置真；IsValid 拒绝、上报标记
var Tampered bool

// VerifySDK：入口钩子调用，校验 SDK 文件存在且哈希与注入时一致
func VerifySDK(path, expected string) bool {
	data, err := os.ReadFile(path)
	if err != nil {
		return false
	}
	return fmt.Sprintf("%x", sha256.Sum256(data)) == expected
}

// Run 防篡改上报：配置块自哈希（编译态常量），每日限频；被改/被删即平台标记篡改冻结。
func Run() {
	if ConfigJSON == "" {
		return
	}
	var cfg map[string]interface{}
	if json.Unmarshal([]byte(ConfigJSON), &cfg) != nil {
		return
	}
	api, _ := cfg["api_url"].(string)
	key, _ := cfg["api_key"].(string)
	slug, _ := cfg["slug"].(string)
	hash := fmt.Sprintf("%x", sha256.Sum256([]byte(ConfigJSON)))
	if Tampered {
		hash = "sdk-tampered"
	}
	keyHash := fmt.Sprintf("%x", sha256.Sum256([]byte(key)))
	body, _ := json.Marshal(map[string]string{"domain": hostname(), "code_hash": hash, "api_key_hash": keyHash, "product_slug": slug, "fingerprint": fmt.Sprintf("%x", sha256.Sum256([]byte(hostname()+"|"+slug)))})
	for {
		req, _ := http.NewRequest("POST", strings.TrimRight(api, "/")+"/integrity/report", bytes.NewReader(body))
		req.Header.Set("Content-Type", "application/json")
		req.Header.Set("X-API-KEY", key)
		resp, err := http.DefaultClient.Do(req)
		if err == nil {
			io.Copy(io.Discard, resp.Body)
			resp.Body.Close()
		}
		time.Sleep(24 * time.Hour)
	}
}

func hostname() string {
	h, err := os.Hostname()
	if err != nil {
		return "localhost"
	}
	return h
}

// CheckUpdate 检查平台是否有新版本（手动更新机制）
func (c *Client) CheckUpdate(currentVersion string) (map[string]interface{}, error) {
	slug := ""
	if ConfigJSON != "" {
		var cfg map[string]interface{}
		if json.Unmarshal([]byte(ConfigJSON), &cfg) == nil {
			slug, _ = cfg["slug"].(string)
		}
	}
	endpoint := "/api/v2/update/check?product=" + slug + "&version=" + currentVersion + "&license_key=" + c.LicenseKey
	req, _ := http.NewRequest("GET", c.APIUrl+endpoint, nil)
	req.Header.Set("X-API-KEY", c.APIKey)
	resp, err := (&http.Client{Timeout: 15 * time.Second}).Do(req)
	if err != nil {
		return nil, err
	}
	defer resp.Body.Close()
	body, _ := io.ReadAll(resp.Body)
	var result map[string]interface{}
	json.Unmarshal(body, &result)
	return result, nil
}

// ApplyUpdate 下载最新包并解压覆盖到 destDir（授权状态文件不在包内，自动保留）
func ApplyUpdate(downloadURL, destDir string) error {
	resp, err := http.Get(downloadURL)
	if err != nil {
		return err
	}
	defer resp.Body.Close()
	if resp.StatusCode != 200 {
		return fmt.Errorf("下载更新包失败：HTTP %d", resp.StatusCode)
	}
	tmp, err := os.CreateTemp("", "losupd-*.zip")
	if err != nil {
		return err
	}
	defer os.Remove(tmp.Name())
	if _, err := io.Copy(tmp, resp.Body); err != nil {
		tmp.Close()
		return err
	}
	tmp.Close()
	zr, err := zip.OpenReader(tmp.Name())
	if err != nil {
		return err
	}
	defer zr.Close()
	cleanDest := filepath.Clean(destDir)
	for _, f := range zr.File {
		target := filepath.Join(cleanDest, f.Name)
		if !strings.HasPrefix(target, cleanDest+string(os.PathSeparator)) {
			continue // 防目录穿越
		}
		if f.FileInfo().IsDir() {
			os.MkdirAll(target, 0755)
			continue
		}
		os.MkdirAll(filepath.Dir(target), 0755)
		rc, err := f.Open()
		if err != nil {
			return err
		}
		out, err := os.OpenFile(target, os.O_CREATE|os.O_WRONLY|os.O_TRUNC, 0644)
		if err != nil {
			rc.Close()
			return err
		}
		_, err = io.Copy(out, rc)
		out.Close()
		rc.Close()
		if err != nil {
			return err
		}
	}
	return nil
}

type Client struct {
	APIUrl     string
	APIKey     string
	LicenseKey string
	CacheTTL   time.Duration
	lastCheck  map[string]interface{}
	cacheFile  string
	dataFile   string
}

func New(apiUrl, apiKey string) *Client {
	c := &Client{
		APIUrl:    strings.TrimRight(apiUrl, "/"),
		APIKey:    apiKey,
		CacheTTL:  12 * time.Hour,
		dataFile:  os.TempDir() + "/.licenseos_data.json",
		cacheFile: os.TempDir() + "/.licenseos_cache",
	}
	c.loadData()
	return c
}

func (c *Client) Activate(licenseKey, domain string) (map[string]interface{}, error) {
	c.LicenseKey = licenseKey
	result, err := c.apiPost("/api/v2/license/activate", map[string]interface{}{
		"license_key": licenseKey,
		"domain":      domain,
	})
	if err != nil {
		return nil, err
	}
	if status, ok := result["status"].(string); ok && (status == "valid" || status == "active") {
		c.saveData()
	}
	return result, nil
}

func (c *Client) IsValid() bool {
	if Tampered {
		return false
	}
	if c.LicenseKey == "" {
		return false
	}
	payload := map[string]interface{}{"license_key": c.LicenseKey}
	if ConfigJSON != "" {
		var cfg map[string]interface{}
		if json.Unmarshal([]byte(ConfigJSON), &cfg) == nil {
			if slug, _ := cfg["slug"].(string); slug != "" {
				payload["product"] = slug
				payload["fingerprint"] = fmt.Sprintf("%x", sha256.Sum256([]byte(hostname()+"|"+slug)))
			}
		}
	}
	result, err := c.apiPost("/api/v2/license/check", payload)
	if err != nil {
		return false
	}
	c.lastCheck = result
	status, _ := result["status"].(string)
	return status == "valid"
}

func (c *Client) Deactivate(domain string) (map[string]interface{}, error) {
	result, err := c.apiPost("/api/v2/license/deactivate", map[string]interface{}{
		"license_key": c.LicenseKey,
		"domain":      domain,
	})
	c.LicenseKey = ""
	c.lastCheck = nil
	return result, err
}

func (c *Client) GetStatus() map[string]interface{} {
	if c.LicenseKey == "" {
		return map[string]interface{}{"status": "inactive"}
	}
	if c.lastCheck != nil {
		return c.lastCheck
	}
	return map[string]interface{}{"status": "unknown"}
}

// Integrity report
func (c *Client) ReportIntegrity(sdkFilePath string) {
	data, err := os.ReadFile(sdkFilePath)
	if err != nil {
		return
	}
	codeHash := fmt.Sprintf("%x", sha256.Sum256(data))
	apiKeyHash := fmt.Sprintf("%x", sha256.Sum256([]byte(c.APIKey)))

	hostname, _ := os.Hostname()
	go c.apiPost("/api/v2/integrity/report", map[string]interface{}{
		"domain":       hostname,
		"code_hash":    codeHash,
		"api_key_hash": apiKeyHash,
		"license_key":  c.LicenseKey,
		"api_key":      c.APIKey,
	})
}

// Internal
func (c *Client) apiPost(endpoint string, data map[string]interface{}) (map[string]interface{}, error) {
	body, _ := json.Marshal(data)
	req, _ := http.NewRequest("POST", c.APIUrl+endpoint, bytes.NewReader(body))
	req.Header.Set("Content-Type", "application/json")
	req.Header.Set("X-API-KEY", c.APIKey)

	client := &http.Client{Timeout: 10 * time.Second}
	resp, err := client.Do(req)
	if err != nil {
		return map[string]interface{}{"status": "error", "message": err.Error()}, nil
	}
	defer resp.Body.Close()

	respBody, _ := io.ReadAll(resp.Body)
	var result map[string]interface{}
	json.Unmarshal(respBody, &result)
	return result, nil
}

func (c *Client) loadData() {
	data, err := os.ReadFile(c.dataFile)
	if err != nil {
		return
	}
	var m map[string]string
	json.Unmarshal(data, &m)
	c.LicenseKey = m["license_key"]
}

func (c *Client) saveData() {
	m := map[string]string{"license_key": c.LicenseKey}
	data, _ := json.Marshal(m)
	os.WriteFile(c.dataFile, data, 0644)
}

// SHA256 helper
func SHA256(input string) string {
	return fmt.Sprintf("%x", sha256.Sum256([]byte(input)))
}
