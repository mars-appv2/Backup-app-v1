<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\TelegramBot;

class TelegramWebhookController extends Controller
{
    public function handle(Request $req, string $secret, TelegramBot $bot)
    {
        if ($secret !== env('TELEGRAM_WEBHOOK_SECRET')) abort(403);
        $u = $req->all();

        $msg  = $u['message'] ?? $u['channel_post'] ?? null;
        if (!$msg) return ['ok'=>true];

        $chat = $msg['chat'] ?? [];
        $chatId = $chat['id'] ?? null;
        $title  = $chat['title'] ?? ($chat['username'] ?? ($chat['first_name'] ?? ''));
        $text   = trim($msg['text'] ?? '');

        if (!$chatId) return ['ok'=>true];

        // perintah sederhana
        if (preg_match('/^\/start|\/subscribe/i', $text)) {
            DB::table('telegram_subscribers')->updateOrInsert(
                ['chat_id'=>$chatId],
                ['title'=>$title, 'type'=>$chat['type'] ?? 'private', 'active'=>1, 'updated_at'=>now(), 'created_at'=>now()]
            );
            $bot->sendMessage($chatId, "✅ Terdaftar untuk notifikasi.\nChat ID: <code>{$chatId}</code>");
        } elseif (preg_match('/^\/unsubscribe/i', $text)) {
            DB::table('telegram_subscribers')->where('chat_id',$chatId)->update(['active'=>0,'updated_at'=>now()]);
            $bot->sendMessage($chatId, "🚫 Notifikasi dimatikan.");
        } elseif (preg_match('/^\/id/i', $text)) {
            $bot->sendMessage($chatId, "Chat ID: <code>{$chatId}</code>");
        }

        return ['ok'=>true];
    }
}
