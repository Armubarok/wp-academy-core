<?php
/**
 * Access Manager Lesson Test.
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
use WPAcademy\Content\LessonPostType;
use WPAcademy\Content\CoursePostType;

class AccessManagerLessonTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        $GLOBALS['mock_get_post'] = function($id) {
            global $mockPosts;
            return $mockPosts[$id] ?? null;
        };

        unset($GLOBALS['mock_get_post_meta']);
        
        global $mockPosts;
        $mockPosts = [
            10  => (object) ['ID' => 10, 'post_type' => CoursePostType::SLUG],
            200 => (object) ['ID' => 200, 'post_type' => LessonPostType::SLUG],
            201 => (object) ['ID' => 201, 'post_type' => LessonPostType::SLUG],
        ];
        
        $GLOBALS['mock_wp_post_meta'] = [
            10  => ['_wp_academy_pricing_mode' => ['free']],
            200 => ['_wp_academy_pricing_mode' => ['free']],
            201 => ['_wp_academy_pricing_mode' => ['paid']],
        ];
    }

    private function createMocks()
    {
        $resolver = $this->createMock(ContentStructureResolver::class);
        $repo = $this->createMock(EntitlementRepositoryInterface::class);
        return [$resolver, $repo];
    }

    public function testFreeLesson()
    {
        list($resolver, $repo) = $this->createMocks();
        
        // It resolves to a valid course
        $resolver->method('resolveCourseForLesson')->willReturn(10);
        
        $manager = new AccessManager($resolver, $repo);
        
        $this->assertTrue($manager->canAccessLesson(1, 200)); // Registered
        $this->assertTrue($manager->canAccessLesson(0, 200)); // Guest
    }

    public function testPaidLessonWithCourseEntitlement()
    {
        list($resolver, $repo) = $this->createMocks();
        
        $resolver->method('resolveCourseForLesson')->with(201)->willReturn(10);
        
        $courseEntitlement = new Entitlement(1, 'course', 10, 'course_purchase', null, 'active');
        
        // Return course entitlement for course, empty for lesson
        $repo->method('findActiveForResource')->willReturnCallback(function($uid, $type, $id) use ($courseEntitlement) {
            if ($type === 'course' && $id === 10) return [$courseEntitlement];
            return [];
        });
        
        $manager = new AccessManager($resolver, $repo);
        $this->assertTrue($manager->canAccessLesson(1, 201));
    }

    public function testPaidLessonWithLessonEntitlement()
    {
        list($resolver, $repo) = $this->createMocks();
        
        $resolver->method('resolveCourseForLesson')->with(201)->willReturn(10);
        
        $lessonEntitlement = new Entitlement(1, 'lesson', 201, 'lesson_purchase', null, 'active');
        
        // Return lesson entitlement for lesson, empty for course
        $repo->method('findActiveForResource')->willReturnCallback(function($uid, $type, $id) use ($lessonEntitlement) {
            if ($type === 'lesson' && $id === 201) return [$lessonEntitlement];
            return [];
        });
        
        $manager = new AccessManager($resolver, $repo);
        $this->assertTrue($manager->canAccessLesson(1, 201));
    }

    public function testPaidLessonWithBothEntitlements()
    {
        list($resolver, $repo) = $this->createMocks();
        
        $resolver->method('resolveCourseForLesson')->with(201)->willReturn(10);
        
        $courseEntitlement = new Entitlement(1, 'course', 10, 'course_purchase', null, 'active');
        $lessonEntitlement = new Entitlement(1, 'lesson', 201, 'lesson_purchase', null, 'active');
        
        $repo->method('findActiveForResource')->willReturnCallback(function($uid, $type, $id) use ($courseEntitlement, $lessonEntitlement) {
            if ($type === 'course' && $id === 10) return [$courseEntitlement];
            if ($type === 'lesson' && $id === 201) return [$lessonEntitlement];
            return [];
        });
        
        $manager = new AccessManager($resolver, $repo);
        $this->assertTrue($manager->canAccessLesson(1, 201));
    }

    public function testPaidLessonNoEntitlements()
    {
        list($resolver, $repo) = $this->createMocks();
        $resolver->method('resolveCourseForLesson')->willReturn(10);
        $repo->method('findActiveForResource')->willReturn([]);
        
        $manager = new AccessManager($resolver, $repo);
        $this->assertFalse($manager->canAccessLesson(1, 201));
    }

    public function testPaidLessonGuest()
    {
        list($resolver, $repo) = $this->createMocks();
        $resolver->method('resolveCourseForLesson')->willReturn(10);
        
        $manager = new AccessManager($resolver, $repo);
        $this->assertFalse($manager->canAccessLesson(0, 201));
    }

    public function testPaidLessonWithExpiredCourseButValidLessonEntitlement()
    {
        list($resolver, $repo) = $this->createMocks();
        
        $resolver->method('resolveCourseForLesson')->willReturn(10);
        
        $past = (new \DateTimeImmutable())->modify('-1 day');
        $courseEntitlement = new Entitlement(1, 'course', 10, 'course_purchase', null, 'active', null, $past);
        $lessonEntitlement = new Entitlement(1, 'lesson', 201, 'lesson_purchase', null, 'active');
        
        $repo->method('findActiveForResource')->willReturnCallback(function($uid, $type, $id) use ($courseEntitlement, $lessonEntitlement) {
            if ($type === 'course' && $id === 10) return [$courseEntitlement];
            if ($type === 'lesson' && $id === 201) return [$lessonEntitlement];
            return [];
        });
        
        $manager = new AccessManager($resolver, $repo);
        $this->assertTrue($manager->canAccessLesson(1, 201));
    }

    public function testPaidLessonWithRevokedLessonEntitlement()
    {
        list($resolver, $repo) = $this->createMocks();
        
        $resolver->method('resolveCourseForLesson')->willReturn(10);
        
        $lessonEntitlement = new Entitlement(1, 'lesson', 201, 'lesson_purchase', null, 'active');
        $lessonEntitlement->revoke();
        
        $repo->method('findActiveForResource')->willReturnCallback(function($uid, $type, $id) use ($lessonEntitlement) {
            if ($type === 'lesson' && $id === 201) return [$lessonEntitlement];
            return [];
        });
        
        $manager = new AccessManager($resolver, $repo);
        $this->assertFalse($manager->canAccessLesson(1, 201));
    }

    public function testInvalidLessonStructure()
    {
        list($resolver, $repo) = $this->createMocks();
        
        // Simulating missing section or missing course
        $resolver->method('resolveCourseForLesson')->willThrowException(new \RuntimeException("Invalid structure"));
        
        $manager = new AccessManager($resolver, $repo);
        
        $this->assertFalse($manager->canAccessLesson(1, 201));
    }
}
