<?php
/**
 * Unit tests for StripeGateway signature verification, replay protection, payment status gating, and checkout URLs.
 *
 * @package WPAcademy\Tests\Unit\Infrastructure\Payment
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Infrastructure\Payment;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Configuration\ConfigurationService;
use WPAcademy\Application\Purchase\PaymentFulfillmentService;
use WPAcademy\Domain\Configuration\Configuration;
use WPAcademy\Domain\Purchase\Purchase;
use WPAcademy\Infrastructure\Payment\Gateways\StripeGateway;

class StripeGatewayTest extends TestCase
{
    private const SECRET = 'whsec_unit_test_secret';

    private function makeGateway(PaymentFulfillmentService $fulfillmentService): StripeGateway
    {
        $configService = $this->createMock(ConfigurationService::class);
        $configService->method('getConfiguration')->willReturn(new Configuration([
            'stripe_secret_key'     => 'sk_test_unit_123',
            'stripe_webhook_secret' => self::SECRET,
        ]));

        return new StripeGateway($configService, $fulfillmentService);
    }

    private function sign(int $timestamp, string $body): string
    {
        return 't=' . $timestamp . ',v1=' . hash_hmac('sha256', $timestamp . '.' . $body, self::SECRET);
    }

    public function testCreatesCheckoutSessionWithConfiguredTestKeyAndProductMetadata(): void
    {
        $fulfill = $this->createMock(PaymentFulfillmentService::class);
        $gateway = $this->makeGateway($fulfill);
        $requestUrl = '';
        $requestArgs = [];

        $GLOBALS['mock_wp_remote_post_callback'] = static function (string $url, array $args) use (&$requestUrl, &$requestArgs): array {
            $requestUrl = $url;
            $requestArgs = $args;

            return [
                'response' => ['code' => 200],
                'body' => (string) json_encode(['url' => 'https://checkout.stripe.test/session']),
            ];
        };

        try {
            $checkoutUrl = $gateway->createCheckoutSession(
                7,
                10,
                'course',
                4900,
                'USD',
                'https://example.test/academy-thank-you?product_type=course'
            );
        } finally {
            unset($GLOBALS['mock_wp_remote_post_callback']);
        }

        $this->assertSame('https://api.stripe.com/v1/checkout/sessions', $requestUrl);
        $this->assertSame('Bearer sk_test_unit_123', $requestArgs['headers']['Authorization']);
        $this->assertSame('https://checkout.stripe.test/session', $checkoutUrl);

        parse_str($requestArgs['body'], $body);
        $this->assertSame('4900', $body['line_items'][0]['price_data']['unit_amount']);
        $this->assertSame('usd', $body['line_items'][0]['price_data']['currency']);
        $this->assertSame('7', $body['metadata']['user_id']);
        $this->assertSame('10', $body['metadata']['product_id']);
        $this->assertSame('course', $body['metadata']['product_type']);
        $this->assertSame(
            'https://example.test/academy-thank-you?product_type=course&session_id={CHECKOUT_SESSION_ID}',
            $body['success_url']
        );
    }

    public function testRejectsFutureTimestampOutsideTolerance(): void
    {
        $fulfill = $this->createMock(PaymentFulfillmentService::class);
        $fulfill->expects($this->never())->method('fulfillOrder');
        $gateway = $this->makeGateway($fulfill);

        $body = json_encode(['type' => 'ping', 'data' => ['object' => []]]);
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Expired timestamp.');
        $gateway->handleWebhook((string) $body, $this->sign(time() + 600, (string) $body));
    }

    public function testSkipsUnpaidCheckoutSessionCompleted(): void
    {
        $fulfill = $this->createMock(PaymentFulfillmentService::class);
        $fulfill->expects($this->never())->method('fulfillOrder');
        $gateway = $this->makeGateway($fulfill);

        $body = (string) json_encode([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id'             => 'cs_unpaid_1',
                    'payment_intent' => 'pi_unpaid_1',
                    'payment_status' => 'unpaid',
                    'amount_total'   => 4900,
                    'currency'       => 'usd',
                    'metadata'       => ['user_id' => '1', 'product_id' => '10', 'product_type' => 'course'],
                ],
            ],
        ]);

        $gateway->handleWebhook($body, $this->sign(time(), $body));
        $this->assertTrue(true);
    }

    public function testFulfillsPaidSessionAndFallsBackToSessionIdWhenNoPaymentIntent(): void
    {
        $fulfill = $this->createMock(PaymentFulfillmentService::class);
        $fulfill->expects($this->once())
            ->method('fulfillOrder')
            ->with(1, 'course', 10, 0, 'USD', 'stripe', 'cs_free_coupon_1')
            ->willReturn(new Purchase(1, 'course', 10, 0, 'USD', 'completed', 'stripe', 'cs_free_coupon_1'));

        $gateway = $this->makeGateway($fulfill);

        $body = (string) json_encode([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id'             => 'cs_free_coupon_1',
                    'payment_intent' => null,
                    'payment_status' => 'no_payment_required',
                    'amount_total'   => 0,
                    'currency'       => 'usd',
                    'metadata'       => ['user_id' => '1', 'product_id' => '10', 'product_type' => 'course'],
                ],
            ],
        ]);

        $gateway->handleWebhook($body, $this->sign(time(), $body));
    }

    public function testFulfillsAsyncPaymentSucceededEvent(): void
    {
        $fulfill = $this->createMock(PaymentFulfillmentService::class);
        $fulfill->expects($this->once())
            ->method('fulfillOrder')
            ->with(2, 'lesson', 55, 1999, 'EUR', 'stripe', 'pi_async_1')
            ->willReturn(new Purchase(2, 'lesson', 55, 1999, 'EUR', 'completed', 'stripe', 'pi_async_1'));

        $gateway = $this->makeGateway($fulfill);

        $body = (string) json_encode([
            'type' => 'checkout.session.async_payment_succeeded',
            'data' => [
                'object' => [
                    'id'             => 'cs_async_1',
                    'payment_intent' => 'pi_async_1',
                    'payment_status' => 'paid',
                    'amount_total'   => 1999,
                    'currency'       => 'eur',
                    'metadata'       => ['user_id' => '2', 'product_id' => '55', 'product_type' => 'lesson'],
                ],
            ],
        ]);

        $gateway->handleWebhook($body, $this->sign(time(), $body));
    }
}
