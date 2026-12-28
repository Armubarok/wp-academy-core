<?php
declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Service;

use WP_UnitTestCase;
use WPAcademy\Application\Access\AccessManager;
use WPAcademy\Application\Content\ContentStructureResolver;
use WPAcademy\Infrastructure\Entitlement\WpdbEntitlementRepository;
use WPAcademy\Infrastructure\Enrollment\WpdbEnrollmentRepository;
use WPAcademy\Infrastructure\Completion\WpdbCompletionRepository;
use WPAcademy\Infrastructure\Section\WpdbSectionRepository;
use WPAcademy\Domain\Section\Section;
use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;
use WPAcademy\Domain\Entitlement\Entitlement;
use DateTimeImmutable;

class AccessManagerIntegrationTest extends WP_UnitTestCase
{
    private AccessManager $service;
    private WpdbSectionRepository $sectionRepo;
    private WpdbEntitlementRepository $entitlementRepo;
    private WpdbEnrollmentRepository $enrollmentRepo;
    private WpdbCompletionRepository $completionRepo;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;
        
        $this->sectionRepo = new WpdbSectionRepository($wpdb);
        $structureResolver = new ContentStructureResolver($this->sectionRepo);
        $this->entitlementRepo = new WpdbEntitlementRepository($wpdb);
        $this->enrollmentRepo = new WpdbEnrollmentRepository($wpdb);
        $this->completionRepo = new WpdbCompletionRepository($wpdb);
        
        $this->service = new AccessManager(
            $structureResolver,
            $this->entitlementRepo,
            $this->enrollmentRepo,
            $this->completionRepo
        );
        
        // Ensure options are off by default to isolate tests
        update_option('wp_academy_enable_prerequisites', false);
        update_option('wp_academy_enable_drip_content', false);
    }

    private function createValidLesson(int $courseId, string $pricingMode = 'paid'): int
    {
        $createdSection = $this->sectionRepo->create(new Section($courseId, 'Test Section', '', 1));
        $sectionId = (int)$createdSection->getId();

        $lessonId = $this->factory->post->create(['post_type' => LessonPostType::SLUG]);
        update_post_meta($lessonId, '_wp_academy_section_id', $sectionId);
        update_post_meta($lessonId, '_wp_academy_pricing_mode', $pricingMode);
        
        return $lessonId;
    }

    public function test_guest_cannot_access_paid_course_or_lesson(): void
    {
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);
        update_post_meta($courseId, '_wp_academy_pricing_mode', 'paid');
        $lessonId = $this->createValidLesson($courseId, 'paid');

        // Guest ID is 0
        $this->assertFalse($this->service->canAccessCourse(0, $courseId));
        $this->assertFalse($this->service->canAccessLesson(0, $lessonId));
    }

    public function test_guest_can_access_free_course_and_lesson(): void
    {
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);
        update_post_meta($courseId, '_wp_academy_pricing_mode', 'free');
        $lessonId = $this->createValidLesson($courseId, 'free');

        $this->assertTrue($this->service->canAccessCourse(0, $courseId));
        $this->assertTrue($this->service->canAccessLesson(0, $lessonId));
    }

    public function test_authorized_user_with_course_entitlement_can_access_lesson(): void
    {
        $userId = $this->factory->user->create();
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);
        update_post_meta($courseId, '_wp_academy_pricing_mode', 'paid');
        $lessonId = $this->createValidLesson($courseId, 'paid');

        $this->assertFalse($this->service->canAccessCourse($userId, $courseId), 'Should not access before entitlement.');
        $this->assertFalse($this->service->canAccessLesson($userId, $lessonId), 'Should not access before entitlement.');

        // Grant entitlement
        $now = new DateTimeImmutable();
        $entitlement = new Entitlement(
            $userId,
            'course',
            $courseId,
            'test_source',
            1,
            'active',
            $now
        );
        $this->entitlementRepo->create($entitlement);

        $this->assertTrue($this->service->canAccessCourse($userId, $courseId), 'Should access course after entitlement.');
        $this->assertTrue($this->service->canAccessLesson($userId, $lessonId), 'Should access lesson after course entitlement.');
    }

    public function test_cross_user_isolation(): void
    {
        $userA = $this->factory->user->create();
        $userB = $this->factory->user->create();
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);
        update_post_meta($courseId, '_wp_academy_pricing_mode', 'paid');
        $lessonId = $this->createValidLesson($courseId, 'paid');

        // Grant entitlement to User A only
        $now = new DateTimeImmutable();
        $entitlement = new Entitlement(
            $userA,
            'course',
            $courseId,
            'test_source',
            1,
            'active',
            $now
        );
        $this->entitlementRepo->create($entitlement);

        $this->assertTrue($this->service->canAccessLesson($userA, $lessonId));
        $this->assertFalse($this->service->canAccessLesson($userB, $lessonId), 'User B should not have access.');
    }

    public function test_orphan_lesson_fails_access(): void
    {
        $userId = $this->factory->user->create();
        // Lesson with no section ID
        $lessonId = $this->factory->post->create(['post_type' => LessonPostType::SLUG]);
        update_post_meta($lessonId, '_wp_academy_pricing_mode', 'free');

        $this->assertFalse($this->service->canAccessLesson($userId, $lessonId), 'Orphan lesson should fail closed.');
    }

    public function test_prerequisite_rules_respected(): void
    {
        update_option('wp_academy_enable_prerequisites', true);

        $userId = $this->factory->user->create();
        $course1Id = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);
        $course2Id = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);
        
        // Setup course 2 to require course 1
        update_post_meta($course2Id, '_wp_academy_pricing_mode', 'free');
        update_post_meta($course2Id, '_wp_academy_prerequisite_enabled', '1');
        update_post_meta($course2Id, '_wp_academy_prerequisite_course_id', $course1Id);

        $this->assertFalse($this->service->canAccessCourse($userId, $course2Id), 'Should fail because prerequisite course 1 not completed.');

        // User completes course 1
        $completion = \WPAcademy\Domain\Completion\Completion::createNew($userId, $course1Id);
        $this->completionRepo->create($completion);

        $this->assertTrue($this->service->canAccessCourse($userId, $course2Id), 'Should succeed after prerequisite is completed.');
    }
}
