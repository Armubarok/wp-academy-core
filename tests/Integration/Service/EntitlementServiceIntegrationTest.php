<?php
declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Service;

use WP_UnitTestCase;
use WPAcademy\Application\Entitlement\EntitlementService;
use WPAcademy\Infrastructure\Entitlement\WpdbEntitlementRepository;
use WPAcademy\Domain\Purchase\Purchase;
use WPAcademy\Content\CoursePostType;
use RuntimeException;
use InvalidArgumentException;

class EntitlementServiceIntegrationTest extends WP_UnitTestCase
{
    private EntitlementService $service;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;
        $repository = new WpdbEntitlementRepository($wpdb);
        $this->service = new EntitlementService($repository);
    }

    public function test_grant_from_purchase_and_read(): void
    {
        $userId = $this->factory->user->create();
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);

        // Simulate a domain purchase object
        $purchase = new Purchase(
            $userId,
            'course',
            $courseId,
            9999,
            'USD',
            'completed',
            'stripe',
            'pi_123',
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            555 // The Purchase ID
        );

        // CREATE
        $entitlement = $this->service->grantFromPurchase($purchase);

        $this->assertGreaterThan(0, $entitlement->getId());
        $this->assertEquals($userId, $entitlement->getUserId());
        $this->assertEquals('course', $entitlement->getResourceType());
        $this->assertEquals($courseId, $entitlement->getResourceId());
        $this->assertEquals(555, $entitlement->getPurchaseId());
        $this->assertEquals('active', $entitlement->getStatus());

        // Verify physical database row
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}academy_entitlements WHERE id = %d",
            $entitlement->getId()
        ));
        $this->assertNotNull($row);
        $this->assertEquals($userId, $row->user_id);
        $this->assertEquals(555, $row->purchase_id);
        $this->assertEquals('active', $row->status);

        // READ by purchase ID
        $readEntitlement = $this->service->findByPurchase(555);
        $this->assertNotNull($readEntitlement);
        $this->assertEquals($entitlement->getId(), $readEntitlement->getId());
    }

    public function test_revoke_entitlement(): void
    {
        $userId = $this->factory->user->create();
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);
        $purchase = new Purchase($userId, 'course', $courseId, 9999, 'USD', 'completed', 'stripe', 'pi_123', new \DateTimeImmutable(), new \DateTimeImmutable(), 555);
        
        $entitlement = $this->service->grantFromPurchase($purchase);
        
        // REVOKE
        $this->service->revoke($entitlement);

        // Verify
        $revoked = $this->service->findByPurchase(555);
        $this->assertEquals('revoked', $revoked->getStatus());
        
        // Verify physical database row
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT status FROM {$wpdb->prefix}academy_entitlements WHERE id = %d",
            $entitlement->getId()
        ));
        $this->assertEquals('revoked', $row->status);
    }

    public function test_find_by_user_id_isolation(): void
    {
        $userA = $this->factory->user->create();
        $userB = $this->factory->user->create();
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);

        $purchaseA = new Purchase($userA, 'course', $courseId, 9999, 'USD', 'completed', 'stripe', 'pi_123', new \DateTimeImmutable(), new \DateTimeImmutable(), 555);
        $this->service->grantFromPurchase($purchaseA);
        
        $entitlementsA = $this->service->findByUserId($userA);
        $entitlementsB = $this->service->findByUserId($userB);

        $this->assertCount(1, $entitlementsA);
        $this->assertCount(0, $entitlementsB, 'User B should not see User A\'s entitlements.');
    }
}
