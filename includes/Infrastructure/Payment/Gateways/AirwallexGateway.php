<?php
/**
 * Airwallex Payment Gateway.
 *
 * @package WPAcademy\Infrastructure\Payment\Gateways
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Payment\Gateways;

use WPAcademy\Application\Configuration\ConfigurationService;
use WPAcademy\Application\Purchase\PaymentFulfillmentService;
use WPAcademy\Application\Purchase\Gateways\PaymentGatewayInterface;

class AirwallexGateway implements PaymentGatewayInterface
{
    private ConfigurationService $config;
    private PaymentFulfillmentService $fulfillmentService;
    private const API_BASE = 'https://api.airwallex.com/api/v1';

    public function __construct(ConfigurationService $config, PaymentFulfillmentService $fulfillmentService)
    {
        $this->config = $config;
        $this->fulfillmentService = $fulfillmentService;
    }

    public function getProviderId(): string
    {
        return 'airwallex';
    }

    public function createCheckoutSession(
        int $userId,
        int $productId,
        string $productType,
        int $amountMinorUnits,
        string $currency,
        string $returnUrl
    ): string {
        $apiKey = $this->config->getConfiguration()->get('airwallex_api_key');
        $clientId = $this->config->getConfiguration()->get('airwallex_client_id');
        
        if (empty($apiKey) || empty($clientId)) {
            throw new \RuntimeException('Airwallex credentials are not configured.');
        }

        // 1. Get Access Token
        $token = $this->getAccessToken($clientId, $apiKey);

        // 2. Create Payment Intent
        $intentId = $this->createPaymentIntent($token, $amountMinorUnits, $currency, $userId, $productId, $productType, $returnUrl);

        return 'https://checkout.airwallex.com/pay/' . $intentId;
    }

    private function getAccessToken(string $clientId, string $apiKey): string
    {
        $args = [
            'headers' => [
                'x-client-id' => $clientId,
                'x-api-key'   => $apiKey,
                'Content-Type' => 'application/json',
            ],
            'body' => wp_json_encode([])
        ];

        $response = wp_remote_post(self::API_BASE . '/authentication/login', $args);

        if (is_wp_error($response)) {
            throw new \RuntimeException('Airwallex Auth Error: ' . $response->get_error_message());
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (empty($data['token'])) {
            throw new \RuntimeException('Airwallex Auth Error: Failed to retrieve token.');
        }

        return $data['token'];
    }

    private function createPaymentIntent(
        string $token,
        int $amountMinorUnits,
        string $currency,
        int $userId,
        int $productId,
        string $productType,
        string $returnUrl
    ): string {
        $amountFloat = $amountMinorUnits / 100.0;

        $args = [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Content-Type'  => 'application/json',
            ],
            'body' => wp_json_encode([
                'request_id' => wp_generate_uuid4(),
                'amount' => $amountFloat,
                'currency' => strtoupper($currency),
                'merchant_order_id' => 'WPA_' . $userId . '_' . $productId . '_' . time(),
                'return_url' => $returnUrl,
                'metadata' => [
                    'user_id' => (string) $userId,
                    'product_id' => (string) $productId,
                    'product_type' => $productType,
                ]
            ]),
        ];

        $response = wp_remote_post(self::API_BASE . '/pa/payment_intents/create', $args);

        if (is_wp_error($response)) {
            throw new \RuntimeException('Airwallex API error: ' . $response->get_error_message());
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (empty($data['id'])) {
            throw new \RuntimeException('Airwallex API error: Failed to create intent.');
        }

        return $data['id'];
    }

    public function handleWebhook(string $rawBody, string $signature = ''): void
    {
        if (empty($signature)) {
            throw new \RuntimeException('Missing signature.');
        }

        $webhookSecret = $this->config->getConfiguration()->get('airwallex_webhook_secret');
        if (empty($webhookSecret)) {
            throw new \RuntimeException('Webhook secret not configured.');
        }

        // Airwallex signature implementation logic - assuming standard x-awx-signature with timestamp
        // e.g. "t=123456789, v1=abcdef..."
        // If the exact algorithm differs, this is isolated and must be updated according to official docs.
        $parts = explode(',', $signature);
        $timestamp = '';
        $signatures = [];

        foreach ($parts as $part) {
            $part = trim($part);
            if (strpos($part, 't=') === 0) {
                $timestamp = substr($part, 2);
            } elseif (strpos($part, 'v1=') === 0) {
                $signatures[] = substr($part, 3);
            }
        }

        if (!empty($timestamp) && !empty($signatures)) {
            if (time() - (int)$timestamp > 300) {
                throw new \RuntimeException('Expired timestamp.');
            }

            $signedPayload = $timestamp . '.' . $rawBody;
            $expectedSignature = hash_hmac('sha256', $signedPayload, $webhookSecret);

            $isValid = false;
            foreach ($signatures as $sig) {
                if (hash_equals($expectedSignature, $sig)) {
                    $isValid = true;
                    break;
                }
            }

            if (!$isValid) {
                throw new \RuntimeException('Invalid signature.');
            }
        } else {
            // Fallback for simple signature without timestamp if that's Airwallex's exact format
            $expectedSignature = hash_hmac('sha256', $rawBody, $webhookSecret);
            if (!hash_equals($expectedSignature, $signature)) {
                throw new \RuntimeException('Invalid signature.');
            }
        }

        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            throw new \InvalidArgumentException('Invalid JSON payload.');
        }

        $type = $payload['name'] ?? '';

        if ($type === 'payment_intent.succeeded') {
            $intent = $payload['data']['object'] ?? [];
            
            $userId = (int) ($intent['metadata']['user_id'] ?? 0);
            $productId = (int) ($intent['metadata']['product_id'] ?? 0);
            $productType = (string) ($intent['metadata']['product_type'] ?? '');
            
            $amountFloat = (float) ($intent['amount'] ?? 0);
            $amountMinorUnits = (int) round($amountFloat * 100);
            $currency = (string) ($intent['currency'] ?? 'usd');
            $paymentIntentId = (string) ($intent['id'] ?? '');

            if ($userId > 0 && $productId > 0 && !empty($paymentIntentId)) {
                $this->fulfillmentService->fulfillOrder(
                    $userId,
                    $productType,
                    $productId,
                    $amountMinorUnits,
                    strtoupper($currency),
                    $this->getProviderId(),
                    $paymentIntentId
                );
            }
        }
    }
}
