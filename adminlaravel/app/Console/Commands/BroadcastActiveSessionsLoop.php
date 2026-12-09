<?php

namespace App\Console\Commands;

use App\Services\SessionMonitorService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BroadcastActiveSessionsLoop extends Command
{
    protected $signature = 'sessions:broadcast-loop
        {--interval=1 : Broadcast interval in seconds (minimum 1)}
        {--once : Run a single check/broadcast iteration and exit}';

    protected $description = 'Broadcast live active sessions over Laravel Reverb WebSocket every second while Super Admin monitors are connected';

    protected bool $shouldStop = false;

    public function handle(SessionMonitorService $monitor): int
    {
        $interval = max(1, (int) $this->option('interval'));
        $runOnce = (bool) $this->option('once');

        if (function_exists('pcntl_async_signals') && function_exists('pcntl_signal')) {
            pcntl_async_signals(true);
            pcntl_signal(SIGTERM, function () {
                $this->shouldStop = true;
            });
            pcntl_signal(SIGINT, function () {
                $this->shouldStop = true;
            });
        }

        $this->info("Starting Rudra PG 1-second WebSocket session broadcaster (interval={$interval}s)...");
        $lastHash = null;

        while (!$this->shouldStop) {
            $startedAt = microtime(true);

            try {
                if (!$monitor->isReverbConfigured()) {
                    if ($runOnce) {
                        $this->warn('Reverb is not configured (BROADCAST_CONNECTION != reverb or missing REVERB_APP_* env).');
                        return self::SUCCESS;
                    }
                    sleep(3);
                    continue;
                }

                $occupied = $monitor->hasActiveMonitorSubscribers();
                if ($occupied === false) {
                    $lastHash = null;
                } else {
                    $payload = $monitor->buildSessionsPayload();
                    $currentHash = (string) ($payload['data_hash'] ?? '');

                    if ($lastHash === null || $currentHash !== $lastHash) {
                        if ($monitor->broadcastSnapshot($payload)) {
                            $lastHash = $currentHash;
                        }
                    } else {
                        $monitor->broadcastTick($currentHash);
                    }
                }
            } catch (\Throwable $e) {
                $this->error('Broadcaster tick error: ' . $e->getMessage());
                // Reconnect DB cleanly on transient MySQL gone-away
                try {
                    DB::reconnect();
                } catch (\Throwable $reconnectErr) {
                }
                $lastHash = null;
            }

            if ($runOnce) {
                break;
            }

            $elapsedUs = (int) ((microtime(true) - $startedAt) * 1_000_000);
            $sleepUs = max(100_000, ($interval * 1_000_000) - $elapsedUs);
            usleep($sleepUs);
        }

        $this->info('Session broadcaster stopped cleanly.');
        return self::SUCCESS;
    }
}
