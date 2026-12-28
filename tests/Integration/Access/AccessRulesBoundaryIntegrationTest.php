<?php
declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Access;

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
use WPAcademy\Domain\Enrollment\Enrollment;
use WPAcademy\Domain\Completion\Completion;
use DateTimeImmutable;
use DateTimeZone;

class AccessRulesBoundaryIntegrationTest extends WP_UnitTestCase
{
    private AccessManager $service;
    private WpdbSectionRepository $sectionRepo;
    private WpdbEntitlementRepository $entitlementRepo;
    private WpdbEnrollmentRepository $enrollmentRepo;
    private WpdbCompletionRepository $completionRepo;
    
    private int $userIdA;
    private int $userIdB;
    private int $guestId = 0;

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
        
        update_option('wp_academy_enable_prerequisites', true);
        update_option('wp_academy_enable_drip_content', true);
        update_option('timezone_string', 'America/New_York');

        $this->userIdA = $this->factory->user->create();
        $this->userIdB = $this->factory->user->create();
    }

    private function createCourse(string $pricingMode = 'paid'): int
    {
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);
        update_post_meta($courseId, '_wp_academy_pricing_mode', $pricingMode);
        return $courseId;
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
    
    private function grantEntitlement(int $userId, int $courseId): void
    {
        $this->entitlementRepo->create(new Entitlement(
            $userId,
            'course',
            $courseId,
            'manual',
            null,
            'active'
        ));
    }

    private function enroll(int $userId, int $courseId, \DateTimeImmutable $enrolledAt): void
    {
        $this->enrollmentRepo->create(new Enrollment(
            $userId,
            $courseId,
            'active',
            $enrolledAt,
            $enrolledAt,
            $enrolledAt
        ));
    }

    // ==========================================
    // A - PREREQUISITES
    // ==========================================

    public function test_prerequisite_satisfied_grants_access(): void
    {
        $prereqId = $this->createCourse('free');
        $courseId = $this->createCourse('paid');
        $this->grantEntitlement($this->userIdA, $courseId);

        update_post_meta($courseId, '_wp_academy_prerequisite_enabled', '1');
        update_post_meta($courseId, '_wp_academy_prerequisite_course_id', $prereqId);

        $this->completionRepo->create(Completion::createNew($this->userIdA, $prereqId));

        $this->assertTrue($this->service->canAccessCourse($this->userIdA, $courseId));
    }

    public function test_prerequisite_unsatisfied_denies_access(): void
    {
        $prereqId = $this->createCourse('free');
        $courseId = $this->createCourse('paid');
        $this->grantEntitlement($this->userIdA, $courseId);

        update_post_meta($courseId, '_wp_academy_prerequisite_enabled', '1');
        update_post_meta($courseId, '_wp_academy_prerequisite_course_id', $prereqId);

        $this->assertFalse($this->service->canAccessCourse($this->userIdA, $courseId));
    }

    public function test_prerequisite_globally_disabled_grants_access(): void
    {
        update_option('wp_academy_enable_prerequisites', false);

        $prereqId = $this->createCourse('free');
        $courseId = $this->createCourse('paid');
        $this->grantEntitlement($this->userIdA, $courseId);

        update_post_meta($courseId, '_wp_academy_prerequisite_enabled', '1');
        update_post_meta($courseId, '_wp_academy_prerequisite_course_id', $prereqId);

        $this->assertTrue($this->service->canAccessCourse($this->userIdA, $courseId));
    }

    public function test_prerequisite_locally_disabled_grants_access(): void
    {
        $prereqId = $this->createCourse('free');
        $courseId = $this->createCourse('paid');
        $this->grantEntitlement($this->userIdA, $courseId);

        update_post_meta($courseId, '_wp_academy_prerequisite_enabled', '0');
        update_post_meta($courseId, '_wp_academy_prerequisite_course_id', $prereqId);

        $this->assertTrue($this->service->canAccessCourse($this->userIdA, $courseId));
    }

    public function test_prerequisite_missing_configuration_handled_gracefully(): void
    {
        $courseId = $this->createCourse('paid');
        $this->grantEntitlement($this->userIdA, $courseId);

        update_post_meta($courseId, '_wp_academy_prerequisite_enabled', '1');

        $this->assertTrue($this->service->canAccessCourse($this->userIdA, $courseId));
    }

    public function test_prerequisite_cross_user_isolation(): void
    {
        $prereqId = $this->createCourse('free');
        $courseId = $this->createCourse('paid');
        $this->grantEntitlement($this->userIdA, $courseId);
        $this->grantEntitlement($this->userIdB, $courseId);

        update_post_meta($courseId, '_wp_academy_prerequisite_enabled', '1');
        update_post_meta($courseId, '_wp_academy_prerequisite_course_id', $prereqId);

        $this->completionRepo->create(Completion::createNew($this->userIdA, $prereqId));

        $this->assertTrue($this->service->canAccessCourse($this->userIdA, $courseId));
        $this->assertFalse($this->service->canAccessCourse($this->userIdB, $courseId));
    }

    // ==========================================
    // B - DRIP CONTENT
    // ==========================================

    public function test_drip_globally_disabled_grants_access(): void
    {
        update_option('wp_academy_enable_drip_content', false);
        
        $courseId = $this->createCourse('paid');
        $lessonId = $this->createValidLesson($courseId, 'paid');
        $this->grantEntitlement($this->userIdA, $courseId);

        update_post_meta($lessonId, '_wp_academy_drip_enabled', '1');
        update_post_meta($lessonId, '_wp_academy_drip_delay_days', 7);

        $this->assertTrue($this->service->canAccessLesson($this->userIdA, $lessonId));
    }

    public function test_drip_locally_disabled_grants_access(): void
    {
        $courseId = $this->createCourse('paid');
        $lessonId = $this->createValidLesson($courseId, 'paid');
        $this->grantEntitlement($this->userIdA, $courseId);

        update_post_meta($lessonId, '_wp_academy_drip_enabled', '0');
        update_post_meta($lessonId, '_wp_academy_drip_delay_days', 7);

        $this->assertTrue($this->service->canAccessLesson($this->userIdA, $lessonId));
    }

    public function test_drip_missing_enrollment_denies_access(): void
    {
        $courseId = $this->createCourse('paid');
        $lessonId = $this->createValidLesson($courseId, 'paid');
        $this->grantEntitlement($this->userIdA, $courseId);

        update_post_meta($lessonId, '_wp_academy_drip_enabled', '1');
        update_post_meta($lessonId, '_wp_academy_drip_delay_days', 7);

        $this->assertFalse($this->service->canAccessLesson($this->userIdA, $lessonId));
    }

    // ==========================================
    // C - TEMPORAL & TIMEZONE (DRIP & ISO)
    // ==========================================

    public function test_drip_delay_not_elapsed_denies_access(): void
    {
        $courseId = $this->createCourse('paid');
        $lessonId = $this->createValidLesson($courseId, 'paid');
        $this->grantEntitlement($this->userIdA, $courseId);

        update_post_meta($lessonId, '_wp_academy_drip_enabled', '1');
        update_post_meta($lessonId, '_wp_academy_drip_delay_days', 7);

        $tz = wp_timezone();
        $now = new DateTimeImmutable('now', $tz);
        $enrolledAt = $now->modify('-6 days');
        
        $this->enroll($this->userIdA, $courseId, $enrolledAt);

        $this->assertFalse($this->service->canAccessLesson($this->userIdA, $lessonId));
    }

    public function test_drip_exact_unlock_boundary_grants_access(): void
    {
        $courseId = $this->createCourse('paid');
        $lessonId = $this->createValidLesson($courseId, 'paid');
        $this->grantEntitlement($this->userIdA, $courseId);

        update_post_meta($lessonId, '_wp_academy_drip_enabled', '1');
        update_post_meta($lessonId, '_wp_academy_drip_delay_days', 7);

        $tz = wp_timezone();
        $now = new DateTimeImmutable('now', $tz);
        $enrolledAt = $now->modify('-7 days');
        
        $this->enroll($this->userIdA, $courseId, $enrolledAt);

        $this->assertTrue($this->service->canAccessLesson($this->userIdA, $lessonId));
    }

    public function test_drip_unlock_time_passed_grants_access(): void
    {
        $courseId = $this->createCourse('paid');
        $lessonId = $this->createValidLesson($courseId, 'paid');
        $this->grantEntitlement($this->userIdA, $courseId);

        update_post_meta($lessonId, '_wp_academy_drip_enabled', '1');
        update_post_meta($lessonId, '_wp_academy_drip_delay_days', 7);

        $tz = wp_timezone();
        $now = new DateTimeImmutable('now', $tz);
        $enrolledAt = $now->modify('-8 days');
        
        $this->enroll($this->userIdA, $courseId, $enrolledAt);

        $this->assertTrue($this->service->canAccessLesson($this->userIdA, $lessonId));
    }

    public function test_drip_cross_user_isolation(): void
    {
        $courseId = $this->createCourse('paid');
        $lessonId = $this->createValidLesson($courseId, 'paid');
        $this->grantEntitlement($this->userIdA, $courseId);
        $this->grantEntitlement($this->userIdB, $courseId);

        update_post_meta($lessonId, '_wp_academy_drip_enabled', '1');
        update_post_meta($lessonId, '_wp_academy_drip_delay_days', 7);

        $tz = wp_timezone();
        $now = new DateTimeImmutable('now', $tz);
        
        $enrolledAtA = $now->modify('-8 days');
        $this->enroll($this->userIdA, $courseId, $enrolledAtA);
        
        $enrolledAtB = $now->modify('-1 day');
        $this->enroll($this->userIdB, $courseId, $enrolledAtB);

        $this->assertTrue($this->service->canAccessLesson($this->userIdA, $lessonId));
        $this->assertFalse($this->service->canAccessLesson($this->userIdB, $lessonId));
    }

    // ==========================================
    // D - GUEST ACCESS
    // ==========================================

    public function test_guest_with_prerequisite_course_denied(): void
    {
        $prereqId = $this->createCourse('free');
        $courseId = $this->createCourse('free');

        update_post_meta($courseId, '_wp_academy_prerequisite_enabled', '1');
        update_post_meta($courseId, '_wp_academy_prerequisite_course_id', $prereqId);

        $this->assertFalse($this->service->canAccessCourse($this->guestId, $courseId));
    }

    public function test_guest_with_drip_lesson_denied(): void
    {
        $courseId = $this->createCourse('free');
        $lessonId = $this->createValidLesson($courseId, 'free');

        update_post_meta($lessonId, '_wp_academy_drip_enabled', '1');
        update_post_meta($lessonId, '_wp_academy_drip_delay_days', 7);

        $this->assertFalse($this->service->canAccessLesson($this->guestId, $lessonId));
    }

    // ==========================================
    // E - COMBINED RULES
    // ==========================================

    public function test_combined_prerequisite_satisfied_and_drip_unlocked_grants_access(): void
    {
        $prereqId = $this->createCourse('free');
        $courseId = $this->createCourse('paid');
        $lessonId = $this->createValidLesson($courseId, 'paid');
        $this->grantEntitlement($this->userIdA, $courseId);

        update_post_meta($courseId, '_wp_academy_prerequisite_enabled', '1');
        update_post_meta($courseId, '_wp_academy_prerequisite_course_id', $prereqId);
        $this->completionRepo->create(Completion::createNew($this->userIdA, $prereqId));

        update_post_meta($lessonId, '_wp_academy_drip_enabled', '1');
        update_post_meta($lessonId, '_wp_academy_drip_delay_days', 7);

        $tz = wp_timezone();
        $now = new DateTimeImmutable('now', $tz);
        $enrolledAt = $now->modify('-8 days');
        
        $this->enroll($this->userIdA, $courseId, $enrolledAt);

        $this->assertTrue($this->service->canAccessLesson($this->userIdA, $lessonId));
    }

    public function test_combined_prerequisite_satisfied_but_drip_locked_denies_access(): void
    {
        $prereqId = $this->createCourse('free');
        $courseId = $this->createCourse('paid');
        $lessonId = $this->createValidLesson($courseId, 'paid');
        $this->grantEntitlement($this->userIdA, $courseId);

        update_post_meta($courseId, '_wp_academy_prerequisite_enabled', '1');
        update_post_meta($courseId, '_wp_academy_prerequisite_course_id', $prereqId);
        $this->completionRepo->create(Completion::createNew($this->userIdA, $prereqId));

        update_post_meta($lessonId, '_wp_academy_drip_enabled', '1');
        update_post_meta($lessonId, '_wp_academy_drip_delay_days', 7);

        $tz = wp_timezone();
        $now = new DateTimeImmutable('now', $tz);
        $enrolledAt = $now->modify('-1 day');
        
        $this->enroll($this->userIdA, $courseId, $enrolledAt);

        $this->assertFalse($this->service->canAccessLesson($this->userIdA, $lessonId));
    }

    public function test_combined_prerequisite_unsatisfied_and_drip_unlocked_denies_access(): void
    {
        $prereqId = $this->createCourse('free');
        $courseId = $this->createCourse('paid');
        $lessonId = $this->createValidLesson($courseId, 'paid');
        $this->grantEntitlement($this->userIdA, $courseId);

        update_post_meta($courseId, '_wp_academy_prerequisite_enabled', '1');
        update_post_meta($courseId, '_wp_academy_prerequisite_course_id', $prereqId);

        update_post_meta($lessonId, '_wp_academy_drip_enabled', '1');
        update_post_meta($lessonId, '_wp_academy_drip_delay_days', 7);

        $tz = wp_timezone();
        $now = new DateTimeImmutable('now', $tz);
        $enrolledAt = $now->modify('-8 days');
        
        $this->enroll($this->userIdA, $courseId, $enrolledAt);

        $this->assertFalse($this->service->canAccessLesson($this->userIdA, $lessonId));
    }
}
