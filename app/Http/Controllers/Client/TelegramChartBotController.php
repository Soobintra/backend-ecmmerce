<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramChartBotController extends Controller
{
    public function sendMessage(Request $request)
    {
        $token = env('TELEGRAM_BOT_TOKEN');
        $chatId = env('TELEGRAM_CHAT_ID');
        $message = $request->input('message');

        $url = "https://api.telegram.org/bot{$token}/sendMessage";

    Log::info('📥 Full request body:', $request->all()); // 👈 add this
    Log::info("📩 Telegram request received", ['message' => $message]);
        

        try {
            $response = Http::post($url, [
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'Markdown',
            ]);

            if ($response->successful()) {
                Log::info("✅ Telegram message sent successfully.");
                return response()->json([
                    'status' => true,
                    'message' => 'Message sent successfully',
                ]);
            } else {
                Log::error("❌ Telegram API error: " . $response->body());
                return response()->json([
                    'status' => false,
                    'message' => 'Failed to send message',
                    'details' => $response->body(),
                ], 500);
            }
        } catch (\Exception $e) {
            Log::error("💥 Telegram send error: " . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Error sending message',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
