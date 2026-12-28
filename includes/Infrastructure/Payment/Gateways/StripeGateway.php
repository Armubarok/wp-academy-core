<?php
/**
 * Stripe Payment Gateway.
 *
 * @package WPAcademy\Infrastructure\Payment\Gateways
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Payment\Gateways;

use WPAcademy\Application\Configuration\ConfigurationService;
use WPAcademy\Application\Purchase\Gateways\PaymentGatewayInterface;
use WPAcademy\Application\Purchase\PaymentFulfillmentService;

class StripeGateway implements PaymentGatewayInterface
{
    private ConfigurationService $config;
    private PaymentFulfillmentService $fulfillmentService;
    private const API_BASE = 'https://api.stripe.com/v1';

    public function __construct(ConfigurationService $config, PaymentFulfillmentService $fulfillmentService)
    {
        $this->config = $config;
        $this->fulfillmentService = $fulfillmentService;
    }

    public function getProviderId(): string
    {
        return 'stripe';
    }

    public function createCheckoutSession(
        int $userId,
        int $productId,
        string $productType,
        int $amountMinorUnits,
        string $currency,
        string $returnUrl
    ): string {
        $secretKey = $this->config->getConfiguration()->get('stripe_secret_key');
        if (empty($secretKey)) {
            throw new \RuntimeException('Stripe Secret Key is not configured.');
        }

        $productName = get_the_title($productId) ?: 'WP Academy Product';
        $separator = str_contains($returnUrl, '?') ? '&' : '?';

        $args = [
            'headers' => [
                'Authorization' => 'Bearer ' . $secretKey,
                'Content-Type'  => 'application/x-www-form-urlencoded',
            ],
            'body' => http_build_query([
                'success_url' => $returnUrl . $separator . 'session_id={CHECKOUT_SESSION_ID}',
                'cancel_url'  => $returnUrl . $separator . 'cancel=1',
                'mode'        => 'payment',
                'line_items'  => [
                    0 => [
                        'price_data' => [
                            'currency'     => strtolower($currency),
                            'unit_amount'  => $amountMinorUnits,
                            'product_data' => [
                                'name' => $productName,
                            ],
                        ],
                        'quantity' => 1,
                    ],
                ],
                'client_reference_id' => (string) $userId,
                'metadata' => [
                    'user_id'      => (string) $userId,
                    'product_id'   => (string) $productId,
                    'product_type' => $productType,
                ],
            ]),
        ];

        $response = wp_remote_post(self::API_BASE . '/checkout/sessions', $args);

        if (is_wp_error($response)) {
            throw new \RuntimeException('Stripe API error: ' . $response->get_error_message());
        }

        $statusCode = (int) wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (isset($data['error']['message'])) {
            throw new \RuntimeException('Stripe API error: ' . $data['error']['message']);
        }

        if ($statusCode >= 400) {
            throw new \RuntimeException('Stripe API returned HTTP ' . $statusCode . '.');
        }

        if (!isset($data['url']) || !is_string($data['url'])) {
            throw new \RuntimeException('Stripe checkout URL not returned.');
        }

        return $data['url'];
    }

    public function handleWebhook(string $rawBody, string $signature = ''): void
    {
        if (empty($signature)) {
            throw new \DomainException('Missing signature.');
        }

        $webhookSecret = $this->config->getConfiguration()->get('stripe_webhook_secret');
        if (empty($webhookSecret)) {
            throw new \DomainException('Webhook secret not configured.');
        }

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

        if (empty($timestamp) || !ctype_digit($timestamp) || empty($signatures)) {
            throw new \DomainException('Malformed signature.');
        }

        // Reject both stale and far-future timestamps outside the 5-minute replay window.
        if (abs(time() - (int) $timestamp) > 300) {
            throw new \DomainException('Expired timestamp.');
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
            throw new \DomainException('Invalid signature.');
        }

        $payload = json_decode($rawBody, true);
        if (!is_array($payload)) {
            throw new \InvalidArgumentException('Invalid JSON payload.');
        }

        $type = $payload['type'] ?? '';

        if ($type === 'checkout.session.completed' || $type === 'checkout.session.async_payment_succeeded') {
            $session = $payload['data']['object'] ?? [];
            $paymentStatus = (string) ($session['payment_status'] ?? '');

            // Do not fulfill unpaid async checkout sessions until payment succeeds.
            if ($type === 'checkout.session.completed' && $paymentStatus !== '' && $paymentStatus !== 'paid' && $paymentStatus !== 'no_payment_required') {
                return;
            }

            $userId = (int) ($session['metadata']['user_id'] ?? 0);
            $productId = (int) ($session['metadata']['product_id'] ?? 0);
            $productType = (string) ($session['metadata']['product_type'] ?? '');
            $amount = (int) ($session['amount_total'] ?? 0);
            $currency = (string) ($session['currency'] ?? 'usd');
            $reference = (string) ($session['payment_intent'] ?? '');
            if ($reference === '') {
                $reference = (string) ($session['id'] ?? '');
            }

            if ($userId > 0 && $productId > 0 && in_array($productType, ['course', 'lesson'], true) && $amount >= 0 && $reference !== '') {
                $this->fulfillmentService->fulfillOrder(
                    $userId,
                    $productType,
                    $productId,
                    $amount,
                    strtoupper($currency),
                    $this->getProviderId(),
                    $reference
                );
            }
        }
    }
}
