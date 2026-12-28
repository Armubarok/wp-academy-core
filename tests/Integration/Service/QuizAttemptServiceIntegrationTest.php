<?php
declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Service;

use WP_UnitTestCase;
use WPAcademy\Application\Quiz\QuizAttemptService;
use WPAcademy\Application\Quiz\QuizScoringService;
use WPAcademy\Application\Access\AccessManager;
use WPAcademy\Application\Content\ContentStructureResolver;
use WPAcademy\Infrastructure\Quiz\WpdbQuizAttemptRepository;
use WPAcademy\Infrastructure\Quiz\WpdbQuizAttemptAnswerRepository;
use WPAcademy\Infrastructure\Quiz\WpdbQuestionRepository;
use WPAcademy\Infrastructure\Quiz\WpdbQuestionOptionRepository;
use WPAcademy\Infrastructure\Entitlement\WpdbEntitlementRepository;
use WPAcademy\Infrastructure\Enrollment\WpdbEnrollmentRepository;
use WPAcademy\Infrastructure\Completion\WpdbCompletionRepository;
use WPAcademy\Infrastructure\Section\WpdbSectionRepository;
use WPAcademy\Domain\Quiz\Quiz;
use WPAcademy\Domain\Section\Section;
use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;
use DomainException;

class QuizAttemptServiceIntegrationTest extends WP_UnitTestCase
{
    private QuizAttemptService $service;
    private WpdbSectionRepository $sectionRepo;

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

        $questionRepo = new WpdbQuestionRepository($wpdb);
        $optionRepo = new WpdbQuestionOptionRepository($wpdb);
        $scoringService = new QuizScoringService($questionRepo, $optionRepo);

        $attemptRepo = new WpdbQuizAttemptRepository($wpdb);
        $answerRepo = new WpdbQuizAttemptAnswerRepository($wpdb);

        $this->service = new QuizAttemptService(
            $attemptRepo,
            $answerRepo,
            $scoringService,
            $accessManager,
            $structureResolver
        );
        
        update_option('wp_academy_enable_prerequisites', false);
        update_option('wp_academy_enable_drip_content', false);
    }

    private function createValidQuizHierarchy(string $pricingMode = 'free'): array
    {
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);
        update_post_meta($courseId, '_wp_academy_pricing_mode', $pricingMode);

        $createdSection = $this->sectionRepo->create(new Section($courseId, 'Test Section', '', 1));
        $sectionId = (int)$createdSection->getId();

        $quizId = $this->factory->post->create(['post_type' => LessonPostType::SLUG]);
        update_post_meta($quizId, '_wp_academy_section_id', $sectionId);
        update_post_meta($quizId, '_wp_academy_pricing_mode', $pricingMode);

        return [$courseId, $sectionId, $quizId];
    }

    public function test_authorized_user_can_create_attempt(): void
    {
        $userId = $this->factory->user->create();
        [$courseId, $sectionId, $quizId] = $this->createValidQuizHierarchy('free');

        $quiz = new Quiz($quizId, $sectionId, 80, null, 1);
        $attempt = $this->service->createAttempt($userId, $quiz);

        $this->assertGreaterThan(0, $attempt->getId());
        $this->assertEquals($userId, $attempt->getUserId());
        $this->assertEquals($quizId, $attempt->getQuizId());
        $this->assertEquals(\WPAcademy\Domain\Quiz\QuizAttempt::STATUS_IN_PROGRESS, $attempt->getStatus());
    }

    public function test_unauthorized_user_cannot_create_attempt(): void
    {
        $userId = $this->factory->user->create();
        [$courseId, $sectionId, $quizId] = $this->createValidQuizHierarchy('paid');

        $quiz = new Quiz($quizId, $sectionId, 80, null, 1);
        
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage("Access denied to the parent course.");
        
        $this->service->createAttempt($userId, $quiz);
    }

    public function test_cross_user_idor_fails_submission(): void
    {
        $userA = $this->factory->user->create();
        $userB = $this->factory->user->create();
        [$courseId, $sectionId, $quizId] = $this->createValidQuizHierarchy('free');

        $quiz = new Quiz($quizId, $sectionId, 80, null, 1);
        $attempt = $this->service->createAttempt($userA, $quiz);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage("Attempt does not belong to the user.");
        
        // User B attempts to submit User A's attempt
        $this->service->submitAttempt($userB, $attempt->getId(), $quiz);
    }

    public function test_attempt_limits_are_enforced(): void
    {
        $userId = $this->factory->user->create();
        [$courseId, $sectionId, $quizId] = $this->createValidQuizHierarchy('free');

        // Quiz with limit of 2 attempts
        $quiz = new Quiz($quizId, $sectionId, 80, 2, 1);
        
        // Attempt 1
        $this->service->createAttempt($userId, $quiz);
        // Attempt 2
        $this->service->createAttempt($userId, $quiz);

        // Attempt 3 should fail
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage("Maximum attempt limit reached.");
        
        $this->service->createAttempt($userId, $quiz);
    }
}
