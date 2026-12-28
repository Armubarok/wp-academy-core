<?php
/**
 * WpdbEntitlementRepository Integration Test.
 *
 * @package WPAcademy\Tests\Integration\Repository
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Repository;

use WP_UnitTestCase;
use WPAcademy\Infrastructure\Entitlement\WpdbEntitlementRepository;
use WPAcademy\Domain\Entitlement\Entitlement;

class WpdbEntitlementRepositoryIntegrationTest extends WP_UnitTestCase
{
    private WpdbEntitlementRepository $repository;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;
        $this->repository = new WpdbEntitlementRepository($wpdb);
    }

    public function testCreatePersistsToDatabase()
    {
        $entitlement = new Entitlement(
            1, // user id
            'course', // resource type
            10, // resource id
            'purchase', // source
            20, // purchase id
            'active', // status
            new \DateTimeImmutable(), // granted at
            null, // expires at
            null, // revoked at
            new \DateTimeImmutable(), // created at
            new \DateTimeImmutable() // updated at
        );

        $savedEntitlement = $this->repository->create($entitlement);
        
        $this->assertGreaterThan(0, $savedEntitlement->getId());

        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}academy_entitlements WHERE id = %d", $savedEntitlement->getId()));
        
        $this->assertNotNull($row);
        $this->assertEquals(1, $row->user_id);
        $this->assertSame('course', $row->resource_type);
        $this->assertEquals(10, $row->resource_id);
        $this->assertSame('purchase', $row->source);
        $this->assertEquals(20, $row->purchase_id);
        $this->assertSame('active', $row->status);
    }

    public function testFindByIdReturnsEntitlement()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_entitlements";
        
        $wpdb->insert($table, [
            'user_id' => 2,
            'resource_type' => 'course',
            'resource_id' => 15,
            'source' => 'manual',
            'purchase_id' => null,
            'status' => 'active',
            'granted_at' => current_time('mysql'),
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $entitlement = $this->repository->findById($id);
        
        $this->assertNotNull($entitlement);
        $this->assertSame($id, $entitlement->getId());
        $this->assertSame(2, $entitlement->getUserId());
        $this->assertSame('course', $entitlement->getResourceType());
        $this->assertSame('manual', $entitlement->getSource());
        $this->assertNull($entitlement->getPurchaseId());
    }

    public function testUpdateModifiesDatabase()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_entitlements";
        
        $wpdb->insert($table, [
            'user_id' => 1,
            'resource_type' => 'course',
            'resource_id' => 1,
            'source' => 'manual',
            'purchase_id' => null,
            'status' => 'active',
            'granted_at' => current_time('mysql'),
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $entitlement = new Entitlement(
            1,
            'course',
            1,
            'manual',
            null,
            'revoked',
            new \DateTimeImmutable(),
            null,
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            $id
        );
        
        $this->repository->update($entitlement);
        
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
        
        $this->assertSame('revoked', $row->status);
        $this->assertNotNull($row->revoked_at);
    }
    
    public function testFindActiveForResourceReturnsActiveEntitlements()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_entitlements";
        
        $wpdb->insert($table, ['user_id' => 1, 'resource_type' => 'course', 'resource_id' => 42, 'source' => 'manual', 'purchase_id' => null, 'status' => 'active', 'granted_at' => current_time('mysql'), 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $id1 = $wpdb->insert_id;
        
        $wpdb->insert($table, ['user_id' => 1, 'resource_type' => 'course', 'resource_id' => 42, 'source' => 'manual', 'purchase_id' => null, 'status' => 'revoked', 'granted_at' => current_time('mysql'), 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $id2 = $wpdb->insert_id;
        
        $entitlements = $this->repository->findActiveForResource(1, 'course', 42);
        
        $this->assertCount(1, $entitlements);
        $this->assertSame($id1, $entitlements[0]->getId());
    }
    
    public function testFindByPurchaseReturnsEntitlement()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_entitlements";
        
        $wpdb->insert($table, [
            'user_id' => 1,
            'resource_type' => 'course',
            'resource_id' => 1,
            'source' => 'purchase',
            'purchase_id' => 999,
            'status' => 'active',
            'granted_at' => current_time('mysql'),
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $entitlement = $this->repository->findByPurchase(999);
        
        $this->assertNotNull($entitlement);
        $this->assertSame($id, $entitlement->getId());
    }
}
