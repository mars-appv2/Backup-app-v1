<?php

namespace App\Services;

use App\Models\Mikrotik;
use App\Services\TelegramBot;
use Illuminate\Support\Facades\Log;
use RouterOS\Client;
use RouterOS\Query;

class MikrotikPPPoEMonitor
{
    protected $mikrotik;
    protected $telegram;
    protected $lastStatus = [];

    public function __construct(Mikrotik $mikrotik, TelegramBot $telegram)
    {
        $this->mikrotik = $mikrotik;
        $this->telegram = $telegram;
    }

    public function monitor()
    {
        try {
            $client = new Client([
                'host' => $this->mikrotik->host,
                'user' => $this->mikrotik->username,
                'pass' => $this->mikrotik->password,
                'port' => (int)$this->mikrotik->port,
            ]);

            $query = new Query('/ppp/active/print');
            $activeSessions = $client->query($query)->read();
            
            $this->checkStatusChanges($activeSessions);
            
        } catch (\Exception $e) {
            Log::error("PPPoE Monitor Error: " . $e->getMessage());
        }
    }

    protected function checkStatusChanges($currentSessions)
    {
        $currentStatus = [];
        foreach ($currentSessions as $session) {
            $name = $session['name'];
            $uptime = $session['uptime'];
            $currentStatus[$name] = [
                'status' => 'up',
                'uptime' => $uptime,
                'address' => $session['address'] ?? null
            ];
        }

        // Check for status changes
        foreach ($currentStatus as $name => $info) {
            if (!isset($this->lastStatus[$name])) {
                // New connection
                $this->sendStatusNotification($name, 'up', $info);
            }
        }

        foreach ($this->lastStatus as $name => $info) {
            if (!isset($currentStatus[$name])) {
                // Connection down
                $this->sendStatusNotification($name, 'down', $info);
            }
        }

        $this->lastStatus = $currentStatus;
    }

    protected function sendStatusNotification($username, $status, $info)
    {
        $message = "🌐 PPPoE Status Update\n\n";
        $message .= "User: $username\n";
        $message .= "Status: " . ($status == 'up' ? "🟢 Connected" : "🔴 Disconnected") . "\n";
        
        if ($status == 'up') {
            $message .= "IP: {$info['address']}\n";
            $message .= "Uptime: {$info['uptime']}\n";
        } elseif ($status == 'down' && isset($info['uptime'])) {
            $message .= "Last Uptime: {$info['uptime']}\n";
        }

        $message .= "\nRouter: {$this->mikrotik->name}";

        // Send to all configured bots
        $this->telegram->broadcastMessage($message);
    }
}