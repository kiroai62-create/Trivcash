<?php

/*
 * TrivCash product configuration. Every value is environment-driven so that
 * development, test and production can differ without code changes.
 */
return [

    'support' => [
        'email' => env('TRIVCASH_SUPPORT_EMAIL', 'support@trivcash.com'),
        // Shown to users. Keep in line with actual staffing.
        'response_time_text' => env('TRIVCASH_SUPPORT_RESPONSE_TEXT', 'We aim to reply within 2 business days (Monday to Friday, 10:00–18:00 IST).'),
        'payment_response_time_text' => env('TRIVCASH_SUPPORT_PAYMENT_RESPONSE_TEXT', 'Payment issues are prioritised. We aim to reply within 1 business day.'),
    ],

    'rules' => [
        // Rules verified longer ago than this are shown with a warning.
        'stale_warning_days' => (int) env('TRIVCASH_RULE_STALE_WARNING_DAYS', 90),
        // Rules verified longer ago than this are not used for recommendations at all.
        'stale_block_days' => (int) env('TRIVCASH_RULE_STALE_BLOCK_DAYS', 365),
        // Results within this share of the purchase amount are reported as a close call.
        'close_call_bps' => (int) env('TRIVCASH_CLOSE_CALL_BPS', 10),
        // Whether the person who drafted a rule may also approve it. Keep false in production.
        'allow_self_review' => (bool) env('TRIVCASH_RULES_ALLOW_SELF_REVIEW', false),
    ],

    'limits' => [
        'max_cards_per_user' => (int) env('TRIVCASH_MAX_CARDS_PER_USER', 30),
        'max_loyalty_accounts_per_user' => (int) env('TRIVCASH_MAX_LOYALTY_ACCOUNTS', 50),
        'max_goals_per_user' => (int) env('TRIVCASH_MAX_GOALS', 25),
        'max_purchase_paise' => (int) env('TRIVCASH_MAX_PURCHASE_PAISE', 10_000_000_00), // ₹1 crore
        'max_points' => (int) env('TRIVCASH_MAX_POINTS', 1_000_000_000),
        'page_size' => 20,
        'max_page_size' => 100,
    ],

    'rate_limits' => [
        'login_per_minute' => (int) env('RL_LOGIN_PER_MINUTE', 5),
        'register_per_hour' => (int) env('RL_REGISTER_PER_HOUR', 10),
        'password_reset_per_hour' => (int) env('RL_PASSWORD_RESET_PER_HOUR', 5),
        'verification_per_hour' => (int) env('RL_VERIFICATION_PER_HOUR', 6),
        'mfa_per_minute' => (int) env('RL_MFA_PER_MINUTE', 5),
        'api_per_minute' => (int) env('RL_API_PER_MINUTE', 120),
        'search_per_minute' => (int) env('RL_SEARCH_PER_MINUTE', 60),
        'compare_per_minute' => (int) env('RL_COMPARE_PER_MINUTE', 20),
        'assistant_per_hour' => (int) env('RL_ASSISTANT_PER_HOUR', 30),
        'tickets_per_hour' => (int) env('RL_TICKETS_PER_HOUR', 5),
        'exports_per_day' => (int) env('RL_EXPORTS_PER_DAY', 3),
        'contact_per_hour' => (int) env('RL_CONTACT_PER_HOUR', 5),
        'webhooks_per_minute' => (int) env('RL_WEBHOOKS_PER_MINUTE', 600),
        'admin_login_per_minute' => (int) env('RL_ADMIN_LOGIN_PER_MINUTE', 5),
    ],

    'privacy' => [
        'export_ttl_hours' => (int) env('TRIVCASH_EXPORT_TTL_HOURS', 48),
        'deletion_grace_days' => (int) env('TRIVCASH_DELETION_GRACE_DAYS', 14),
        'policy_version' => env('TRIVCASH_POLICY_VERSION', '2026-12-07'),
        'terms_version' => env('TRIVCASH_TERMS_VERSION', '2026-12-07'),
        'audit_log_retention_days' => (int) env('TRIVCASH_AUDIT_RETENTION_DAYS', 730),
        'comparison_retention_days' => (int) env('TRIVCASH_COMPARISON_RETENTION_DAYS', 365),
    ],

    'admin' => [
        // Optional dedicated host for the admin panel, e.g. admin.trivcash.com. Null = /admin on the main host.
        'domain' => env('ADMIN_DOMAIN'),
        'path' => env('ADMIN_PATH', 'admin'),
        'reauth_minutes' => (int) env('ADMIN_REAUTH_MINUTES', 10),
        'session_idle_minutes' => (int) env('ADMIN_SESSION_IDLE_MINUTES', 30),
        // Optional comma-separated CIDR allowlist for the admin panel.
        'ip_allowlist' => array_filter(array_map('trim', explode(',', (string) env('ADMIN_IP_ALLOWLIST', '')))),
    ],

    'api' => [
        'token_ttl_days' => (int) env('API_TOKEN_TTL_DAYS', 30),
    ],

    // Demo catalogue is clearly labelled and refused in production.
    'demo_data_allowed' => env('APP_ENV') !== 'production' && (bool) env('TRIVCASH_ALLOW_DEMO_DATA', true),
];
