<?php
/**
 * Access Manager Course Test.
 *
 * @package WPAcademy\Tests\Unit\Access
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Access;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Access\AccessManager;
use WPAcademy\Application\Content\ContentStructureResolver;
use WPAcademy\Domain\Entitlement\EntitlementRepositoryInterface;
use WPAcademy\Domain\Entitlement\Entitlement;
use WPAcademy\Content\CoursePostType;

class AccessManagerCourseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        $GLOBALS['mock_get_post'] = function($id) {
            global $mockPosts;
            return $mockPosts[$id] ?? null;
        };

        unset($GLOBALS['mock_get_post_meta']); // Not used anymore
        
        global $mockPosts;
        $mockPosts = [
            100 => (object) ['ID' => 100, 'post_type' => CoursePostType::SLUG],
            101 => (object) ['ID' => 101, 'post_type' => CoursePostType::SLUG],
            999 => (object) ['ID' => 999, 'post_type' => 'post'], // invalid
        ];
        
        $GLOBALS['mock_wp_post_meta'] = [
            100 => ['_wp_academy_pricing_mode' => ['free']],
            101 => ['_wp_academy_pricing_mode' => ['paid']],
        ];
    }

    private function createMocks()
    {
        $resolver = $this->createMock(ContentStructureResolver::class);
        $repo = $this->createMock(EntitlementRepositoryInterface::class);
        return [$resolver, $repo];
    }

    public function testFreeCourse()
    {
        list($resolver, $repo) = $this->createMocks();
        $manager = new AccessManager($resolver, $repo);
        
        $this->assertTrue($manager->canAccessCourse(1, 100)); // Registered User
        $this->assertTrue($manager->canAccessCourse(0, 100)); // Guest User
    }

    public function testPaidCourseWithValidEntitlement()
    {
        list($resolver, $repo) = $this->createMocks();
        
        $entitlement = new Entitlement(1, 'course', 101, 'course_purchase', null, 'active');
        $repo->method('findActiveForResource')->willReturn([$entitlement]);
        
        $manager = new AccessManager($resolver, $repo);
        
        $this->assertTrue($manager->canAccessCourse(1, 101));
    }

    public function testPaidCourseWithoutEntitlement()
    {
        list($resolver, $repo) = $this->createMocks();
        
        $repo->method('findActiveForResource')->willReturn([]); // No entitlements
        
        $manager = new AccessManager($resolver, $repo);
        
        $this->assertFalse($manager->canAccessCourse(1, 101));
    }

    public function testPaidCourseGuest()
    {
        list($resolver, $repo) = $this->createMocks();
        $manager = new AccessManager($resolver, $repo);
        
        // Entitlement check is never reached because userId 0 is blocked before
        $this->assertFalse($manager->canAccessCourse(0, 101));
    }

    public function testPaidCourseRevokedEntitlement()
    {
        list($resolver, $repo) = $this->createMocks();
        
        $entitlement = new Entitlement(1, 'course', 101, 'course_purchase', null, 'active');
        $entitlement->revoke(); // changes status to revoked
        $repo->method('findActiveForResource')->willReturn([$entitlement]);
        
        $manager = new AccessManager($resolver, $repo);
        $this->assertFalse($manager->canAccessCourse(1, 101));
    }

    public function testPaidCourseSuspendedEntitlement()
    {
        list($resolver, $repo) = $this->createMocks();
        
        $entitlement = new Entitlement(1, 'course', 101, 'course_purchase', null, 'active');
        $entitlement->suspend(); // changes status to suspended
        $repo->method('findActiveForResource')->willReturn([$entitlement]);
        
        $manager = new AccessManager($resolver, $repo);
        $this->assertFalse($manager->canAccessCourse(1, 101));
    }

    public function testPaidCourseExpiredEntitlement()
    {
        list($resolver, $repo) = $this->createMocks();
        
        $past = (new \DateTimeImmutable())->modify('-1 day');
        $entitlement = new Entitlement(1, 'course', 101, 'course_purchase', null, 'active', null, $past);
        $repo->method('findActiveForResource')->willReturn([$entitlement]);
        
        $manager = new AccessManager($resolver, $repo);
        $this->assertFalse($manager->canAccessCourse(1, 101));
    }
    
    public function testPaidCourseFutureExpirationEntitlement()
    {
        list($resolver, $repo) = $this->createMocks();
        
        $future = (new \DateTimeImmutable())->modify('+1 day');
        $entitlement = new Entitlement(1, 'course', 101, 'course_purchase', null, 'active', null, $future);
        $repo->method('findActiveForResource')->willReturn([$entitlement]);
        
        $manager = new AccessManager($resolver, $repo);
        $this->assertTrue($manager->canAccessCourse(1, 101));
    }

    public function testInvalidCourse()
    {
        list($resolver, $repo) = $this->createMocks();
        $manager = new AccessManager($resolver, $repo);
        
        $this->assertFalse($manager->canAccessCourse(1, 999)); // Wrong CPT
        $this->assertFalse($manager->canAccessCourse(1, 888)); // Non-existent
    }
}
