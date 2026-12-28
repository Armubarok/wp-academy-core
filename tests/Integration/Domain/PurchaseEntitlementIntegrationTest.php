<?php
/**
 * Purchase & Entitlement Integration Test.
 *
 * @package WPAcademy\Tests\Integration\Domain
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Domain;

use WP_UnitTestCase;
use WPAcademy\Application\Purchase\PurchaseService;
use WPAcademy\Application\Entitlement\EntitlementService;
use WPAcademy\Infrastructure\Purchase\WpdbPurchaseRepository;
use WPAcademy\Infrastructure\Entitlement\WpdbEntitlementRepository;
use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;

class PurchaseEntitlementIntegrationTest extends WP_UnitTestCase
{
    private $courseId;
    private $lessonId;

    protected function setUp(): void
    {
        parent::setUp();
        
        global $wpdb;

        // Ensure tables exist
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        
        $sqlPurchases = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}academy_purchases (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            product_type VARCHAR(50) NOT NULL,
            product_id BIGINT UNSIGNED NOT NULL,
            amount_minor_units INT NOT NULL,
            currency VARCHAR(3) NOT NULL,
            status VARCHAR(20) NOT NULL,
            provider VARCHAR(50) NOT NULL,
            provider_reference VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id)
        );";
        $wpdb->query($sqlPurchases);

        $sqlEntitlements = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}academy_entitlements (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            resource_type VARCHAR(50) NOT NULL,
            resource_id BIGINT UNSIGNED NOT NULL,
            source VARCHAR(50) NOT NULL,
            purchase_id BIGINT UNSIGNED NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            granted_at DATETIME NOT NULL,
            expires_at DATETIME NULL,
            revoked_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id)
        );";
        $wpdb->query($sqlEntitlements);

        $this->courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);
        $this->lessonId = $this->factory->post->create(['post_type' => LessonPostType::SLUG]);
    }

    public function testCompleteFlow()
    {
        global $wpdb;

        $purchaseRepo = new WpdbPurchaseRepository($wpdb);
        $entitlementRepo = new WpdbEntitlementRepository($wpdb);
        
        $purchaseService = new PurchaseService($purchaseRepo);
        $entitlementService = new EntitlementService($entitlementRepo);
        
        // 1. Course CPT -> Purchase
        $purchase = $purchaseService->createPurchase(1, 'course', $this->courseId, 5000, 'USD', 'completed', 'stripe', 'ch_1');
        $this->assertGreaterThan(0, $purchase->getId());
        
        // 2. Purchase -> Course Entitlement
        $entitlement = $entitlementService->grantFromPurchase($purchase);
        $this->assertGreaterThan(0, $entitlement->getId());
        $this->assertEquals('course_purchase', $entitlement->getSource());
        $this->assertEquals($purchase->getId(), $entitlement->getPurchaseId());
        
        // 3. Admin Grant -> Lesson Entitlement
        $adminEntitlement = $entitlementService->grantAdmin(2, 'lesson', $this->lessonId);
        $this->assertEquals('admin_grant', $adminEntitlement->getSource());
        $this->assertNull($adminEntitlement->getPurchaseId());
    }
}
