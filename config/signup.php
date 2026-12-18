<?php

/*
 * Self-service sign-up on the central site: a new teacher or center picks a subdomain and gets a trial.
 */
return [

    'enabled' => (bool) env('SIGNUP_ENABLED', true),

    // New platforms are served on {subdomain}.{base_domain}. Point a wildcard DNS record at the server.
    'base_domain' => env('TENANT_BASE_DOMAIN', 'localhost'),

    // Subdomains nobody may take, because the platform uses them or they would confuse visitors.
    'reserved_subdomains' => [
        'www', 'admin', 'api', 'app', 'mail', 'smtp', 'ftp', 'dashboard', 'portal', 'help', 'support',
        'billing', 'status', 'blog', 'static', 'cdn', 'assets', 'media', 'test', 'demo', 'register', 'signup',
    ],

];
