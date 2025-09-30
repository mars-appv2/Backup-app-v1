<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Setting;

class TelegramBot {
    protected $bots = [];
    protected $defaultChatIds = [];

    public function __construct() {
        $this->loadBots();
    }

    protected function loadBots() {
        // Load primary bot from config
        $primaryToken = config('services.telegram.bot_token');
        if ($primaryToken) {
            $this->bots[] = [
                'token' => $primaryToken,
                'name' => 'primary'
            ];
        }

        // Load additional bots from settings
        $additionalBots = optional(Setting::firstWhere('key', 'telegram_additional_bots'))->value;
        if ($additionalBots) {
            $bots = json_decode($additionalBots, true);
            if (is_array($bots)) {
                $this->bots = array_merge($this->bots, $bots);
            }
        }

        // Load default chat IDs
        $chatIds = optional(Setting::firstWhere('key', 'telegram_chat_ids'))->value;
        if ($chatIds) {
            $this->defaultChatIds = array_filter(explode(',', $chatIds));
        }
    }

    public function sendMessage($chatId, $text, $opts = [], $botIndex = 0) {
        if (!isset($this->bots[$botIndex])) {
            Log::error("Telegram bot not found at index: $botIndex");
            return false;
        }

        $bot = $this->bots[$botIndex];
        $api = "https://api.telegram.org/bot{$bot['token']}";

        try {
            $payload = array_merge([
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ], $opts);

            $res = Http::timeout(10)->post("{$api}/sendMessage", $payload);
            return $res->json();
        } catch (\Exception $e) {
            Log::error("Telegram Send Error: " . $e->getMessage());
            return false;
        }
    }

    public function sendWithKeyboard($chatId, $text, array $keyboard, $opts = [], $botIndex = 0) {
        if (!isset($this->bots[$botIndex])) {
            Log::error("Telegram bot not found at index: $botIndex");
            return false;
        }

        $bot = $this->bots[$botIndex];
        $api = "https://api.telegram.org/bot{$bot['token']}";

        try {
            $payload = array_merge($opts, [
                'chat_id' => $chatId,
                'text' => $text,
                'reply_markup' => json_encode(['inline_keyboard' => $keyboard]),
                'parse_mode' => 'HTML',
            ]);

            return Http::post("{$api}/sendMessage", $payload)->json();
        } catch (\Exception $e) {
            Log::error("Telegram Send Error: " . $e->getMessage());
            return false;
        }
    }

    public function broadcastMessage($text, $opts = []) {
        $results = [];
        $success = 0;

        foreach ($this->defaultChatIds as $chatId) {
            // Try with each configured bot until success
            foreach ($this->bots as $index => $bot) {
                $result = $this->sendMessage($chatId, $text, $opts, $index);
                if ($result !== false) {
                    $success++;
                    break; // Message sent successfully by one bot, move to next chat ID
                }
            }
        }

        return $success;
    }
}
