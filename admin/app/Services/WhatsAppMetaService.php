<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\CentralLogics\Helpers;

class WhatsAppMetaService
{
    /**
     * Quick enable flag.
     */
    public static function isEnabled(): bool
    {
        $enabled = (int) Helpers::get_business_settings('wa_meta_enabled') === 1;
        Log::info('WA isEnabled check', ['enabled' => $enabled]);
        return $enabled;
    }


    /**
     * Send a simple text message to initiate conversation (creates 24-hour window)
     */
    public static function sendInitiationMessage(string $to, string $customerName, string $orderId): bool
    {
    if (! self::isEnabled()) {
            return false;
    }

    $phoneNumberId = Helpers::get_business_settings('wa_phone_number_id');
    $token         = Helpers::get_business_settings('wa_permanent_token');

    if (! $phoneNumberId || ! $token) {
            return false;
    }

    $to = preg_replace('/\D+/', '', $to);

    $payload = [
        'messaging_product' => 'whatsapp',
        'to'                => $to,
        'type'              => 'text',
        'text'              => [
            'body' => "Hi {$customerName}! 👋\n\nYour order #{$orderId} has been placed successfully!\n\n✅ Order confirmed\n📦 We'll keep you updated on the status\n\nThank you for choosing us! 🙏"
        ],
    ];

    $url = "https://graph.facebook.com/v22.0/{$phoneNumberId}/messages";

    try {
        $resp = Http::withToken($token)->acceptJson()->post($url, $payload);
        
        if ($resp->successful()) {
            Log::info('WA initiation message sent successfully', [
                'to' => $to,
                'order_id' => $orderId,
                'response' => $resp->body()
            ]);
            
            // Track this conversation initiation for future template messages
            if (class_exists('\App\Services\WhatsAppWebhookService')) {
                \App\Services\WhatsAppWebhookService::trackInitiation($to, $customerName);
            }
            
            return true;
        } else {
            Log::error('WA initiation message failed', [
                'status' => $resp->status(),
                'body' => $resp->body()
            ]);
            return false;
        }
    } catch (\Throwable $e) {
        Log::error('WA initiation message exception: '.$e->getMessage());
        return false;
    }
    }

    /**
     * Send an approved template message via Meta WhatsApp Cloud API.
     *
     * @param  string       $to
     * @param  string       $templateName
     * @param  array<int,string> $bodyParams
     * @param  string|null  $langCode
     * @return bool
     */
   public static function sendTemplate(string $to, string $templateName, array $bodyParams = [], ?string $langCode = null): bool
{
    Log::info('WA sendTemplate called', [
        'to'          => $to,
        'template'    => $templateName,
        'bodyParams'  => $bodyParams,
        'langCode'    => $langCode,
    ]);

    if (! self::isEnabled()) {
        Log::warning('WA sendTemplate aborted: WA not enabled.');
        return false;
    }

    $phoneNumberId = Helpers::get_business_settings('wa_phone_number_id');
    $token         = Helpers::get_business_settings('wa_permanent_token');
    $langCode      = $langCode ?: 'en';

    if (! $phoneNumberId || ! $token) {
        Log::warning('WA sendTemplate aborted: missing phoneNumberId or token.', [
            'phoneNumberId' => $phoneNumberId,
            'token_exists'  => (bool) $token,
        ]);
        return false;
    }

    $to = preg_replace('/\D+/', '', $to); // keep only digits
    Log::info('WA sendTemplate cleaned recipient', ['to' => $to]);

    // ✅ Build body component parameters with names
    $bodyComponent = [];
    foreach ($bodyParams as $paramName => $value) {
        $bodyComponent[] = [
            'type'           => 'text',
            'text'           => (string) $value,
            'parameter_name' => $paramName,
        ];
    }

    $components = [];
    if (!empty($bodyComponent)) {
        $components[] = [
            'type'       => 'body',
            'parameters' => $bodyComponent,
        ];
    }

    $payload = [
        'messaging_product' => 'whatsapp',
        'to'                => $to,
        'type'              => 'template',
        'template'          => [
            'name'       => $templateName,
            'language'   => ['code' => $langCode],
            'components' => $components,
        ],
    ];

    $url = "https://graph.facebook.com/v22.0/{$phoneNumberId}/messages";
    Log::info('WA sendTemplate request prepared', ['url' => $url, 'payload' => $payload]);

    try {
        $resp = Http::withToken($token)->acceptJson()->post($url, $payload);
        
        $responseBody = $resp->body();
        $responseData = json_decode($responseBody, true);
        
        Log::info('WA sendTemplate response received', [
            'status' => $resp->status(),
            'body'   => $responseBody,
        ]);

        if (! $resp->successful()) {
            Log::error('WA sendTemplate failed', [
                'status'  => $resp->status(),
                'body'    => $responseBody,
                'payload' => $payload,
                'error_code' => $responseData['error']['code'] ?? null,
                'error_message' => $responseData['error']['message'] ?? null,
            ]);
            return false;
        }

        // Check if message was actually sent vs accepted
        if (isset($responseData['messages'][0]['message_status'])) {
            $messageStatus = $responseData['messages'][0]['message_status'];
            Log::info('WA sendTemplate message status', [
                'message_status' => $messageStatus,
                'message_id' => $responseData['messages'][0]['id'] ?? null,
            ]);
            
            // Log additional context if template fails
            if ($messageStatus === 'rejected') {
                Log::error('WA sendTemplate message rejected - possible template issue or 24-hour window expired', [
                    'to' => $to,
                    'template' => $templateName,
                    'response' => $responseData,
                    'reason' => 'Customer may not have enabled WhatsApp notifications or template not approved for new contacts',
                ]);
            }
        }

        return true;
    } catch (\Throwable $e) {
        Log::error('WA sendTemplate exception: '.$e->getMessage(), ['payload' => $payload]);
        return false;
    }
}


    /**
     * Send order confirmation template.
     */
   public static function sendOrderPlaced($order, $customer): bool
{
    try {
        Log::info('WA sendOrderPlaced called', [
            'order_id'    => $order->id ?? null,
            'customer_id' => $customer->id ?? null,
            'is_guest'    => $order->is_guest ?? 0,
        ]);

        if (! self::isEnabled()) {
            Log::warning('WA sendOrderPlaced aborted: WhatsApp not enabled.');
            return false;
        }

        $templateName = Helpers::get_business_settings('wa_template_order_confirm') ?: 'order_placed';

        // Log template being used
        Log::info('WA using template for order confirmation', ['template' => $templateName]);

        $customerPhone = self::resolveCustomerPhone($order, $customer);
        
        // For direct messaging to all customers without prior contact requirement
        Log::info('WA attempting direct template message to customer', [
            'phone' => $customerPhone,
            'note' => 'Template must be approved for customer-initiated messaging in Meta Business Manager'
        ]);
        if (! $customerPhone) {
            $customerPhone = Helpers::get_business_settings('wa_test_recipient');
            Log::warning('WA sendOrderPlaced no phone found, fallback used', [
                'fallback' => $customerPhone,
                'order_id' => $order->id ?? null,
            ]);
        }
        if (! $customerPhone) {
            Log::error("WA sendOrderPlaced failed: no destination number found.", [
                'order_id' => $order->id ?? null,
                'is_guest' => $order->is_guest ?? 0,
            ]);
            return false;
        }

        $paymentMethod = match($order->payment_method) {
            'cash_on_delivery' => 'Cash on Delivery',
            default            => ucfirst($order->payment_method ?? 'Unknown'),
        };

        $lang = self::mapLanguageToWhatsApp($customer->language_code ?? null);

        // ✅ Named parameters - handle both registered and guest customers
        $customerName = 'Customer';
        if ($customer && isset($customer->f_name)) {
            $customerName = $customer->f_name;
        } elseif ($customer && isset($customer->contact_person_name)) {
            $customerName = $customer->contact_person_name;
        }

        $params = [
            'customer_name'  => $customerName,
            'order_id'       => (string) $order->id,
            'order_amount'   => number_format((float) $order->order_amount, 2),
            'payment_method' => $paymentMethod,
        ];

        Log::info('WA sendOrderPlaced final template params', ['params' => $params]);

        $result = self::sendTemplate(
            to: $customerPhone,
            templateName: $templateName,
            bodyParams: $params,
            langCode: $lang
        );

        Log::info('WA sendOrderPlaced sendTemplate response', ['result' => $result]);
        return (bool) $result;

    } catch (\Throwable $e) {
        Log::error('WA sendOrderPlaced exception', [
            'message' => $e->getMessage(),
            'trace'   => $e->getTraceAsString(),
        ]);
        return false;
    }
}


    /**
     * Try to pull a usable phone number.
     */
    protected static function resolveCustomerPhone($order, $customer): ?string
    {
        Log::info('WA resolveCustomerPhone called');

        if (! empty($customer->phone)) {
            Log::info('WA resolveCustomerPhone using customer phone', ['phone' => $customer->phone]);
            return $customer->phone;
        }

        if (! empty($order->delivery_address)) {
            $addr = is_array($order->delivery_address)
                ? $order->delivery_address
                : json_decode($order->delivery_address, true);

            if (! empty($addr['contact_person_number'])) {
                Log::info('WA resolveCustomerPhone using contact_person_number', ['phone' => $addr['contact_person_number']]);
                return $addr['contact_person_number'];
            }
            if (! empty($addr['phone'])) {
                Log::info('WA resolveCustomerPhone using delivery address phone', ['phone' => $addr['phone']]);
                return $addr['phone'];
            }
        }

        Log::warning('WA resolveCustomerPhone: no phone found');
        return null;
    }

    /**
     * Check if customer has previously initiated WhatsApp conversation
     */
    protected static function hasCustomerInitiatedWhatsApp($phoneNumber): bool
    {
        // You can implement webhook data storage or customer preferences here
        // For now, we'll assume false (no previous contact)
        $phone = preg_replace('/\D+/', '', $phoneNumber);
        
        // TODO: Implement actual check against your database/webhook data
        $hasInitiated = false;
        
        Log::info('WA customer initiation check', [
            'phone' => $phone,
            'has_initiated' => $hasInitiated
        ]);
        
        return $hasInitiated;
    }

    /**
     * Map app language codes to WA locale codes.
     */
    protected static function mapLanguageToWhatsApp(?string $lang): string
    {
        $map = [
            'en'    => 'en',
            'en_US' => 'en_US',
            'hi'    => 'hi_IN',
            'hi_IN' => 'hi_IN',
            'bn'    => 'bn_IN',
            'mr'    => 'mr_IN',
        ];

        $waLang = $map[$lang] ?? 'en';
        Log::info('WA mapLanguageToWhatsApp', ['input_lang' => $lang, 'mapped_lang' => $waLang]);
        return $waLang;
    }
    
  public static function sendOrderStatusUpdate($order, $customer): bool
{
    Log::info('WA sendOrderStatusUpdate called', [
        'order_id'    => $order->id ?? null,
        'customer_id' => $customer->id ?? null,
        'status'      => $order->order_status,
        'is_guest'    => $order->is_guest ?? 0,
    ]);

    if (! self::isEnabled()) {
        Log::warning('WA sendOrderStatusUpdate aborted: WA not enabled.');
        return false;
    }

    $templateName = Helpers::get_business_settings('wa_template_order_status') ?: 'order_status';

    // Log template being used
    Log::info('WA using template for status update', ['template' => $templateName]);

    $customerPhone = self::resolveCustomerPhone($order, $customer);
    if (! $customerPhone) {
        $customerPhone = Helpers::get_business_settings('wa_test_recipient');
        Log::warning('WA sendOrderStatusUpdate: no phone from customer, fallback to test recipient', [
            'test_recipient' => $customerPhone,
            'order_id' => $order->id ?? null,
        ]);
    }

    if (! $customerPhone) {
        Log::warning("WA sendOrderStatusUpdate: no destination number for order {$order->id}.");
        return false;
    }

    $lang = self::mapLanguageToWhatsApp($customer->language_code ?? null);

    // ✅ Handle customer name for both registered and guest customers
    $customerName = 'Customer';
    if ($customer && isset($customer->f_name)) {
        $customerName = $customer->f_name;
    } elseif ($customer && isset($customer->contact_person_name)) {
        $customerName = $customer->contact_person_name;
    }

    // ✅ Named parameters for template
    $params = [
        'customer_name' => $customerName,
        'order_id'      => (string) $order->id,
        'order_status'  => ucfirst(str_replace('_', ' ', $order->order_status)),
        'order_amount'   => number_format((float) $order->order_amount, 2),
    ];

    $result = self::sendTemplate(
        to: $customerPhone,
        templateName: $templateName,
        bodyParams: $params,
        langCode: $lang
    );

    Log::info('WA sendOrderStatusUpdate sendTemplate response', ['result' => $result]);
    return (bool) $result;
}


}
