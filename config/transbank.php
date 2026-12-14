<?php

use Transbank\Webpay\WebpayPlus;

$environment = strtolower((string) env('WEBPAY_ENVIRONMENT', 'integration'));
$isProduction = in_array($environment, ['production', 'live', 'produccion'], true);

$commerceCode = trim((string) env('WEBPAY_COMMERCE_CODE')) ?: WebpayPlus::INTEGRATION_COMMERCE_CODE;
$apiKey = trim((string) env('WEBPAY_API_KEY')) ?: WebpayPlus::INTEGRATION_API_KEY;

$hasCredentials = trim($commerceCode) !== '' && trim($apiKey) !== '';
$usesIntegrationCredentials = $commerceCode === WebpayPlus::INTEGRATION_COMMERCE_CODE
    || $apiKey === WebpayPlus::INTEGRATION_API_KEY;

// Nunca habilitar producción con credenciales de integración: el cliente
// vería Webpay real pero la pasarela respondería como ambiente de pruebas.
$credentialsReady = $hasCredentials && (! $isProduction || ! $usesIntegrationCredentials);
$requested = (bool) env('WEBPAY_ENABLED', false);

return [
    'enabled' => $requested && $credentialsReady,
    'requested' => $requested,
    'credentials_ready' => $credentialsReady,
    'uses_integration_credentials' => $usesIntegrationCredentials,
    'environment' => $environment,
    'commerce_code' => $commerceCode,
    'api_key' => $apiKey,
    'timeout' => (int) env('WEBPAY_TIMEOUT', 30),
];
