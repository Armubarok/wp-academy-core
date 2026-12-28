<?php
/**
 * Entitlement Service Test.
 *
 * @package WPAcademy\Tests\Unit\Entitlement
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Entitlement;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Entitlement\EntitlementService;
use WPAcademy\Domain\Entitlement\Entitlement;
use WPAcademy\Domain\Entitlement\EntitlementRepositoryInterface;
use WPAcademy\Domain\Purchase\Purchase;
use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;

class EntitlementServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $GLOBALS['mock_get_post'] = function($id) {
            global $mockPosts;
            return $mockPosts[$id] ?? null;
        };

        global $mockPosts;
        $mockPosts = [
            100 => (object) ['ID' => 100, 'post_type' => CoursePostType::SLUG],
            200 => (object) ['ID' => 200, 'post_type' => LessonPostType::SLUG],
        ];
    }

    public function testGrantFromPurchaseIdempotent()
    {
        $repo = $this->createMock(EntitlementRepositoryInterface::class);
        $purchase = new Purchase(1, 'course', 100, 5000, 'USD', 'completed', 'stripe', 'ch_1', null, null, 123);
        $existingEntitlement = new Entitlement(1, 'course', 100, 'course_purchase', 123, 'active');
        
        $repo->method('findByPurchase')->with(123)->willReturn($existingEntitlement);
        $repo->expects($this->never())->method('create');

        $service = new EntitlementService($repo);
        $entitlement = $service->grantFromPurchase($purchase);
        
        $this->assertSame($existingEntitlement, $entitlement);
    }

    public function testGrantFromPurchaseCreatesNew()
    {
        $repo = $this->createMock(EntitlementRepositoryInterface::class);
        $purchase = new Purchase(1, 'course', 100, 5000, 'USD', 'completed', 'stripe', 'ch_1', null, null, 123);
        
        $repo->method('findByPurchase')->with(123)->willReturn(null);
        $repo->expects($this->once())->method('create')->willReturnArgument(0);

        $service = new EntitlementService($repo);
        $entitlement = $service->grantFromPurchase($purchase);
        
        $this->assertEquals(1, $entitlement->getUserId());
        $this->assertEquals('course', $entitlement->getResourceType());
        $this->assertEquals(100, $entitlement->getResourceId());
        $this->assertEquals('course_purchase', $entitlement->getSource());
        $this->assertEquals(123, $entitlement->getPurchaseId());
        $this->assertEquals('active', $entitlement->getStatus());
    }

    public function testGrantAdminValid()
    {
        $repo = $this->createMock(EntitlementRepositoryInterface::class);
        $repo->expects($this->once())->method('create')->willReturnArgument(0);
        
        $service = new EntitlementService($repo);
        $entitlement = $service->grantAdmin(1, 'lesson', 200);
        
        $this->assertEquals(1, $entitlement->getUserId());
        $this->assertEquals('lesson', $entitlement->getResourceType());
        $this->assertEquals(200, $entitlement->getResourceId());
        $this->assertEquals('admin_grant', $entitlement->getSource());
        $this->assertNull($entitlement->getPurchaseId());
        $this->assertEquals('active', $entitlement->getStatus());
    }

    public function testGrantAdminInvalidResource()
    {
        $repo = $this->createMock(EntitlementRepositoryInterface::class);
        $service = new EntitlementService($repo);
        
        $this->expectException(\InvalidArgumentException::class);
        $service->grantAdmin(1, 'lesson', 100); // 100 is a course
    }

    public function testRevokeAndSuspend()
    {
        $repo = $this->createMock(EntitlementRepositoryInterface::class);
        $repo->expects($this->exactly(2))->method('update');
        
        $service = new EntitlementService($repo);
        
        $entitlement = new Entitlement(1, 'course', 100, 'admin_grant', null, 'active');
        $this->assertTrue($entitlement->isActive());
        
        $service->suspend($entitlement);
        $this->assertEquals('suspended', $entitlement->getStatus());
        $this->assertFalse($entitlement->isActive());
        
        $service->revoke($entitlement);
        $this->assertEquals('revoked', $entitlement->getStatus());
        $this->assertNotNull($entitlement->getRevokedAt());
        $this->assertFalse($entitlement->isActive());
    }
}
