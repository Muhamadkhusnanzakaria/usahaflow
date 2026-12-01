<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Currency & plans
    |--------------------------------------------------------------------------
    |
    | Billing is manual for now: an owner requests a plan change and a platform
    | admin activates it after receiving payment. Prices and limits live here so
    | the database can be seeded and re-synced without code changes.
    |
    */

    'currency' => env('BILLING_CURRENCY', 'IDR'),

    'free_plan_code' => 'free',

    'pro_plan_code' => 'pro',

    /*
    |--------------------------------------------------------------------------
    | Trial
    |--------------------------------------------------------------------------
    |
    | Number of Pro trial days granted to a brand new workspace. Zero disables
    | the trial and starts every workspace on the free plan.
    |
    */

    'trial_days' => (int) env('BILLING_TRIAL_DAYS', 0),

    'plans' => [

        'free' => [
            'name' => 'Gratis',
            'description' => 'Untuk mencoba alur kerja UsahaFlow tanpa biaya.',
            'price_monthly' => 0,
            'price_yearly' => 0,
            'limits' => [
                'clients' => 5,
                'projects' => 5,
                'invoices_per_month' => 10,
                'members' => 1,
            ],
            'features' => [
                'Klien, proyek, dan tugas',
                'Invoice dan pembayaran manual',
                'Dashboard dan laporan dasar',
                '1 anggota (pemilik)',
            ],
            'is_active' => true,
            'sort_order' => 1,
        ],

        'pro' => [
            'name' => 'Pro',
            'description' => 'Untuk freelancer dan tim kecil yang butuh ruang lebih luas.',
            'price_monthly' => (float) env('BILLING_PRO_PRICE_MONTHLY', 99000),
            'price_yearly' => (float) env('BILLING_PRO_PRICE_YEARLY', 990000),
            'limits' => [
                'clients' => null,
                'projects' => null,
                'invoices_per_month' => null,
                'members' => 10,
            ],
            'features' => [
                'Klien dan proyek tanpa batas',
                'Invoice bulanan tanpa batas',
                'Hingga 10 anggota tim',
                'Dukungan prioritas',
            ],
            'is_active' => true,
            'sort_order' => 2,
        ],

    ],

];
