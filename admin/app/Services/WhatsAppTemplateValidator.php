<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\CentralLogics\Helpers;

class WhatsAppTemplateValidator
{
    /**
     * Validate and provide detailed feedback on WhatsApp template configuration
     */
    public static function validateTemplateConfiguration(): array
    {
        $results = [
            'service_enabled' => false,
            'configuration_complete' => false,
            'templates_configured' => false,
            'recommendations' => [],
            'issues' => [],
            'next_steps' => []
        ];

        // Check if service is enabled
        $isEnabled = WhatsAppMetaService::isEnabled();
        $results['service_enabled'] = $isEnabled;
        
        if (!$isEnabled) {
            $results['issues'][] = 'WhatsApp service is disabled';
            $results['next_steps'][] = 'Enable WhatsApp service in admin settings';
            return $results;
        }

        // Check configuration completeness
        $phoneNumberId = Helpers::get_business_settings('wa_phone_number_id');
        $businessAccountId = Helpers::get_business_settings('wa_business_account_id');
        $token = Helpers::get_business_settings('wa_permanent_token');

        if (!$phoneNumberId || !$token) {
            $results['issues'][] = 'Missing WhatsApp Phone Number ID or Permanent Token';
            $results['next_steps'][] = 'Configure WhatsApp Phone Number ID and Permanent Token';
        } else {
            $results['configuration_complete'] = true;
        }

        // Check template configuration
        $orderConfirmTemplate = Helpers::get_business_settings('wa_template_order_confirm');
        $orderStatusTemplate = Helpers::get_business_settings('wa_template_order_status');

        if (!$orderConfirmTemplate || !$orderStatusTemplate) {
            $results['issues'][] = 'Missing template names in configuration';
            $results['next_steps'][] = 'Set Order Confirmation and Status Update template names';
        } else {
            $results['templates_configured'] = true;
        }

        // Provide recommendations
        $results['recommendations'] = [
            'Create templates with category "Utilities" for order confirmations',
            'Create templates with category "Customer-Support" for status updates',
            'Use clear, transactional language in templates',
            'Include customer name and order details',
            'Submit templates for review in Meta Business Manager',
            'Avoid promotional language in templates'
        ];

        // Final assessment
        if ($results['service_enabled'] && $results['configuration_complete'] && $results['templates_configured']) {
            $results['status'] = 'ready_for_template_approval';
            $results['next_steps'] = [
                'Access Meta Business Manager → WhatsApp Manager',
                'Create/update templates with proper categories',
                'Submit templates for "customer-initiated" approval',
                'Update template names in admin settings after approval'
            ];
        } else {
            $results['status'] = 'needs_configuration';
        }

        return $results;
    }

    /**
     * Generate template suggestions based on current configuration
     */
    public static function generateTemplateSuggestions(): array
    {
        return [
            'order_confirmation' => [
                'name' => 'order_confirmation_v1',
                'category' => 'Utilities',
                'language' => 'en',
                'header' => [
                    'type' => 'TEXT',
                    'text' => 'Order Confirmed! ✅'
                ],
                'body' => [
                    'text' => 'Hello {{1}},\n\nYour order #{{2}} has been confirmed!\n\n📋 Order Details:\nAmount: ₹{{3}}\nPayment: {{4}}\n\nWe\'ll notify you when your order is ready.\n\nThank you for choosing us!'
                ],
                'footer' => [
                    'text' => 'Questions? Reply to this message'
                ],
                'variables' => [
                    '1' => 'Customer Name',
                    '2' => 'Order ID', 
                    '3' => 'Order Amount',
                    '4' => 'Payment Method'
                ]
            ],
            'status_update' => [
                'name' => 'order_status_update_v1',
                'category' => 'Customer-Support',
                'language' => 'en',
                'header' => [
                    'type' => 'TEXT',
                    'text' => 'Order Update 📦'
                ],
                'body' => [
                    'text' => 'Hi {{1}},\n\nYour order #{{2}} status has been updated:\n\nStatus: {{3}}\nAmount: ₹{{4}}\n\n{{5}}\n\nWe\'ll keep you posted on any changes.'
                ],
                'footer' => [
                    'text' => 'Need help? Reply here'
                ],
                'variables' => [
                    '1' => 'Customer Name',
                    '2' => 'Order ID',
                    '3' => 'Order Status', 
                    '4' => 'Order Amount',
                    '5' => 'Additional Info (optional)'
                ]
            ]
        ];
    }

    /**
     * Get step-by-step approval process
     */
    public static function getApprovalProcess(): array
    {
        return [
            'meta_business_manager' => [
                'title' => 'Access Meta Business Manager',
                'url' => 'https://business.facebook.com/',
                'steps' => [
                    'Login with your Business Account',
                    'Navigate to WhatsApp Manager',
                    'Select your WhatsApp Business Phone Number',
                    'Click "Message Templates" tab'
                ]
            ],
            'create_templates' => [
                'title' => 'Create Message Templates',
                'steps' => [
                    'Click "Create Template" or "Add Template"',
                    'Set Category to "Utilities" (for order confirmations)',
                    'Set Category to "Customer-Support" (for status updates)', 
                    'Use Template Names: "order_confirmation_v1" and "order_status_update_v1"',
                    'Write clear, transactional content',
                    'Include customer name and order variables'
                ]
            ],
            'submit_review' => [
                'title' => 'Submit for Review',
                'steps' => [
                    'Click "Submit for Review"',
                    'Select "Customer-initiated" messaging',
                    'Provide use case: "Order confirmation messages"',
                    'Add business verification details',
                    'Wait for approval (1-3 days)'
                ]
            ],
            'update_settings' => [
                'title' => 'Update Admin Settings',
                'steps' => [
                    'Go to Admin Panel → Business Settings → WhatsApp Setup',
                    'Set Order Confirmation Template: "order_confirmation_v1"',
                    'Set Status Update Template: "order_status_update_v1"',
                    'Save settings',
                    'Test with new order'
                ]
            ]
        ];
    }
}
