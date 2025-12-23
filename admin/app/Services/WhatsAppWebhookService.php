<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\CentralLogics\Helpers;

class WhatsAppWebhookService
{
    /**
     * Handle incoming WhatsApp webhooks to track customer conversations
     */
    public static function handleWebhook($data): bool
    {
        try {
            Log::info('WhatsApp webhook received', ['data' => $data]);

            if (!isset($data['entry'][0]['changes'][0]['value']['messages'])) {
                return false;
            }

            $messages = $data['entry'][0]['changes'][0]['value']['messages'];

            foreach ($messages as $message) {
                if ($message['type'] === 'text') {
                    $phoneNumber = $message['from'];
                    $timestamp = $message['timestamp'];

                    self::trackCustomerConversation($phoneNumber, $timestamp);
                }
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('WhatsApp webhook processing failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Track when a customer initiates WhatsApp conversation
     */
    private static function trackCustomerConversation(string $phoneNumber, string $timestamp): void
    {
        $phone = preg_replace('/\D+/', '', $phoneNumber);
        
        // Check if conversation already exists
        $existing = DB::table('whatsapp_conversations')->where('phone_number', $phone)->first();
        
        if ($existing) {
            // Update existing conversation
            DB::table('whatsapp_conversations')
                ->where('phone_number', $phone)
                ->update([
                    'last_message_at' => date('Y-m-d H:i:s', $timestamp),
                    'message_count' => $existing->message_count + 1,
                    'updated_at' => now()
                ]);
        } else {
            // Create new conversation record
            DB::table('whatsapp_conversations')->insert([
                'phone_number' => $phone,
                'first_message_at' => date('Y-m-d H:i:s', $timestamp),
                'last_message_at' => date('Y-m-d H:i:s', $timestamp),
                'message_count' => 1,
                'status' => 'active',
                'opted_in' => false,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }

        Log::info('WhatsApp conversation tracked', [
            'phone' => $phone,
            'timestamp' => date('Y-m-d H:i:s', $timestamp),
            'action' => $existing ? 'updated' : 'created'
        ]);
    }

    /**
     * Check if customer has initiated WhatsApp conversation
     */
    public static function hasCustomerInitiated(string $phoneNumber): bool
    {
        $phone = preg_replace('/\D+/', '', $phoneNumber);
        
        $conversation = DB::table('whatsapp_conversations')
            ->where('phone_number', $phone)
            ->first();

        return $conversation !== null;
    }

    /**
     * Track initiation message sent to customer
     * This creates a conversation record that enables template messages for 24 hours
     */
    public static function trackInitiation(string $phoneNumber, string $customerName): void
    {
        $phone = preg_replace('/\D+/', '', $phoneNumber);
        $now = now();
        
        // Update or insert conversation record
        DB::table('whatsapp_conversations')->updateOrInsert(
            ['phone_number' => $phone],
            [
                'phone_number' => $phone,
                'customer_name' => $customerName,
                'first_message_at' => $now,
                'last_message_at' => $now, // Set this to enable 24-hour window
                'message_count' => DB::raw('IFNULL(message_count, 0) + 1'),
                'last_template_sent' => $now,
                'status' => 'active',
                'opted_in' => true,
                'updated_at' => $now,
                'created_at' => DB::raw('COALESCE(created_at, NOW())')
            ]
        );

        Log::info('WhatsApp conversation initiation tracked', [
            'phone' => $phone,
            'customer_name' => $customerName,
            'window_starts_at' => $now->format('Y-m-d H:i:s'),
            'window_expires_at' => $now->addHour(24)->format('Y-m-d H:i:s')
        ]);
    }

    /**
     * Get customer conversation status with 24-hour window check
     */
    public static function getConversationStatus(string $phoneNumber): array
    {
        $phone = preg_replace('/\D+/', '', $phoneNumber);
        
        $conversation = DB::table('whatsapp_conversations')
            ->where('phone_number', $phone)
            ->first();

        if (!$conversation) {
            return [
                'has_conversation' => false,
                'can_send_messages' => false,
                'reason' => 'Customer has never messaged you via WhatsApp'
            ];
        }

        $lastMessageTime = strtotime($conversation->last_message_at);
        $lastTemplateSentTime = $conversation->last_template_sent ? strtotime($conversation->last_template_sent) : 0;
        
        // Use the most recent timestamp (either last message or last template sent)
        $mostRecentActivity = max($lastMessageTime, $lastTemplateSentTime);
        
        $twentyFourHoursAgo = strtotime('-24 hours');
        $isWithinWindow = $mostRecentActivity > $twentyFourHoursAgo;
        
        // Calculate remaining time
        $remainingSeconds = $mostRecentActivity - $twentyFourHoursAgo;
        $remainingHours = max(0, $remainingSeconds / 3600);

        Log::info('WA 24-hour window calculation', [
            'phone' => $phone,
            'last_message_at' => $conversation->last_message_at,
            'last_template_sent' => $conversation->last_template_sent,
            'most_recent_activity' => date('Y-m-d H:i:s', $mostRecentActivity),
            'twenty_four_hours_ago' => date('Y-m-d H:i:s', $twentyFourHoursAgo),
            'is_within_window' => $isWithinWindow,
            'remaining_hours' => round($remainingHours, 2),
            'opted_in' => $conversation->opted_in
        ]);

        return [
            'has_conversation' => $conversation->opted_in,
            'can_send_messages' => $isWithinWindow || $conversation->opted_in,
            'last_message_at' => $conversation->last_message_at,
            'last_template_sent' => $conversation->last_template_sent,
            'opted_in' => $conversation->opted_in,
            'window_expires_at' => $conversation->last_message_at ? date('Y-m-d H:i:s', strtotime($conversation->last_message_at . ' +24 hours')) : null,
            'remaining_hours' => round($remainingHours, 2),
            'reason' => $conversation->opted_in 
                ? 'Customer opted in for messages'
                : ($isWithinWindow 
                    ? "Within 24-hour messaging window ({$remainingHours}h remaining)" 
                    : '24-hour messaging window expired')
        ];
    }
}
