<?php

return [
    'site_name' => (string) env('SEO_SITE_NAME', 'OBRAVA.CL'),

    'home_title' => (string) env(
        'SEO_HOME_TITLE',
        'OBRAVA.CL — Abastecimiento industrial B2B en Chile'
    ),

    'default_description' => (string) env(
        'SEO_DEFAULT_DESCRIPTION',
        'Abastecimiento industrial B2B para empresas en Chile: herramientas, EPP, pernos, consumibles, materiales y maquinaria con cotización formal, facturación y despacho.'
    ),

    'default_image' => (string) env('SEO_DEFAULT_IMAGE', '/images/brand/seo/og-default.jpg'),

    'title_max_length' => 62,
    'description_max_length' => 158,

    'locale' => 'es_CL',
    'language' => 'es-CL',

    'twitter_handle' => (string) env('SEO_TWITTER_HANDLE', ''),

    'verification' => [
        'google' => env('SEO_GOOGLE_VERIFICATION'),
        'bing' => env('SEO_BING_VERIFICATION'),
    ],

    'organization' => [
        'legal_name' => (string) env('SEO_LEGAL_NAME', 'OBRAVA.CL SpA'),
        'logo' => (string) env('SEO_LOGO', '/images/brand/isotipo/Avatar_1080.png'),
        'country' => 'CL',
        'region' => 'Región Metropolitana',
    ],

    'sitemap' => [
        'directory' => 'sitemaps',
        'products_per_file' => 5000,
        'products_path' => 'productos',
        'categories_path' => 'categoria',
        'brands_path' => 'marca',
    ],
];
