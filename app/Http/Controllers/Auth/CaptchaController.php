<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class CaptchaController extends Controller
{
    /**
     * Generate a captcha image with random alphanumeric characters.
     * Stores the code in session('captcha_code') for validation.
     * 字符使用内置点阵字体放大绘制，无需 TTF 依赖，任何服务器均可用。
     */
    public function generate(): Response
    {
        $length = 5;
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }

        // Store lowercase for case-insensitive comparison
        session(['captcha_code' => strtolower($code)]);

        $width = 200;
        $height = 64;
        $image = imagecreatetruecolor($width, $height);

        $bg = imagecolorallocate($image, 248, 249, 250);
        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, $bg);

        // 轻度干扰线
        for ($i = 0; $i < 4; $i++) {
            $lineColor = imagecolorallocate($image, random_int(170, 220), random_int(170, 220), random_int(170, 220));
            imageline($image, random_int(0, $width), random_int(0, $height), random_int(0, $width), random_int(0, $height), $lineColor);
        }

        // 大号字符：内置 5 号字体（9x15）放大到 20x30，清晰且不过分夸张
        $charW = 20;
        $charH = 30;
        $x = 10;
        for ($i = 0; $i < $length; $i++) {
            $tile = imagecreatetruecolor(9, 15);
            $tileBg = imagecolorallocate($tile, 248, 249, 250);
            imagefilledrectangle($tile, 0, 0, 8, 14, $tileBg);
            $tileFg = imagecolorallocate($tile, random_int(15, 90), random_int(15, 90), random_int(15, 90));
            imagestring($tile, 5, 0, 0, $code[$i], $tileFg);
            $y = random_int(12, 22);
            imagecopyresampled($image, $tile, $x, $y, 0, 0, $charW, $charH, 9, 15);
            imagedestroy($tile);
            $x += 38;
        }

        // 少量噪点
        for ($i = 0; $i < 60; $i++) {
            $dotColor = imagecolorallocate($image, random_int(180, 235), random_int(180, 235), random_int(180, 235));
            imagesetpixel($image, random_int(0, $width), random_int(0, $height), $dotColor);
        }

        ob_start();
        imagepng($image);
        $content = ob_get_clean();
        imagedestroy($image);

        return new Response($content, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }
}