<?php
/**
 * Checkout REST Controller for free enrollment, direct payment gateways (Stripe / Airwallex), and order status lookup.
 *
 * @package WPAcademy\REST
 */

declare(strict_types=1);

namespace WPAcademy\REST;

use WP_Error;
use WP_REST_Controller;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use WPAcademy\Application\Configuration\ConfigurationService;
use WPAcademy\Application\Content\PricingValidator;
use WPAcademy\Application\Enrollment\EnrollmentService;
use WPAcademy\Application\Entitlement\EntitlementService;
use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;
use WPAcademy\Domain\Purchase\PurchaseRepositoryInterface;
use WPAcademy\Infrastructure\Payment\Gateways\AirwallexGateway;
use WPAcademy\Infrastructure\Payment\Gateways\StripeGateway;

class CheckoutRestController extends WP_REST_Controller
{
    private ConfigurationService $configurationService;
    private StripeGateway $stripeGateway;
    private AirwallexGateway $airwallexGateway;
    private PricingValidator $pricingValidator;
    private ?EnrollmentService $enrollmentService;
    private ?PurchaseRepositoryInterface $purchaseRepository;
    private ?EntitlementService $entitlementService;

    public function __construct(
        ConfigurationService $configurationService,
        StripeGateway $stripeGateway,
        AirwallexGateway $airwallexGateway,
        ?EnrollmentService $enrollmentService = null,
        ?PurchaseRepositoryInterface $purchaseRepository = null,
        ?EntitlementService $entitlementService = null
    ) {
        $this->namespace = 'academy/v1';
        $this->rest_base = 'checkout';
        $this->configurationService = $configurationService;
        $this->stripeGateway = $stripeGateway;
        $this->airwallexGateway = $airwallexGateway;
        $this->pricingValidator = new PricingValidator();
        $this->enrollmentService = $enrollmentService;
        $this->purchaseRepository = $purchaseRepository;
        $this->entitlementService = $entitlementService;
    }

    public function register_routes(): void
    {
        register_rest_route($this->namespace, '/' . $this->rest_base, [
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [$this, 'createCheckout'],
                'permission_callback' => [$this, 'checkPermission'],
            ],
        ]);

        register_rest_route($this->namespace, '/' . $this->rest_base . '/free', [
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [$this, 'enrollFree'],
                'permission_callback' => [$this, 'checkPermission'],
            ],
        ]);

        register_rest_route($this->namespace, '/' . $this->rest_base . '/status', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [$this, 'getOrderStatus'],
                'permission_callback' => [$this, 'checkPermission'],
            ],
        ]);
    }

    public function checkPermission(): bool|WP_Error
    {
        if (!is_user_logged_in()) {
            return new WP_Error('rest_unauthorized', esc_html__('You must be logged in to start checkout.', 'wp-academy-core'), ['status' => 401]);
        }
        return true;
    }

    public function createCheckout(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $userId = get_current_user_id();
        $productType = sanitize_key((string) $request->get_param('product_type'));
        $productId = absint($request->get_param('product_id'));
        $provider = sanitize_key((string) $request->get_param('provider'));

        if (!in_array($productType, ['course', 'lesson'], true) || $productId <= 0) {
            return new WP_Error('invalid_product', esc_html__('Valid product_type and product_id are required.', 'wp-academy-core'), ['status' => 400]);
        }

        $expectedPostType = $productType === 'course' ? CoursePostType::SLUG : LessonPostType::SLUG;
        $post = get_post($productId);
        if (!$post || $post->post_type !== $expectedPostType || $post->post_status !== 'publish') {
            return new WP_Error('product_not_found', esc_html__('Product not found.', 'wp-academy-core'), ['status' => 404]);
        }

        $pricingMode = (string) get_post_meta($productId, '_wp_academy_pricing_mode', true);
        if ($pricingMode !== 'paid') {
            return new WP_Error('not_for_sale', esc_html__('This item is not configured for paid checkout.', 'wp-academy-core'), ['status' => 400]);
        }

        $priceMajor = (float) get_post_meta($productId, '_wp_academy_price', true);
        $amountMinorUnits = (int) round($priceMajor * 100);
        $config = $this->configurationService->getConfiguration();
        $currency = strtoupper((string) $config->get('default_currency', 'USD'));

        if ($amountMinorUnits <= 0 || !$this->pricingValidator->isValid('paid', $amountMinorUnits, $currency)) {
            return new WP_Error('invalid_price', esc_html__('This item does not have a valid checkout price.', 'wp-academy-core'), ['status' => 400]);
        }

        $gateway = match ($provider) {
            'stripe'    => $this->stripeGateway,
            'airwallex' => $this->airwallexGateway,
            default     => null,
        };

        if ($gateway === null) {
            return new WP_Error('invalid_provider', esc_html__('Provider must be stripe or airwallex.', 'wp-academy-core'), ['status' => 400]);
        }

        $thankYouPageId = (int) get_option('wp_academy_thank_you_page_id', 0);
        $defaultReturn = ($thankYouPageId > 0 ? get_permalink($thankYouPageId) : '') ?: home_url('/academy-thank-you/');
        $defaultReturn = add_query_arg([
            'product_type' => $productType,
            'product_id'   => $productId,
            'provider'     => $provider,
        ], $defaultReturn);

        $requestedReturn = (string) $request->get_param('return_url');
        $returnUrl = $requestedReturn !== '' && function_exists('wp_validate_redirect')
            ? wp_validate_redirect($requestedReturn, $defaultReturn)
            : $defaultReturn;

        try {
            $url = $gateway->createCheckoutSession(
                $userId,
                $productId,
                $productType,
                $amountMinorUnits,
                $currency,
                $returnUrl
            );

            return new WP_REST_Response([
                'provider'     => $provider,
                'checkout_url' => $url,
            ], 200);
        } catch (\Throwable $e) {
            error_log('WPAcademy CheckoutRestController error: ' . $e->getMessage());
            return new WP_Error('checkout_failed', esc_html__('Unable to create checkout session. Check gateway credentials in Settings.', 'wp-academy-core'), ['status' => 500]);
        }
    }

    /**
     * Enroll the authenticated user in a free published course.
     */
    public function enrollFree(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        if ($this->enrollmentService === null) {
            return new WP_Error('unavailable', esc_html__('Enrollment service is unavailable.', 'wp-academy-core'), ['status' => 500]);
        }

        $userId = get_current_user_id();
        $courseId = absint($request->get_param('course_id'));
        $post = $courseId > 0 ? get_post($courseId) : null;
        if (!$post || $post->post_type !== CoursePostType::SLUG || $post->post_status !== 'publish') {
            return new WP_Error('course_not_found', esc_html__('Course not found.', 'wp-academy-core'), ['status' => 404]);
        }

        $pricingMode = (string) get_post_meta($courseId, '_wp_academy_pricing_mode', true);
        if ($pricingMode !== 'free') {
            return new WP_Error('course_not_free', esc_html__('This course requires payment.', 'wp-academy-core'), ['status' => 400]);
        }

        $existing = $this->enrollmentService->getEnrollmentsForStudent($userId);
        foreach ($existing as $enrollment) {
            if ($enrollment->getCourseId() === $courseId) {
                return new WP_REST_Response([
                    'status'        => 'enrolled',
                    'already'       => true,
                    'course_id'     => $courseId,
                    'redirect_url'  => add_query_arg(['enrolled' => '1', 'course_id' => $courseId], $this->getThankYouUrl()),
                ], 200);
            }
        }

        try {
            $this->enrollmentService->enroll($userId, $courseId, 'active');
            return new WP_REST_Response([
                'status'       => 'enrolled',
                'already'      => false,
                'course_id'    => $courseId,
                'redirect_url' => add_query_arg(['enrolled' => '1', 'course_id' => $courseId], $this->getThankYouUrl()),
            ], 200);
        } catch (\Throwable $e) {
            return new WP_Error('enroll_failed', esc_html__('Could not complete enrollment.', 'wp-academy-core'), ['status' => 500]);
        }
    }

    /**
     * Check verified DB purchase & entitlement status for the current user (never grants access from query params).
     */
    public function getOrderStatus(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $userId = get_current_user_id();
        $productType = sanitize_key((string) $request->get_param('product_type'));
        $productId = absint($request->get_param('product_id'));
        $reference = trim(sanitize_text_field((string) $request->get_param('reference')));

        if ($reference !== '' && $this->purchaseRepository !== null) {
            foreach (['stripe', 'airwallex', 'woocommerce'] as $provider) {
                $matches = $this->purchaseRepository->findByProviderReference($provider, $reference);
                foreach ($matches as $purchase) {
                    if ($purchase->getUserId() !== $userId) {
                        continue;
                    }
                    $ent = $this->entitlementService ? $this->entitlementService->findByPurchase((int) $purchase->getId()) : null;
                    return new WP_REST_Response([
                        'status'          => $purchase->getStatus(),
                        'access_active'   => $ent ? $ent->isActive() : false,
                        'purchase_id'     => $purchase->getId(),
                        'product_type'    => $purchase->getProductType(),
                        'product_id'      => $purchase->getProductId(),
                        'product_title'   => get_the_title($purchase->getProductId()),
                        'amount'          => number_format($purchase->getAmountMinorUnits() / 100, 2),
                        'currency'        => $purchase->getCurrency(),
                        'provider'        => $purchase->getProvider(),
                        'reference'       => $purchase->getProviderReference(),
                        'created_at'      => $purchase->getCreatedAt()->format('Y-m-d H:i'),
                    ], 200);
                }
            }
        }

        if (in_array($productType, ['course', 'lesson'], true) && $productId > 0 && $this->entitlementService !== null) {
            $active = $this->entitlementService->findActiveForResource($userId, $productType, $productId);
            if (!empty($active)) {
                $ent = $active[0];
                $purchaseData = null;
                if ($this->purchaseRepository !== null && $ent->getPurchaseId() !== null) {
                    $p = $this->purchaseRepository->findById($ent->getPurchaseId());
                    if ($p && $p->getUserId() === $userId) {
                        $purchaseData = [
                            'purchase_id' => $p->getId(),
                            'amount'      => number_format($p->getAmountMinorUnits() / 100, 2),
                            'currency'    => $p->getCurrency(),
                            'provider'    => $p->getProvider(),
                            'reference'   => $p->getProviderReference(),
                            'created_at'  => $p->getCreatedAt()->format('Y-m-d H:i'),
                        ];
                    }
                }
                return new WP_REST_Response(array_merge([
                    'status'        => 'completed',
                    'access_active' => true,
                    'product_type'  => $productType,
                    'product_id'    => $productId,
                    'product_title' => get_the_title($productId),
                ], $purchaseData ?? []), 200);
            }
        }

        return new WP_REST_Response([
            'status'        => 'pending',
            'access_active' => false,
        ], 200);
    }

    private function getThankYouUrl(): string
    {
        $pageId = (int) get_option('wp_academy_thank_you_page_id', 0);
        return ($pageId > 0 ? get_permalink($pageId) : '') ?: home_url('/academy-thank-you/');
    }
}
