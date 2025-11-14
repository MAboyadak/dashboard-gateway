<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Audit Service Configuration
    |--------------------------------------------------------------------------
    */

    'service_url' => env('AUDIT_SERVICE_URL', 'http://audit-service.local'),
    'timeout' => env('AUDIT_SERVICE_TIMEOUT', 10),
    'retry_attempts' => env('AUDIT_SERVICE_RETRY_ATTEMPTS', 3),
    'retry_delay' => env('AUDIT_SERVICE_RETRY_DELAY', 1000),

    /*
    |--------------------------------------------------------------------------
    | Audit Resources Configuration with Localization
    |--------------------------------------------------------------------------
    */

    'resources' => [
        'user_management' => [
            'label' => 'User Management',
            'ar_label' => 'إدارة المستخدمين',
            'actions' => ['CREATE', 'UPDATE', 'DELETE', 'PASSWORD_RESET', 'ROLE_CHANGE']
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Action Localization (English/Arabic)
    |--------------------------------------------------------------------------
    | Maps stored action keys (e.g., CREATE) to human-friendly English/Arabic
    | labels for display and message composition.
    */

    'action_labels' => [
        'CREATE' => [
            'en' => 'Create',
            'ar' => 'إنشاء',
        ],
        'UPDATE' => [
            'en' => 'Update',
            'ar' => 'تحديث',
        ],
        'DELETE' => [
            'en' => 'Delete',
            'ar' => 'حذف',
        ],
        'VIEW' => [
            'en' => 'View',
            'ar' => 'عرض',
        ],
        'PASSWORD_RESET' => [
            'en' => 'Reset Password',
            'ar' => 'إعادة تعيين كلمة المرور',
        ],
        'ROLE_CHANGE' => [
            'en' => 'Change Role',
            'ar' => 'تغيير دور',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Sensitive Fields
    |--------------------------------------------------------------------------
    */

    'sensitive_fields' => [
        'password',
        'password_hash',
        'password_confirmation',
        'token',
        'api_key',
        'secret',
        'private_key',
        'credit_card',
        'ssn',
        'bank_account'
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue Configuration
    |--------------------------------------------------------------------------
    */

    'queue' => [
        'connection' => env('AUDIT_QUEUE_CONNECTION', 'redis'),
        'name' => env('AUDIT_QUEUE_NAME', 'audit-events'),
        'retry_after' => env('AUDIT_QUEUE_RETRY_AFTER', 90),
        'max_attempts' => env('AUDIT_QUEUE_MAX_ATTEMPTS', 3),
    ]
];