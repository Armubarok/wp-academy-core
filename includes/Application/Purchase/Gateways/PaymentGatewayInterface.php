<?php
/**
 * Payment Gateway Interface.
 *
 * @package WPAcademy\Application\Purchase\Gateways
 */

declare(strict_types=1);

namespace WPAcademy\Application\Purchase\Gateways;

interface PaymentGatewayInterface
{
    /**
     * Get the unique identifier for this gateway (e.g. 'stripe', 'airwallex').
     *
     * @return string
     */
    public function getProviderId(): string;

    /**
     * Generate a checkout URL or session ID for the given product.
     *
     * @param int $userId The WordPress user ID.
     * @param int $productId The ID of the course or lesson.
     * @param string $productType 'course' or 'lesson'.
     * @param int $amountMinorUnits Amount in minor units (e.g. cents).
     * @param string $currency The currency code (e.g. 'IDR', 'USD').
     * @param string $returnUrl The URL to return to after payment.
     * @return string The checkout URL or token.
     */
    public function createCheckoutSession(
        int $userId,
        int $productId,
        string $productType,
        int $amountMinorUnits,
        string $currency,
        string $returnUrl
    ): string;

    /**
     * Handle incoming webhooks from the payment provider.
     *
     * @param string $rawBody The raw HTTP request body.
     * @param string $signature The verification signature (optional).
     * @return void
     * @throws \RuntimeException If signature verification fails or payload is invalid.
     */
    public function handleWebhook(string $rawBody, string $signature = ''): void;
}
