<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'meta' => [
        'app_id' => env('META_APP_ID'),
        'app_secret' => env('META_APP_SECRET'),
        'access_token' => env('META_ACCESS_TOKEN'),
        'webhook_verify_token' => env('META_VERIFY_TOKEN'),
        'api_version' => env('META_API_VERSION', 'v18.0'),
    ],

    'gallabox' => [
        'api_key' => env('GALLABOX_API_KEY'),
        'api_secret' => env('GALLABOX_API_SECRET'),
        'channel_id' => env('GALLABOX_CHANNEL_ID'),
        'account_id' => env('GALLABOX_ACCOUNT_ID'),
        'base_url' => env('GALLABOX_BASE_URL', 'https://server.gallabox.com/devapi'),
        'contact_update' => env('GALLABOX_UPDATE_CONTACT', 'https://server.gallabox.com/devapi/contacts/upsert'),
        'enabled' => env('GALLABOX_ENABLED', true),

        // Legacy settings (kept for backward compatibility)
        'assignment_template_name' => env('WHATSAPP_ASSIGNMENT_TEMPLATE_NAME', 'lead_assignment_notification'),
        'auto_notify_enabled' => env('WHATSAPP_AUTO_NOTIFY_ENABLED', true),

        // Template Names
        'templates' => [
            'welcome' => env('WHATSAPP_WELCOME_TEMPLATE_NAME', 'welcome_message'),
            'assignment' => env('WHATSAPP_ASSIGNMENT_TEMPLATE_NAME', 'lead_assignment_notification'),
            'followup_reminder' => env('WHATSAPP_FOLLOWUP_REMINDER_TEMPLATE_NAME', 'followup_reminder'),
            'status_change' => env('WHATSAPP_STATUS_CHANGE_TEMPLATE_NAME', 'status_update'),
            'missed_followup' => env('WHATSAPP_MISSED_FOLLOWUP_TEMPLATE_NAME', 'missed_followup_alert'),
            'conversion' => env('WHATSAPP_CONVERSION_TEMPLATE_NAME', 'conversion_congratulations'),
            'customer_reminder' => env('WHATSAPP_CUSTOMER_REMINDER_TEMPLATE_NAME', 'customer_reminder_alert'),
        ],

        // Customer Reminder: template name used by whatsapp:send-customer-reminders command
        'customer_reminder_template' => env('WHATSAPP_CUSTOMER_REMINDER_TEMPLATE_NAME', 'customer_reminder_alert'),

        // Automation Toggles (can be overridden in database via whatsapp_automations table)
        'automation' => [
            'welcome_enabled' => env('WHATSAPP_AUTO_WELCOME_ENABLED', false),
            'followup_reminder_enabled' => env('WHATSAPP_AUTO_FOLLOWUP_REMINDER_ENABLED', false),
            'status_change_enabled' => env('WHATSAPP_AUTO_STATUS_CHANGE_ENABLED', false),
            'missed_followup_enabled' => env('WHATSAPP_AUTO_MISSED_FOLLOWUP_ENABLED', false),
            'conversion_enabled' => env('WHATSAPP_AUTO_CONVERSION_ENABLED', false),
        ],

        // Timing Settings
        'delays' => [
            'welcome_minutes' => env('WHATSAPP_WELCOME_DELAY_MINUTES', 5),
            'followup_reminder_before_minutes' => env('WHATSAPP_FOLLOWUP_REMINDER_BEFORE_MINUTES', 30),
            'missed_followup_minutes' => env('WHATSAPP_MISSED_FOLLOWUP_DELAY_MINUTES', 60),
        ],
    ],

    // ── Google Forms Webhook ────────────────────────────────────────────
    'google_form' => [
        'webhook_secret' => env('GOOGLE_FORM_WEBHOOK_SECRET'),
    ],
];
