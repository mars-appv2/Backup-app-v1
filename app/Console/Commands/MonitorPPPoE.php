<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Mikrotik;
use App\Services\MikrotikPPPoEMonitor;
use App\Services\TelegramBot;

class MonitorPPPoE extends Command
{
    protected $signature = 'monitor:pppoe';
    protected $description = 'Monitor PPPoE connections and send status updates via Telegram';

    public function handle(TelegramBot $telegram)
    {
        $this->info('Starting PPPoE monitoring...');

        $mikrotiks = Mikrotik::all();
        foreach ($mikrotiks as $mikrotik) {
            try {
                $monitor = new MikrotikPPPoEMonitor($mikrotik, $telegram);
                $monitor->monitor();
            } catch (\Exception $e) {
                $this->error("Error monitoring {$mikrotik->name}: " . $e->getMessage());
            }
        }

        $this->info('Monitoring complete');
        return 0;
    }
}