<?php
declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Service;

use WP_UnitTestCase;
use WPAcademy\Application\Completion\CourseCompletionService;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Application\Access\AccessManager;
use WPAcademy\Application\Content\ContentStructureResolver;
use WPAcademy\Infrastructure\Completion\WpdbCompletionRepository;
use WPAcademy\Infrastructure\Progress\WpdbProgressRepository;
use WPAcademy\Infrastructure\Entitlement\WpdbEntitlementRepository;
use WPAcademy\Infrastructure\Enrollment\WpdbEnrollmentRepository;
use WPAcademy\Infrastructure\Section\WpdbSectionRepository;
use WPAcademy\Domain\Section\Section;
use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;

class CourseCompletionServiceIntegrationTest extends WP_UnitTestCase
{
    private CourseCompletionService $service;
    private WpdbSectionRepository $sectionRepo;
    private WpdbProgressRepository $progressRepo;
    private ProgressService $progressService;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;

        $this->sectionRepo = new WpdbSectionRepository($wpdb);
        $structureResolver = new ContentStructureResolver($this->sectionRepo);
        
        $completionRepo = new WpdbCompletionRepository($wpdb);
        $entitlementRepo = new WpdbEntitlementRepository($wpdb);
        $enrollmentRepo = new WpdbEnrollmentRepository($wpdb);
        
        $accessManager = new AccessManager(
            $structureResolver,
            $entitlementRepo,
            $enrollmentRepo,
            $completionRepo
        );

        $this->progressRepo = new WpdbProgressRepository($wpdb);
        $this->progressService = new ProgressService($this->progressRepo, $accessManager);

        $this->service = new CourseCompletionService(
            $structureResolver,
            $this->progressService,
            $completionRepo,
            null
        );
        
        update_option('wp_academy_enable_prerequisites', false);
        update_option('wp_academy_enable_drip_content', false);
    }

    private function createCourseWithTwoLessons(): array
    {
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);
        update_post_meta($courseId, '_wp_academy_pricing_mode', 'free');

        $createdSection = $this->sectionRepo->create(new Section($courseId, 'Test Section', '', 1));
        $sectionId = (int)$createdSection->getId();

        $lesson1Id = $this->factory->post->create(['post_type' => LessonPostType::SLUG]);
        update_post_meta($lesson1Id, '_wp_academy_section_id', $sectionId);
        update_post_meta($lesson1Id, '_wp_academy_pricing_mode', 'free');
        update_post_meta($lesson1Id, '_wp_academy_sort_order', 1);

        $lesson2Id = $this->factory->post->create(['post_type' => LessonPostType::SLUG]);
        update_post_meta($lesson2Id, '_wp_academy_section_id', $sectionId);
        update_post_meta($lesson2Id, '_wp_academy_pricing_mode', 'free');
        update_post_meta($lesson2Id, '_wp_academy_sort_order', 2);

        return [$courseId, $lesson1Id, $lesson2Id];
    }

    public function test_valid_completion_creates_record(): void
    {
        $userId = $this->factory->user->create();
        [$courseId, $lesson1Id, $lesson2Id] = $this->createCourseWithTwoLessons();

        // Evaluate before progress should be null
        $completionBefore = $this->service->evaluateCourseCompletion($userId, $courseId);
        $this->assertNull($completionBefore, 'Should not be complete initially.');

        // Complete lesson 1
        $this->progressService->updateProgress($userId, $lesson1Id, 100);
        $completionMid = $this->service->evaluateCourseCompletion($userId, $courseId);
        $this->assertNull($completionMid, 'Should not be complete with partial progress.');

        // Complete lesson 2
        $this->progressService->updateProgress($userId, $lesson2Id, 100);
        
        $completionAfter = $this->service->evaluateCourseCompletion($userId, $courseId);
        $this->assertNotNull($completionAfter, 'Should be complete after all lessons are 100%.');
        $this->assertEquals($userId, $completionAfter->getUserId());
        $this->assertEquals($courseId, $completionAfter->getCourseId());
    }

    public function test_idempotency(): void
    {
        $userId = $this->factory->user->create();
        [$courseId, $lesson1Id, $lesson2Id] = $this->createCourseWithTwoLessons();

        $this->progressService->updateProgress($userId, $lesson1Id, 100);
        $this->progressService->updateProgress($userId, $lesson2Id, 100);

        $completion1 = $this->service->evaluateCourseCompletion($userId, $courseId);
        $completion2 = $this->service->evaluateCourseCompletion($userId, $courseId);

        $this->assertNotNull($completion1);
        $this->assertNotNull($completion2);
        $this->assertEquals($completion1->getId(), $completion2->getId(), 'Idempotent calls should return the same record.');
    }

    public function test_cross_user_isolation(): void
    {
        $userA = $this->factory->user->create();
        $userB = $this->factory->user->create();
        [$courseId, $lesson1Id, $lesson2Id] = $this->createCourseWithTwoLessons();

        // User A completes the course
        $this->progressService->updateProgress($userA, $lesson1Id, 100);
        $this->progressService->updateProgress($userA, $lesson2Id, 100);
        $this->service->evaluateCourseCompletion($userA, $courseId);

        // User B attempts to evaluate completion
        $completionB = $this->service->evaluateCourseCompletion($userB, $courseId);
        $this->assertNull($completionB, 'User B should not be affected by User A\'s completion state.');
        
        $completionsB = $this->service->findByUserId($userB);
        $this->assertCount(0, $completionsB, 'User B should have 0 completions.');
    }
}
