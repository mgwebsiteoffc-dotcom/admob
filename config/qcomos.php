<?php

return [
    /*
    |--------------------------------------------------------------------------
    | QcomOS platform configuration
    |--------------------------------------------------------------------------
    */
    'trial_days' => (int) env('QCOMOS_TRIAL_DAYS', 14),
    'billing_grace_days' => (int) env('QCOMOS_BILLING_GRACE_DAYS', 7),
    'default_plan' => env('QCOMOS_DEFAULT_PLAN', 'growth'),
    'data_region' => env('QCOMOS_DATA_REGION', 'in'),
    'audit_retention_days' => (int) env('QCOMOS_AUDIT_RETENTION_DAYS', 400),

    'superadmin' => [
        'email' => env('QCOMOS_SUPERADMIN_EMAIL', 'admin@qcomos.in'),
        'password' => env('QCOMOS_SUPERADMIN_PASSWORD', 'change-me-now'),
    ],

    'blinkit' => [
        'sandbox_base' => env('QCOMOS_BLINKIT_SANDBOX_BASE', 'https://sandbox-brands.blinkit.dev/adservice/api/v1'),
        // Blinkit provides the live Ads API base URL during advertiser onboarding.
        // Do not route production keys to the sandbox host.
        'production_base' => env('QCOMOS_BLINKIT_PRODUCTION_BASE'),
        'rate_limit_per_minute' => (int) env('QCOMOS_BLINKIT_RATE_LIMIT', 200),
        'timeout' => (int) env('QCOMOS_BLINKIT_TIMEOUT', 30),
        'max_batch' => 10,
        'campaign_types' => [
            'PRODUCT_LISTING', 'PRODUCT_RECOMMENDATION', 'PRODUCT_INJECTION_DIY',
            'BRAND_BOOSTER', 'BANNER_DIY', 'SHELF_DIY', 'STORY_DIY',
            'BRAND_SPOTLIGHT_DIY', 'BANNER_LISTING',
        ],
        'campaign_type_labels' => [
            'PRODUCT_LISTING' => 'Sponsored product listing',
            'PRODUCT_RECOMMENDATION' => 'Product recommendation ad',
            'PRODUCT_INJECTION_DIY' => 'Product discovery ad',
            'BRAND_BOOSTER' => 'Brand Booster',
            'BANNER_DIY' => 'Banner ad',
            'SHELF_DIY' => 'Category shelf ad',
            'STORY_DIY' => 'Story ad',
            'BRAND_SPOTLIGHT_DIY' => 'Brand spotlight',
            'BANNER_LISTING' => 'Banner listing',
        ],
        'performance_types' => [
            'PRODUCT_LISTING', 'PRODUCT_RECOMMENDATION', 'PRODUCT_INJECTION_DIY', 'BRAND_BOOSTER',
        ],
        'visual_types' => [
            'BANNER_DIY', 'SHELF_DIY', 'STORY_DIY', 'BRAND_SPOTLIGHT_DIY', 'BANNER_LISTING',
        ],
    ],

    'plans' => [
        'incubator' => [
            'name' => 'Incubator', 'price' => 0, 'platforms' => 1, 'workspaces' => 1,
            'seats' => 2, 'ad_spend_cap' => 100000, 'recon_orders' => 0,
            'products' => ['adpilot'], 'features' => ['read_only', 'manual_actions'],
        ],
        'growth' => [
            'name' => 'AdPilot Growth', 'price' => 24999, 'platforms' => 1, 'workspaces' => 1,
            'seats' => 5, 'ad_spend_cap' => 1000000, 'recon_orders' => 0,
            'products' => ['adpilot'], 'features' => ['automation', 'alerts', 'reports', 'watchlist'],
        ],
        'scale' => [
            'name' => 'AdPilot Scale', 'price' => 59999, 'platforms' => 3, 'workspaces' => 3,
            'seats' => 15, 'ad_spend_cap' => 2500000, 'recon_orders' => 0,
            'products' => ['adpilot', 'shelfpilot'], 'features' => ['automation', 'alerts', 'reports', 'watchlist', 'benchmarks', 'api', 'audit_log'],
        ],
        'agency' => [
            'name' => 'Agency', 'price' => 99999, 'platforms' => 10, 'workspaces' => 25,
            'seats' => 100, 'ad_spend_cap' => 10000000, 'recon_orders' => 0,
            'products' => ['adpilot', 'shelfpilot', 'profitpilot'], 'features' => ['automation', 'alerts', 'reports', 'watchlist', 'benchmarks', 'api', 'audit_log', 'white_label', 'multi_brand'],
        ],
        'recon_starter' => [
            'name' => 'ReconPilot Starter', 'price' => 35000, 'platforms' => 1, 'workspaces' => 1,
            'seats' => 5, 'ad_spend_cap' => 0, 'recon_orders' => 15000,
            'products' => ['reconpilot'], 'features' => ['recon_monthly_close'],
        ],
        'recon_scale' => [
            'name' => 'ReconPilot Managed', 'price' => 85000, 'platforms' => 3, 'workspaces' => 3,
            'seats' => 10, 'ad_spend_cap' => 0, 'recon_orders' => 60000,
            'products' => ['reconpilot'], 'features' => ['recon_monthly_close', 'claim_desk', 'audit_pack'],
        ],
        'enterprise' => [
            'name' => 'Enterprise', 'price' => 0, 'platforms' => 99, 'workspaces' => 99,
            'seats' => 999, 'ad_spend_cap' => PHP_INT_MAX, 'recon_orders' => PHP_INT_MAX,
            'products' => ['adpilot', 'shelfpilot', 'reconpilot', 'profitpilot'], 'features' => ['all'],
        ],
    ],

    'products' => [
        'adpilot' => 'AdPilot',
        'shelfpilot' => 'ShelfPilot',
        'reconpilot' => 'ReconPilot',
        'profitpilot' => 'ProfitPilot',
    ],

    'platforms' => [
        'blinkit' => ['name' => 'Blinkit', 'driver' => 'blinkit_api'],
        'zepto' => ['name' => 'Zepto', 'driver' => 'report_ingest'],
        'instamart' => ['name' => 'Swiggy Instamart', 'driver' => 'report_ingest'],
        'bigbasket' => ['name' => 'BigBasket Now', 'driver' => 'report_ingest'],
        'tally' => ['name' => 'Tally / Zoho Books', 'driver' => 'ledger'],
        'shopify' => ['name' => 'Shopify', 'driver' => 'shopify_api'],
    ],
];