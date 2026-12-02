<?php

use Transbank\Webpay\WebpayPlus;

return [
    'enabled' => (bool) env('WEBPAY_ENABLED', false),
    'environment' => env('WEBPAY_ENVIRONMENT', 'integration'),
    'commerce_code' => env('WEBPAY_COMMERCE_CODE', WebpayPlus::INTEGRATION_COMMERCE_CODE),
    'api_key' => env('WEBPAY_API_KEY', WebpayPlus::INTEGRATION_API_KEY),
    'timeout' => (int) env('WEBPAY_TIMEOUT', 30),
];
