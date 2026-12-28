<?php
declare(strict_types=1);

namespace WPAcademy\Tests\Integration\WooCommerce;

use WP_UnitTestCase;
use WPAcademy\Integrations\WooCommerce\WooCommerceAdapter;
use WC_Product_Simple;
use WC_Order;
use WPAcademy\Content\CoursePostType;
use WPAcademy\Infrastructure\Purchase\WpdbPurchaseRepository;
use WPAcademy\Infrastructure\Entitlement\WpdbEntitlementRepository;
use WPAcademy\Application\Purchase\PurchaseService;
use WPAcademy\Application\Entitlement\EntitlementService;

class WooCommerceAdapterIntegrationTest extends WP_UnitTestCase
{
    private WooCommerceAdapter $adapter;
    private WpdbPurchaseRepository $purchaseRepository;
    private WpdbEntitlementRepository $entitlementRepository;

    public function setUp(): void
    {
        parent::setUp();
        
        // Ensure WooCommerce tables are installed if they are missing
        if (!get_option('woocommerce_db_version')) {
            \WC_Install::install();
        }

        global $wpdb;
        $this->purchaseRepository = new WpdbPurchaseRepository($wpdb);
        $this->entitlementRepository = new WpdbEntitlementRepository($wpdb);
        $purchaseService = new PurchaseService($this->purchaseRepository);
        $entitlementService = new EntitlementService($this->entitlementRepository);
        
        $this->adapter = new WooCommerceAdapter($purchaseService, $entitlementService, $this->purchaseRepository);
        $this->adapter->init();
    }

    private function createCourse(): int
    {
        return $this->factory->post->create([
            'post_type' => CoursePostType::SLUG,
            'post_title' => 'Test Course'
        ]);
    }

    private function createMappedProduct(int $courseId): int
    {
        $product = new WC_Product_Simple();
        $product->set_name('Test Integration Product mapped to ' . $courseId);
        $product->set_regular_price('99.99');
        $productId = $product->save();
        update_post_meta($productId, '_wp_academy_course_id', $courseId);
        return $productId;
    }

    public function test_woocommerce_unavailable_safely_inactive(): void
    {
        // Out of scope for integration tests as WC is hard-required in the test bootstrap.
        // Cannot safely unload it without breaking other tests.
        $this->markTestSkipped('Cannot unload WooCommerce in integration environment.');
    }

    public function test_missing_order_safely_rejected(): void
    {
        // 999999 does not exist
        $this->adapter->handleOrderCompleted(999999);
        $this->expectNotToPerformAssertions();
    }

    public function test_completed_eligible_order_grants_entitlement(): void
    {
        $userId = $this->factory->user->create(['role' => 'customer']);
        $courseId = $this->createCourse();
        $productId = $this->createMappedProduct($courseId);

        $order = wc_create_order(['customer_id' => $userId]);
        $order->add_product(wc_get_product($productId), 1);
        $order->calculate_totals();
        $orderId = $order->save();

        // Trigger WooCommerce hook
        do_action('woocommerce_order_status_completed', $orderId);

        // Verify Database state
        global $wpdb;
        $purchases = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}academy_purchases WHERE user_id = %d AND product_id = %d AND provider_reference = %s",
            $userId, $courseId, (string)$orderId
        ));
        $this->assertCount(1, $purchases, 'One purchase should be created.');
        $purchase = $purchases[0];
        $this->assertEquals('completed', $purchase->status);

        $entitlements = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}academy_entitlements WHERE purchase_id = %d AND status = 'active'",
            $purchase->id
        ));
        $this->assertCount(1, $entitlements, 'One active entitlement should be created.');
    }

    public function test_completed_event_fired_twice_no_duplicate_purchase(): void
    {
        $userId = $this->factory->user->create(['role' => 'customer']);
        $courseId = $this->createCourse();
        $productId = $this->createMappedProduct($courseId);

        $order = wc_create_order(['customer_id' => $userId]);
        $order->add_product(wc_get_product($productId), 1);
        $order->calculate_totals();
        $orderId = $order->save();

        // Trigger twice
        do_action('woocommerce_order_status_completed', $orderId);
        do_action('woocommerce_order_status_completed', $orderId);

        global $wpdb;
        $purchases = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}academy_purchases WHERE provider_reference = %s",
            (string)$orderId
        ));
        
        // This fails if the idempotency check is broken!
        $this->assertCount(1, $purchases, 'Duplicate processing should not create duplicate purchases.');
    }

    public function test_order_multiple_lms_courses_all_processed(): void
    {
        $userId = $this->factory->user->create(['role' => 'customer']);
        $courseId1 = $this->createCourse();
        $productId1 = $this->createMappedProduct($courseId1);
        $courseId2 = $this->createCourse();
        $productId2 = $this->createMappedProduct($courseId2);

        $order = wc_create_order(['customer_id' => $userId]);
        $order->add_product(wc_get_product($productId1), 1);
        $order->add_product(wc_get_product($productId2), 1);
        $order->calculate_totals();
        $orderId = $order->save();

        do_action('woocommerce_order_status_completed', $orderId);

        global $wpdb;
        $purchases = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}academy_purchases WHERE provider_reference = %s",
            (string)$orderId
        ));
        
        $this->assertCount(2, $purchases, 'Both mapped products should result in purchases.');
    }

    public function test_order_unmapped_products_ignored(): void
    {
        $userId = $this->factory->user->create(['role' => 'customer']);
        $product = new WC_Product_Simple();
        $product->set_name('Unmapped Product');
        $product->set_regular_price('9.99');
        $productId = $product->save();

        $order = wc_create_order(['customer_id' => $userId]);
        $order->add_product(wc_get_product($productId), 1);
        $order->calculate_totals();
        $orderId = $order->save();

        do_action('woocommerce_order_status_completed', $orderId);

        global $wpdb;
        $purchases = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}academy_purchases WHERE provider_reference = %s",
            (string)$orderId
        ));
        
        $this->assertCount(0, $purchases, 'Unmapped product should not create a purchase.');
    }

    public function test_guest_order_rejected(): void
    {
        $courseId = $this->createCourse();
        $productId = $this->createMappedProduct($courseId);

        $order = wc_create_order(['customer_id' => 0]);
        $order->add_product(wc_get_product($productId), 1);
        $order->calculate_totals();
        $orderId = $order->save();

        do_action('woocommerce_order_status_completed', $orderId);

        global $wpdb;
        $purchases = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}academy_purchases WHERE provider_reference = %s",
            (string)$orderId
        ));
        
        $this->assertCount(0, $purchases, 'Guest order should be safely rejected without purchase.');
    }

    public function test_refund_suspends_revokes_entitlement(): void
    {
        $userId = $this->factory->user->create(['role' => 'customer']);
        $courseId = $this->createCourse();
        $productId = $this->createMappedProduct($courseId);

        $order = wc_create_order(['customer_id' => $userId]);
        $order->add_product(wc_get_product($productId), 1);
        $order->calculate_totals();
        $orderId = $order->save();

        // Complete the order
        do_action('woocommerce_order_status_completed', $orderId);

        // Verify entitlement exists
        global $wpdb;
        $purchase = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}academy_purchases WHERE provider_reference = %s", (string)$orderId));
        $entitlement = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}academy_entitlements WHERE purchase_id = %d", $purchase->id));
        $this->assertEquals('active', $entitlement->status);

        // Refund the order
        do_action('woocommerce_order_status_refunded', $orderId);

        $entitlementAfter = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}academy_entitlements WHERE purchase_id = %d", $purchase->id));
        $this->assertEquals('revoked', $entitlementAfter->status, 'Entitlement should be revoked after refund.');
    }

    public function test_cancelled_order_revokes_entitlement(): void
    {
        $userId = $this->factory->user->create(['role' => 'customer']);
        $courseId = $this->createCourse();
        $productId = $this->createMappedProduct($courseId);

        $order = wc_create_order(['customer_id' => $userId]);
        $order->add_product(wc_get_product($productId), 1);
        $order->calculate_totals();
        $orderId = $order->save();

        do_action('woocommerce_order_status_completed', $orderId);
        do_action('woocommerce_order_status_cancelled', $orderId);

        global $wpdb;
        $purchase = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}academy_purchases WHERE provider_reference = %s", (string)$orderId));
        $entitlementAfter = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}academy_entitlements WHERE purchase_id = %d", $purchase->id));
        $this->assertEquals('revoked', $entitlementAfter->status, 'Entitlement should be revoked after cancellation.');
    }

    public function test_unauthorized_mapping_rejected(): void
    {
        $product = new WC_Product_Simple();
        $product->set_name('Test Product');
        $productId = $product->save();

        // Simulate request without correct capability
        $userId = $this->factory->user->create(['role' => 'subscriber']);
        wp_set_current_user($userId);

        $_POST['wpa_wc_product_map_nonce'] = wp_create_nonce('wpa_save_wc_product_map');
        $_POST['_wp_academy_course_id'] = 999;

        $this->adapter->saveProductMetabox($productId);

        $mappedId = get_post_meta($productId, '_wp_academy_course_id', true);
        $this->assertEmpty($mappedId, 'Mapping should be rejected for unauthorized user.');
    }

    public function test_invalid_nonce_rejected(): void
    {
        $product = new WC_Product_Simple();
        $product->set_name('Test Product');
        $productId = $product->save();

        $userId = $this->factory->user->create(['role' => 'administrator']);
        wp_set_current_user($userId);

        $_POST['wpa_wc_product_map_nonce'] = 'invalid_nonce';
        $_POST['_wp_academy_course_id'] = 999;

        $this->adapter->saveProductMetabox($productId);

        $mappedId = get_post_meta($productId, '_wp_academy_course_id', true);
        $this->assertEmpty($mappedId, 'Mapping should be rejected for invalid nonce.');
    }
}
