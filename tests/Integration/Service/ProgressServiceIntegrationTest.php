<?php
declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Service;

use WP_UnitTestCase;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Infrastructure\Progress\WpdbProgressRepository;
use WPAcademy\Application\Access\AccessManager;
use WPAcademy\Application\Content\ContentStructureResolver;
use WPAcademy\Infrastructure\Entitlement\WpdbEntitlementRepository;
use WPAcademy\Infrastructure\Enrollment\WpdbEnrollmentRepository;
use WPAcademy\Infrastructure\Completion\WpdbCompletionRepository;
use WPAcademy\Infrastructure\Section\WpdbSectionRepository;
use WPAcademy\Domain\Section\Section;
use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;
use RuntimeException;
use InvalidArgumentException;

class ProgressServiceIntegrationTest extends WP_UnitTestCase
{
    private ProgressService $service;
    private WpdbSectionRepository $sectionRepo;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;
        
        $this->sectionRepo = new WpdbSectionRepository($wpdb);
        $structureResolver = new ContentStructureResolver($this->sectionRepo);
        $entitlementRepo = new WpdbEntitlementRepository($wpdb);
        $enrollmentRepo = new WpdbEnrollmentRepository($wpdb);
        $completionRepo = new WpdbCompletionRepository($wpdb);
        
        $accessManager = new AccessManager($structureResolver, $entitlementRepo, $enrollmentRepo, $completionRepo);
        
        $repository = new WpdbProgressRepository($wpdb);
        $this->service = new ProgressService($repository, $accessManager);
    }

    private function createValidLesson(int $courseId): int
    {
        $section = current($this->sectionRepo->findByCourse($courseId));
        if (!$section) {
            $createdSection = $this->sectionRepo->create(new Section($courseId, 'Test Section', '', 1));
            $sectionId = (int)$createdSection->getId();
        } else {
            $sectionId = (int)$section->getId();
        }

        $lessonId = $this->factory->post->create(['post_type' => LessonPostType::SLUG]);
        update_post_meta($lessonId, '_wp_academy_section_id', $sectionId);
        update_post_meta($lessonId, '_wp_academy_pricing_mode', 'free'); // Bypass entitlement check
        update_post_meta($courseId, '_wp_academy_pricing_mode', 'free'); // Bypass course entitlement check
        
        return $lessonId;
    }

    public function test_record_lesson_completion_and_read(): void
    {
        $userId = $this->factory->user->create();
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);
        $lessonId = $this->createValidLesson($courseId);

        // CREATE (Wait, ProgressService has `updateProgress` instead of `recordLessonCompletion`)
        $progress = $this->service->updateProgress($userId, $lessonId, 100);

        $this->assertGreaterThan(0, $progress->getId());
        $this->assertEquals($userId, $progress->getUserId());
        $this->assertEquals($lessonId, $progress->getLessonId());
        $this->assertEquals(100, $progress->getProgressPercent());

        // Verify physical database row
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}academy_progress WHERE id = %d",
            $progress->getId()
        ));
        $this->assertNotNull($row);
        $this->assertEquals($userId, $row->user_id);
        $this->assertEquals($lessonId, $row->lesson_id);
        $this->assertEquals(100, $row->progress_percent);
    }

    public function test_duplicate_completion_returns_existing(): void
    {
        $userId = $this->factory->user->create();
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);
        $lessonId = $this->createValidLesson($courseId);

        $progress1 = $this->service->updateProgress($userId, $lessonId, 100);
        $progress2 = $this->service->updateProgress($userId, $lessonId, 100);

        $this->assertEquals($progress1->getId(), $progress2->getId(), 'Idempotent call should return the existing record.');
    }

    public function test_get_progress_for_student_isolation(): void
    {
        $userA = $this->factory->user->create();
        $userB = $this->factory->user->create();
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);
        $lessonId = $this->createValidLesson($courseId);

        $this->service->updateProgress($userA, $lessonId, 100);
        
        $progressA = $this->service->findByUserId($userA);
        $progressB = $this->service->findByUserId($userB);

        $this->assertCount(1, $progressA);
        $this->assertCount(0, $progressB, 'User B should not see User A\'s progress.');
    }
}
