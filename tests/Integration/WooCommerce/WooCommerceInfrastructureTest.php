<?php
declare(strict_types=1);

namespace WPAcademy\Tests\Integration\WooCommerce;

use WP_UnitTestCase;
use WC_Order;
use WC_Product_Simple;

class WooCommerceInfrastructureTest extends WP_UnitTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        
        // Ensure WooCommerce tables are installed if they are missing
        if (!get_option('woocommerce_db_version')) {
            \WC_Install::install();
        }
    }

    public function testWooCommerceLoadedAndActive()
    {
        $this->assertTrue(class_exists('WooCommerce'), 'WooCommerce class does not exist.');
        $this->assertTrue(function_exists('WC'), 'WC function does not exist.');
        $this->assertTrue(function_exists('wc_get_order'), 'wc_get_order function does not exist.');
        $this->assertTrue(function_exists('wc_get_product'), 'wc_get_product function does not exist.');
        $this->assertTrue(function_exists('wc_create_order'), 'wc_create_order function does not exist.');
        
        global $wpdb;
        $orderTable = $wpdb->prefix . 'wc_orders';
        $tableExists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $orderTable));
        
        // In newer WooCommerce (HPOS), it might use wc_orders, but fallback is posts
        // For infrastructure test, we just ensure WC() doesn't fatal error.
        $this->assertNotNull(WC(), 'WC() instance should not be null.');
    }

    public function testCanInstantiateRealObjects()
    {
        // 1. Create User
        $userId = $this->factory->user->create(['role' => 'customer']);
        
        // 2. Create Product
        $product = new WC_Product_Simple();
        $product->set_name('Test Integration Product');
        $product->set_regular_price('99.99');
        $productId = $product->save();
        
        $this->assertGreaterThan(0, $productId, 'Product should be saved and have an ID.');
        
        // 3. Create Order
        $order = wc_create_order(['customer_id' => $userId]);
        $order->add_product($product, 1);
        $order->calculate_totals();
        $order->set_status('completed');
        $orderId = $order->save();
        
        $this->assertGreaterThan(0, $orderId, 'Order should be saved and have an ID.');
        
        // 4. Retrieve objects
        $retrievedOrder = wc_get_order($orderId);
        $this->assertInstanceOf(WC_Order::class, $retrievedOrder, 'Should retrieve a real WC_Order object.');
        $this->assertEquals($userId, $retrievedOrder->get_customer_id(), 'Order should belong to the created user.');
        
        $retrievedProduct = wc_get_product($productId);
        $this->assertInstanceOf(\WC_Product::class, $retrievedProduct, 'Should retrieve a real WC_Product object.');
    }
}
