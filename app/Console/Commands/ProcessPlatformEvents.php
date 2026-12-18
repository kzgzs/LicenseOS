<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


namespace App\Console\Commands;

use App\Models\PlatformEvent;
use Illuminate\Console\Command;

class ProcessPlatformEvents extends Command
{
    protected $signature = 'platform:process-events {--limit=50}';
    protected $description = 'Process unprocessed platform events';

    public function handle(): int
    {
        $service = app(\App\Services\EventService::class);
        
        $events = PlatformEvent::unprocessed()
            ->orderBy('created_at')
            ->limit((int) $this->option('limit'))
            ->get();

        $this->info("Processing {$events->count()} events...");

        foreach ($events as $event) {
            try {
                $service->process($event);
                $this->line("  [OK] {$event->type} #{$event->id}");
            } catch (\Throwable $e) {
                $this->error("  [FAIL] {$event->type} #{$event->id}: {$e->getMessage()}");
            }
        }

        $this->info('Done.');
        return self::SUCCESS;
    }
}
