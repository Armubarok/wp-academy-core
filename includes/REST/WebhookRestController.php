<?php
/**
 * Webhook REST Controller for Payment Gateways.
 *
 * @package WPAcademy\REST
 */

declare(strict_types=1);

namespace WPAcademy\REST;

use WP_REST_Controller;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;
use WPAcademy\Infrastructure\Payment\Gateways\StripeGateway;
use WPAcademy\Infrastructure\Payment\Gateways\AirwallexGateway;

class WebhookRestController extends WP_REST_Controller
{
    private StripeGateway $stripeGateway;
    private AirwallexGateway $airwallexGateway;

    public function __construct(StripeGateway $stripeGateway, AirwallexGateway $airwallexGateway)
    {
        $this->namespace = 'academy/v1';
        $this->rest_base = 'webhooks';
        $this->stripeGateway = $stripeGateway;
        $this->airwallexGateway = $airwallexGateway;
    }

    public function register_routes(): void
    {
        register_rest_route($this->namespace, '/' . $this->rest_base . '/stripe', [
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [$this, 'handleStripeWebhook'],
                'permission_callback' => '__return_true',
            ],
        ]);

        register_rest_route($this->namespace, '/' . $this->rest_base . '/airwallex', [
            [
                'methods'             => \WP_REST_Server::CREATABLE,
                'callback'            => [$this, 'handleAirwallexWebhook'],
                'permission_callback' => '__return_true',
            ],
        ]);
    }

    public function handleStripeWebhook(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $rawBody = $request->get_body();
        $signature = $request->get_header('stripe-signature') ?: '';

        try {
            $this->stripeGateway->handleWebhook($rawBody, $signature);
            return new WP_REST_Response(['status' => 'success'], 200);
        } catch (\InvalidArgumentException $e) {
            return new WP_Error('webhook_error', 'Invalid payload.', ['status' => 400]);
        } catch (\DomainException $e) {
            return new WP_Error('webhook_unauthorized', 'Unauthorized.', ['status' => 401]);
        } catch (\Throwable $e) {
            error_log('WPAcademy Stripe webhook processing error: ' . $e->getMessage());
            return new WP_Error('webhook_processing_error', 'Webhook processing failed.', ['status' => 500]);
        }
    }

    public function handleAirwallexWebhook(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $rawBody = $request->get_body();
        // The actual Airwallex signature header might be 'x-awx-signature'.
        $signature = $request->get_header('x-awx-signature') ?: '';

        try {
            $this->airwallexGateway->handleWebhook($rawBody, $signature);
            return new WP_REST_Response(['status' => 'success'], 200);
        } catch (\InvalidArgumentException $e) {
            return new WP_Error('webhook_error', 'Invalid payload.', ['status' => 400]);
        } catch (\Exception $e) {
            return new WP_Error('webhook_unauthorized', 'Unauthorized.', ['status' => 401]);
        }
    }
}
