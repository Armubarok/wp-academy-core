<?php
declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Frontend;

use WP_UnitTestCase;
use WPAcademy\Application\Access\AccessManager;
use WPAcademy\Application\Frontend\StudentDashboard;
use WPAcademy\Application\Frontend\StudentLearningPathway;
use WPAcademy\Application\Frontend\StudentProgressController;
use WPAcademy\Application\Content\ContentStructureResolver;
use WPAcademy\Application\Course\CourseService;
use WPAcademy\Application\Lesson\LessonService;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Application\Enrollment\EnrollmentService;
use WPAcademy\Application\Completion\CourseCompletionService;
use WPAcademy\Application\Quiz\QuizService;
use WPAcademy\Application\Quiz\QuizAttemptService;
use WPAcademy\Application\Quiz\QuestionService;
use WPAcademy\Application\Quiz\QuestionOptionService;
use WPAcademy\Application\Purchase\PurchaseService;
use WPAcademy\Application\Entitlement\EntitlementService;
use WPAcademy\Application\Certificate\CertificateService;
use WPAcademy\Application\Certificate\CertificateGenerationService;
use WPAcademy\Application\Certificate\CertificateTemplateService;
use WPAcademy\Application\Quiz\QuizScoringService;

use WPAcademy\Infrastructure\Course\WpCourseRepository;
use WPAcademy\Infrastructure\Lesson\WpLessonRepository;
use WPAcademy\Infrastructure\Section\WpdbSectionRepository;
use WPAcademy\Infrastructure\Enrollment\WpdbEnrollmentRepository;
use WPAcademy\Infrastructure\Entitlement\WpdbEntitlementRepository;
use WPAcademy\Infrastructure\Completion\WpdbCompletionRepository;
use WPAcademy\Infrastructure\Progress\WpdbProgressRepository;
use WPAcademy\Infrastructure\Purchase\WpdbPurchaseRepository;
use WPAcademy\Infrastructure\Quiz\WpQuizRepository;
use WPAcademy\Infrastructure\Quiz\WpdbQuizAttemptRepository;
use WPAcademy\Infrastructure\Quiz\WpdbQuizAttemptAnswerRepository;
use WPAcademy\Infrastructure\Quiz\WpdbQuestionRepository;
use WPAcademy\Infrastructure\Quiz\WpdbQuestionOptionRepository;
use WPAcademy\Infrastructure\Certificate\WpdbCertificateRepository;
use WPAcademy\Infrastructure\Certificate\WpdbCertificateTemplateRepository;
use WPAcademy\Infrastructure\Certificate\FpdiCertificateGenerator;

use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;
use WPAcademy\Domain\Section\Section;
use WPAcademy\Domain\Entitlement\Entitlement;
use WPAcademy\Domain\Enrollment\Enrollment;
use WPAcademy\Domain\Progress\Progress;
use DateTimeImmutable;
use WPAjaxDieContinueException;

class ApplicationFrontendBoundaryIntegrationTest extends WP_UnitTestCase
{
    private $dashboard;
    private $pathway;
    private $progressController;
    private $sectionRepo;
    private $entitlementRepo;
    private $enrollmentRepo;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;

        $this->sectionRepo = new WpdbSectionRepository($wpdb);
        $structureResolver = new ContentStructureResolver($this->sectionRepo);
        
        $this->entitlementRepo = new WpdbEntitlementRepository($wpdb);
        $entitlementService = new EntitlementService($this->entitlementRepo);
        
        $this->enrollmentRepo = new WpdbEnrollmentRepository($wpdb);
        $enrollmentService = new EnrollmentService($this->enrollmentRepo);
        
        $completionRepo = new WpdbCompletionRepository($wpdb);
        
        $accessManager = new AccessManager(
            $structureResolver,
            $this->entitlementRepo,
            $this->enrollmentRepo,
            $completionRepo
        );
        
        $courseRepo = new WpCourseRepository();
        $courseService = new CourseService($courseRepo);
        
        $lessonRepo = new WpLessonRepository($courseRepo);
        $lessonService = new LessonService($lessonRepo, $courseService);
        
        $progressRepo = new WpdbProgressRepository($wpdb);
        $progressService = new ProgressService($progressRepo, $accessManager);
        
        $quizRepo = new WpQuizRepository();
        $quizService = new QuizService($quizRepo);
        
        $questionRepo = new WpdbQuestionRepository($wpdb);
        $questionService = new QuestionService($questionRepo);
        
        $questionOptionRepo = new WpdbQuestionOptionRepository($wpdb);
        $questionOptionService = new QuestionOptionService($questionOptionRepo);
        
        $scoringService = new QuizScoringService($questionRepo, $questionOptionRepo);
        
        $attemptRepo = new WpdbQuizAttemptRepository($wpdb);
        $answerRepo = new WpdbQuizAttemptAnswerRepository($wpdb);
        
        $quizAttemptService = new QuizAttemptService(
            $attemptRepo,
            $answerRepo,
            $scoringService,
            $accessManager,
            $structureResolver
        );
        
        $purchaseRepo = new WpdbPurchaseRepository($wpdb);
        $purchaseService = new PurchaseService($purchaseRepo);
        
        $certRepo = new WpdbCertificateRepository($wpdb);
        $certificateService = new CertificateService($completionRepo, $certRepo);
        
        $certTemplateRepo = new WpdbCertificateTemplateRepository($wpdb);
        $certTemplateService = new CertificateTemplateService($certTemplateRepo);
        
        $uploadDir = wp_upload_dir();
        $fpdiGenerator = new FpdiCertificateGenerator($uploadDir['basedir'] . '/wp-academy');
        $certificateGenerationService = new CertificateGenerationService(
            $certificateService,
            $certTemplateService,
            $fpdiGenerator
        );
        
        $completionService = new CourseCompletionService(
            $structureResolver,
            $progressService,
            $completionRepo,
            $certificateGenerationService
        );

        $this->dashboard = new StudentDashboard(
            $enrollmentService,
            $courseService,
            $progressService,
            $completionService,
            $quizService,
            $quizAttemptService,
            $purchaseService,
            $entitlementService,
            $certificateService,
            $accessManager
        );

        $this->pathway = new StudentLearningPathway(
            $enrollmentService,
            $courseService,
            $lessonService,
            $progressService,
            $accessManager,
            $structureResolver,
            $completionService,
            $quizService,
            $quizAttemptService,
            $questionService,
            $questionOptionService,
            $certificateService
        );

        $this->progressController = new StudentProgressController(
            $progressService,
            $accessManager,
            $completionService,
            $structureResolver
        );

        update_option('wp_academy_enable_prerequisites', false);
        update_option('wp_academy_enable_drip_content', false);

        add_filter('wp_die_ajax_handler', function() {
            return function($message, $title, $args) {
                throw new WPAjaxDieContinueException('');
            };
        }, 99);
        
        add_filter('wp_die_handler', function() {
            return function($message, $title, $args) {
                throw new WPAjaxDieContinueException('');
            };
        }, 99);
    }

    private function createValidLesson(int $courseId, string $pricingMode = 'paid'): int
    {
        $createdSection = $this->sectionRepo->create(new Section($courseId, 'Test Section', '', 1));
        $sectionId = (int)$createdSection->getId();

        $lessonId = $this->factory->post->create([
            'post_type' => LessonPostType::SLUG,
            'post_title' => 'Secure Lesson Title',
            'post_content' => 'Secure Content'
        ]);
        update_post_meta($lessonId, '_wp_academy_section_id', $sectionId);
        update_post_meta($lessonId, '_wp_academy_pricing_mode', $pricingMode);
        
        return $lessonId;
    }

    private function grantEntitlementAndEnrollment(int $userId, int $courseId): void
    {
        $now = new DateTimeImmutable();
        $entitlement = new Entitlement($userId, 'course', $courseId, 'test', 1, 'active', $now);
        $this->entitlementRepo->create($entitlement);
        
        $enrollment = new Enrollment($userId, $courseId, 'active', $now);
        $this->enrollmentRepo->create($enrollment);
    }

    public function test_guest_cannot_access_dashboard_or_pathway(): void
    {
        wp_set_current_user(0);
        $dashboardHtml = $this->dashboard->renderShortcode();
        $this->assertStringContainsString('You must be logged in', $dashboardHtml, 'Guest should see login notice on dashboard.');

        $_GET['course_id'] = '1';
        $pathwayHtml = $this->pathway->renderShortcode();
        $this->assertStringContainsString('You must be logged in', $pathwayHtml, 'Guest should see login notice on pathway.');
    }

    public function test_cross_user_idor_dashboard(): void
    {
        $userA = $this->factory->user->create();
        $userB = $this->factory->user->create();

        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG, 'post_title' => 'Secret Course B', 'post_author' => $userB]);
        $this->createValidLesson($courseId, 'paid');
        $this->grantEntitlementAndEnrollment($userB, $courseId);

        // User A views dashboard
        wp_set_current_user($userA);
        $dashboardHtml = $this->dashboard->renderShortcode();

        $this->assertStringNotContainsString('Secret Course B', $dashboardHtml, 'User A should not see User B\'s courses.');
        $this->assertStringContainsString('You don&#039;t have any courses yet', $dashboardHtml);
    }

    public function test_cross_user_idor_learning_pathway(): void
    {
        $userA = $this->factory->user->create();
        $userB = $this->factory->user->create();

        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG, 'post_title' => 'Secret Course B', 'post_author' => $userB]);
        $lessonId = $this->createValidLesson($courseId, 'paid');
        $this->grantEntitlementAndEnrollment($userB, $courseId);

        // User A tries to view User B's course pathway
        wp_set_current_user($userA);
        $_GET['course_id'] = $courseId;
        $_GET['lesson_id'] = $lessonId;

        $pathwayHtml = $this->pathway->renderShortcode();

        $this->assertStringContainsString('ACCESS DENIED', $pathwayHtml, 'User A should be denied access to User B\'s lesson.');
        $this->assertStringNotContainsString('Secure Lesson Title', $pathwayHtml);
    }

    public function test_xss_escaping_in_dashboard(): void
    {
        $userId = $this->factory->user->create();
        $xssTitle = '<script>alert("XSS")</script> XSS Course';
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG, 'post_title' => $xssTitle, 'post_author' => $userId]);
        $this->grantEntitlementAndEnrollment($userId, $courseId);

        wp_set_current_user($userId);
        $dashboardHtml = $this->dashboard->renderShortcode();

        $this->assertStringNotContainsString('<script>alert("XSS")</script>', $dashboardHtml, 'The dashboard should escape XSS output.');
        $this->assertStringContainsString('XSS Course', $dashboardHtml, 'The dashboard should display the title.');
    }
}
