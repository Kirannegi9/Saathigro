<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\CentralLogics\Helpers;

class WhatsAppOptInService
{
    /**
     * Send opt-in message to customers who haven't contacted you yet.
     * This creates the 24-hour window for future template messages.
     */
    public static function sendOptInMessage(string $phoneNumber, string $customerName): bool
    {
        if (!WhatsAppMetaService::isEnabled()) {
            return false;
        }

        $phoneNumberId = Helpers::get_business_settings('wa_phone_number_id');
        $token = Helpers::get_business_settings('wa_permanent_token');

        if (!$phoneNumberId || !$token) {
            return false;
        }

        $cleanPhone = preg_replace('/\D+/', '', $phoneNumber);
        
        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $cleanPhone,
            'type' => 'text',
            'text' => [
                'body' => "Hi {$customerName}! 👋\n\nThank you for choosing our service! Your order has been placed successfully.\n\nWe'll send you order updates via WhatsApp. Reply 'START' to receive notifications."
            ]
        ];

        try {
            $url = "https://graph.facebook.com/v22.0/{$phoneNumberId}/messages";
            $resp = Http::withToken($token)->acceptJson()->post($url, $payload);
            
            Log::info('WhatsApp opt-in message sent', [
                'phone' => $cleanPhone,
                'customer_name' => $customerName,
                'status' => $resp->status(),
                'response' => $resp->body()
            ]);

            return $resp->successful();
        } catch (\Throwable $e) {
            Log::error('WhatsApp opt-in message failed', [
                'phone' => $cleanPhone,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
}
