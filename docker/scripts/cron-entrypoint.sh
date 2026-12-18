#!/bin/sh
# 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
# 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
# ============================================
# LicenseOS V3.2 - Cron Entrypoint
# Runs Laravel scheduler every minute
# ============================================

set -e

echo "Starting LicenseOS Scheduler..."

# Run cron job every minute
while true; do
    php /var/www/artisan schedule:run --no-interaction &
    sleep 60
done
