<?php

return [

    // Vacío: se usa el de XAMPP si existe, o el que esté en el PATH
    'mysqldump' => env('MYSQLDUMP_PATH', ''),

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

    'whatsapp' => [
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'business_account_id' => env('WHATSAPP_BUSINESS_ACCOUNT_ID'),
        'graph_version' => env('WHATSAPP_GRAPH_VERSION', 'v25.0'),
        'default_country_code' => env('WHATSAPP_DEFAULT_COUNTRY_CODE', '51'),
    ],

    'perudevs' => [
        'base_url' => env('PERUDEVS_BASE_URL', 'https://api.perudevs.com/api/v1'),
        'token' => env('PERUDEVS_TOKEN'),
        'timeout' => (int) env('PERUDEVS_TIMEOUT', 10),
    ],

    'tmdb' => [
        'api_key' => env('TMDB_API_KEY'),
        'read_access_token' => env('TMDB_READ_ACCESS_TOKEN'),
        'base_url' => env('TMDB_BASE_URL', 'https://api.themoviedb.org/3'),
        'image_base_url' => env('TMDB_IMAGE_BASE_URL', 'https://image.tmdb.org/t/p'),
        'language' => env('TMDB_LANGUAGE', 'es-PE'),
        'region' => env('TMDB_REGION', 'PE'),
        'timeout' => (int) env('TMDB_TIMEOUT', 15),
    ],

    'open_food_facts' => [
        'base_url' => env('OPEN_FOOD_FACTS_BASE_URL', 'https://world.openfoodfacts.org'),
        'search_base_url' => env('OPEN_FOOD_FACTS_SEARCH_BASE_URL', 'https://search.openfoodfacts.org'),
        'locale' => env('OPEN_FOOD_FACTS_LOCALE', 'es'),
        'country' => env('OPEN_FOOD_FACTS_COUNTRY', 'pe'),
        'timeout' => (int) env('OPEN_FOOD_FACTS_TIMEOUT', 12),
        'user_agent' => env('OPEN_FOOD_FACTS_USER_AGENT'),
    ],

];
