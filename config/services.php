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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | External Services Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for external microservices that this dashboard service
    | communicates with.
    |
    */

    'sibling-server-api-key' => env('SIBLING_SERVER_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | External Service URLs
    |--------------------------------------------------------------------------
    |
    | These defaults are intentionally generic and point to local or internal
    | hostnames so that this project can be safely published without leaking
    | real infrastructure details. In production, always override them via
    | environment variables.
    |
    */

    'base_service_url' => env('BASE_SERVICE_URL', 'http://core-service.local'),
    'ordering_service_url' => env('ORDERING_SERVICE_URL', 'http://ordering-service.local'),
    'business_analytics_service_url' => env('BUSINESS_ANALYTICS_SERVICE_URL', 'http://business-analytics-service.local'),
    'audit_service_url' => env('AUDIT_SERVICE_URL', 'http://audit-service.local'),
    'notification_service_url' => env('NOTIFICATION_SERVICE_URL', 'http://notification-service.local'),

    // Frontend URLs (example dashboard SPA)
    'dashboard_url' => env('DASHBOARD_URL', 'http://dashboard-frontend.local'),
    'reset_password_url' => env('RESET_PASSWORD_URL', 'http://dashboard-frontend.local/reset-password'),

    /*
    |--------------------------------------------------------------------------
    | HTTP Client Configuration
    |--------------------------------------------------------------------------
    |
    | Global settings for HTTP client used to communicate with external services.
    |
    */

    'http' => [
        'timeout' => env('HTTP_TIMEOUT', 30),
        'retry_attempts' => env('HTTP_RETRY_ATTEMPTS', 3),
        'retry_delay' => env('HTTP_RETRY_DELAY', 1000),
    ],

];
