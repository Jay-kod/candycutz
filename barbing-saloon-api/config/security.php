<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Step-Up Authentication Enforcement for Sensitive Admin Mutations
    |--------------------------------------------------------------------------
    | Active automatically in production (or when SECURITY_ENFORCE_STEP_UP=true),
    | or toggled per salon setting (`admin_step_up_required`).
    */
    'enforce_step_up' => (bool) env('SECURITY_ENFORCE_STEP_UP', env('APP_ENV') === 'production'),

    /*
    |--------------------------------------------------------------------------
    | Step-Up Verification Token TTL (seconds)
    |--------------------------------------------------------------------------
    */
    'step_up_ttl_seconds' => (int) env('SECURITY_STEP_UP_TTL', 600),

    /*
    |--------------------------------------------------------------------------
    | Admin / Super Admin Access Token Lifetime (hours)
    |--------------------------------------------------------------------------
    */
    'admin_token_hours' => (int) env('SECURITY_ADMIN_TOKEN_HOURS', 4),

    /*
    |--------------------------------------------------------------------------
    | Admin Login Brute-Force Lockout
    |--------------------------------------------------------------------------
    */
    'admin_lockout_attempts' => (int) env('SECURITY_ADMIN_LOCKOUT_ATTEMPTS', 5),
    'admin_lockout_minutes' => (int) env('SECURITY_ADMIN_LOCKOUT_MINUTES', 15),

    /*
    |--------------------------------------------------------------------------
    | Demo Login Gate
    |--------------------------------------------------------------------------
    */
    'demo_login_allowed' => filter_var(
        env('DEMO_LOGIN_ALLOWED', env('APP_ENV') !== 'production'),
        FILTER_VALIDATE_BOOLEAN
    ),
];
