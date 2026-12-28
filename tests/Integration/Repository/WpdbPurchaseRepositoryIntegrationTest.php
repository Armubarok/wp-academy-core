<?php
/**
 * WpdbPurchaseRepository Integration Test.
 *
 * @package WPAcademy\Tests\Integration\Repository
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Repository;

use WP_UnitTestCase;
use WPAcademy\Infrastructure\Purchase\WpdbPurchaseRepository;
use WPAcademy\Domain\Purchase\Purchase;

class WpdbPurchaseRepositoryIntegrationTest extends WP_UnitTestCase
{
    private WpdbPurchaseRepository $repository;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;
        $this->repository = new WpdbPurchaseRepository($wpdb);
    }

    public function testCreatePersistsToDatabase()
    {
        $purchase = new Purchase(
            1, // user id
            'course', // product type
            10, // product id
            9900, // amount minor units
            'USD', // currency
            'completed', // status
            'stripe', // provider
            'ch_12345', // provider reference
            new \DateTimeImmutable(),
            new \DateTimeImmutable()
        );

        $savedPurchase = $this->repository->create($purchase);
        
        $this->assertGreaterThan(0, $savedPurchase->getId());

        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}academy_purchases WHERE id = %d", $savedPurchase->getId()));
        
        $this->assertNotNull($row);
        $this->assertEquals(1, $row->user_id);
        $this->assertSame('course', $row->product_type);
        $this->assertEquals(10, $row->product_id);
        $this->assertEquals(9900, $row->amount_minor_units);
        $this->assertSame('USD', $row->currency);
        $this->assertSame('completed', $row->status);
        $this->assertSame('stripe', $row->provider);
        $this->assertSame('ch_12345', $row->provider_reference);
    }

    public function testFindByIdReturnsPurchase()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_purchases";
        
        $wpdb->insert($table, [
            'user_id' => 2,
            'product_type' => 'course',
            'product_id' => 15,
            'amount_minor_units' => 5000,
            'currency' => 'EUR',
            'status' => 'pending',
            'provider' => 'paypal',
            'provider_reference' => 'PAY-123',
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $purchase = $this->repository->findById($id);
        
        $this->assertNotNull($purchase);
        $this->assertSame($id, $purchase->getId());
        $this->assertSame(2, $purchase->getUserId());
        $this->assertSame('course', $purchase->getProductType());
    }

    public function testFindByUserReturnsPurchases()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_purchases";
        
        $wpdb->insert($table, ['user_id' => 3, 'product_type' => 'course', 'product_id' => 1, 'amount_minor_units' => 100, 'currency' => 'USD', 'status' => 'completed', 'provider' => 'stripe', 'provider_reference' => 'REF1', 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $id1 = $wpdb->insert_id;
        
        $wpdb->insert($table, ['user_id' => 3, 'product_type' => 'course', 'product_id' => 2, 'amount_minor_units' => 200, 'currency' => 'USD', 'status' => 'completed', 'provider' => 'stripe', 'provider_reference' => 'REF2', 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $id2 = $wpdb->insert_id;
        
        $wpdb->insert($table, ['user_id' => 4, 'product_type' => 'course', 'product_id' => 3, 'amount_minor_units' => 300, 'currency' => 'USD', 'status' => 'completed', 'provider' => 'stripe', 'provider_reference' => 'REF3', 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        
        $purchases = $this->repository->findByUser(3);
        
        $this->assertCount(2, $purchases);
        $ids = array_map(fn($p) => $p->getId(), $purchases);
        $this->assertContains($id1, $ids);
        $this->assertContains($id2, $ids);
    }
    
    public function testFindByProviderReferenceReturnsPurchases()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_purchases";
        
        $wpdb->insert($table, ['user_id' => 1, 'product_type' => 'course', 'product_id' => 1, 'amount_minor_units' => 100, 'currency' => 'USD', 'status' => 'completed', 'provider' => 'stripe', 'provider_reference' => 'ch_test123', 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $id = $wpdb->insert_id;
        
        $purchases = $this->repository->findByProviderReference('stripe', 'ch_test123');
        
        $this->assertCount(1, $purchases);
        $this->assertSame($id, $purchases[0]->getId());
    }
    
    public function testFindByProductReturnsPurchases()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_purchases";
        
        $wpdb->insert($table, ['user_id' => 1, 'product_type' => 'course', 'product_id' => 42, 'amount_minor_units' => 100, 'currency' => 'USD', 'status' => 'completed', 'provider' => 'stripe', 'provider_reference' => 'ref', 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $id1 = $wpdb->insert_id;
        
        $wpdb->insert($table, ['user_id' => 2, 'product_type' => 'course', 'product_id' => 42, 'amount_minor_units' => 100, 'currency' => 'USD', 'status' => 'completed', 'provider' => 'paypal', 'provider_reference' => 'ref', 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $id2 = $wpdb->insert_id;
        
        $wpdb->insert($table, ['user_id' => 3, 'product_type' => 'course', 'product_id' => 43, 'amount_minor_units' => 100, 'currency' => 'USD', 'status' => 'completed', 'provider' => 'stripe', 'provider_reference' => 'ref', 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        
        $purchases = $this->repository->findByProduct('course', 42);
        
        $this->assertCount(2, $purchases);
        $ids = array_map(fn($p) => $p->getId(), $purchases);
        $this->assertContains($id1, $ids);
        $this->assertContains($id2, $ids);
    }
}
