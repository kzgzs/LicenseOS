# 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
# 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
# LicenseOS 本地演示启动脚本（不修改生产 .env）
# 用法：
#   .\start-local.ps1          直接启动站点 http://127.0.0.1:8000
#   .\start-local.ps1 -Setup   先执行迁移与演示数据，再启动
param([switch]$Setup)

$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot

# 确保演示数据库容器在运行（复用本地已有 mariadb:11 镜像，端口 3307）
$running = docker ps --format '{{.Names}}' | Select-String -SimpleMatch 'licenseos-test-db'
if (-not $running) {
    $exists = docker ps -a --format '{{.Names}}' | Select-String -SimpleMatch 'licenseos-test-db'
    if ($exists) {
        docker start licenseos-test-db | Out-Null
    } else {
        docker run -d --name licenseos-test-db -e MYSQL_ALLOW_EMPTY_PASSWORD=yes -e MYSQL_DATABASE=licenseos_test -p 127.0.0.1:3307:3306 mariadb:11 --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci | Out-Null
    }
    Start-Sleep -Seconds 10
}
docker exec licenseos-test-db mariadb -uroot -e "CREATE DATABASE IF NOT EXISTS licenseos_dev CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" | Out-Null

# 本地环境覆盖（仅当前进程生效）
$env:APP_ENV = 'local'
$env:APP_DEBUG = 'true'
$env:APP_URL = 'http://127.0.0.1:8000'
$env:DB_CONNECTION = 'mysql'
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '3307'
$env:DB_DATABASE = 'licenseos_dev'
$env:DB_USERNAME = 'root'
$env:DB_PASSWORD = ''
$env:CACHE_DRIVER = 'file'
$env:CACHE_STORE = 'file'
$env:SESSION_DRIVER = 'file'
$env:SESSION_SECURE_COOKIE = 'false'
$env:QUEUE_CONNECTION = 'sync'
$env:MAIL_MAILER = 'log'
$env:LOG_CHANNEL = 'single'
$env:LOG_LEVEL = 'debug'

if ($Setup) {
    php artisan migrate --force
    php artisan db:seed --class=LocalDemoSeeder --force
}

Write-Host ''
Write-Host 'LicenseOS 本地演示已启动：http://127.0.0.1:8000'
Write-Host '后台管理：http://127.0.0.1:8000/admin （admin@licenseos.local / demo123456）'
Write-Host '高价值市场：http://127.0.0.1:8000/pro-market'
Write-Host '按 Ctrl+C 停止站点'
php artisan serve --host=127.0.0.1 --port=8000