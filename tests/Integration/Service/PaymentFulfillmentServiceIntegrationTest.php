<?php
declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Service;

use WP_UnitTestCase;
use WPAcademy\Application\Purchase\PaymentFulfillmentService;
use WPAcademy\Application\Purchase\PurchaseService;
use WPAcademy\Application\Entitlement\EntitlementService;
use WPAcademy\Infrastructure\Purchase\WpdbPurchaseRepository;
use WPAcademy\Infrastructure\Entitlement\WpdbEntitlementRepository;
use WPAcademy\Content\CoursePostType;

class PaymentFulfillmentServiceIntegrationTest extends WP_UnitTestCase
{
    private PaymentFulfillmentService $service;
    private WpdbEntitlementRepository $entitlementRepo;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;

        $purchaseRepo = new WpdbPurchaseRepository($wpdb);
        $this->entitlementRepo = new WpdbEntitlementRepository($wpdb);

        $purchaseService = new PurchaseService($purchaseRepo);
        $entitlementService = new EntitlementService($this->entitlementRepo);

        $this->service = new PaymentFulfillmentService($purchaseService, $entitlementService);
    }

    public function test_first_fulfillment_creates_purchase_and_entitlement(): void
    {
        $userId = $this->factory->user->create();
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);

        $purchase = $this->service->fulfillOrder(
            $userId,
            'course',
            $courseId,
            1999,
            'USD',
            'stripe',
            'pi_test_123'
        );

        $this->assertGreaterThan(0, $purchase->getId());
        $this->assertEquals($userId, $purchase->getUserId());

        // Verify entitlement exists
        $entitlements = $this->entitlementRepo->findByUserId($userId);
        $this->assertCount(1, $entitlements);
        $entitlement = $entitlements[0];
        $this->assertEquals($purchase->getId(), $entitlement->getPurchaseId());
        $this->assertEquals('course', $entitlement->getResourceType());
        $this->assertEquals($courseId, $entitlement->getResourceId());
    }

    public function test_duplicate_fulfillment_is_idempotent(): void
    {
        $userId = $this->factory->user->create();
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);

        $purchase1 = $this->service->fulfillOrder(
            $userId,
            'course',
            $courseId,
            1999,
            'USD',
            'stripe',
            'pi_test_abc'
        );

        $purchase2 = $this->service->fulfillOrder(
            $userId,
            'course',
            $courseId,
            1999,
            'USD',
            'stripe',
            'pi_test_abc'
        );

        $this->assertEquals($purchase1->getId(), $purchase2->getId(), 'Idempotent calls should return the same purchase.');

        $entitlements = $this->entitlementRepo->findByUserId($userId);
        $this->assertCount(1, $entitlements, 'Should only have 1 entitlement despite duplicate fulfillment.');
    }
}
