<?php
declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Service;

use WP_UnitTestCase;
use WPAcademy\Application\Purchase\PurchaseService;
use WPAcademy\Infrastructure\Purchase\WpdbPurchaseRepository;
use WPAcademy\Content\CoursePostType;
use RuntimeException;
use InvalidArgumentException;

class PurchaseServiceIntegrationTest extends WP_UnitTestCase
{
    private PurchaseService $service;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;
        $repository = new WpdbPurchaseRepository($wpdb);
        $this->service = new PurchaseService($repository);
    }

    public function test_create_and_read_purchase(): void
    {
        $userId = $this->factory->user->create();
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);
        
        // CREATE
        $purchase = $this->service->createPurchase($userId, 'course', $courseId, 9999, 'USD', 'completed', 'stripe', 'pi_12345');
        
        $this->assertGreaterThan(0, $purchase->getId());
        $this->assertEquals($userId, $purchase->getUserId());
        $this->assertEquals('course', $purchase->getProductType());
        $this->assertEquals($courseId, $purchase->getProductId());
        $this->assertEquals(9999, $purchase->getAmountMinorUnits());
        $this->assertEquals('completed', $purchase->getStatus());

        // Verify physical database row
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}academy_purchases WHERE id = %d",
            $purchase->getId()
        ));
        $this->assertNotNull($row);
        $this->assertEquals($userId, $row->user_id);
        $this->assertEquals('course', $row->product_type);
        $this->assertEquals($courseId, $row->product_id);
        $this->assertEquals('stripe', $row->provider);
    }

    public function test_create_purchase_invalid_user_throws(): void
    {
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);
        
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid User ID.');
        $this->service->createPurchase(-1, 'course', $courseId, 9999, 'USD', 'completed', 'stripe', 'pi_12345');
    }

    public function test_get_purchases_for_user_isolation(): void
    {
        $userA = $this->factory->user->create();
        $userB = $this->factory->user->create();
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);

        $this->service->createPurchase($userA, 'course', $courseId, 9999, 'USD', 'completed', 'stripe', 'pi_12345');
        
        $purchasesA = $this->service->findByUserId($userA);
        $purchasesB = $this->service->findByUserId($userB);

        $this->assertCount(1, $purchasesA);
        $this->assertCount(0, $purchasesB, 'User B should not see User A\'s purchases.');
    }
}
