<?php
declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Frontend;

use WP_Ajax_UnitTestCase;
use WPAcademy\Application\Access\AccessManager;
use WPAcademy\Application\Frontend\StudentProgressController;
use WPAcademy\Application\Content\ContentStructureResolver;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Application\Completion\CourseCompletionService;
use WPAcademy\Application\Certificate\CertificateGenerationService;
use WPAcademy\Application\Certificate\CertificateTemplateService;
use WPAcademy\Application\Certificate\CertificateService;

use WPAcademy\Infrastructure\Section\WpdbSectionRepository;
use WPAcademy\Infrastructure\Enrollment\WpdbEnrollmentRepository;
use WPAcademy\Infrastructure\Entitlement\WpdbEntitlementRepository;
use WPAcademy\Infrastructure\Completion\WpdbCompletionRepository;
use WPAcademy\Infrastructure\Progress\WpdbProgressRepository;
use WPAcademy\Infrastructure\Certificate\WpdbCertificateRepository;
use WPAcademy\Infrastructure\Certificate\WpdbCertificateTemplateRepository;
use WPAcademy\Infrastructure\Certificate\FpdiCertificateGenerator;

use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;
use WPAcademy\Domain\Section\Section;
use WPAcademy\Domain\Entitlement\Entitlement;
use WPAcademy\Domain\Enrollment\Enrollment;
use DateTimeImmutable;
use WPAjaxDieContinueException;

/**
 * @group ajax
 */
class StudentProgressControllerAjaxIntegrationTest extends WP_Ajax_UnitTestCase
{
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
        $this->enrollmentRepo = new WpdbEnrollmentRepository($wpdb);
        $completionRepo = new WpdbCompletionRepository($wpdb);
        
        $accessManager = new AccessManager(
            $structureResolver,
            $this->entitlementRepo,
            $this->enrollmentRepo,
            $completionRepo
        );
        
        $progressRepo = new WpdbProgressRepository($wpdb);
        $progressService = new ProgressService($progressRepo, $accessManager);
        
        $certRepo = new WpdbCertificateRepository($wpdb);
        $certificateService = new CertificateService($completionRepo, $certRepo);
        $certTemplateRepo = new WpdbCertificateTemplateRepository($wpdb);
        $certTemplateService = new CertificateTemplateService($certTemplateRepo);
        $uploadDir = wp_upload_dir();
        $fpdiGenerator = new FpdiCertificateGenerator($uploadDir['basedir'] . '/wp-academy');
        $certificateGenerationService = new CertificateGenerationService($certificateService, $certTemplateService, $fpdiGenerator);
        
        $completionService = new CourseCompletionService(
            $structureResolver,
            $progressService,
            $completionRepo,
            $certificateGenerationService
        );

        $this->progressController = new StudentProgressController(
            $progressService,
            $accessManager,
            $completionService,
            $structureResolver
        );

        // Wire it into the hooks
        $this->progressController->init();

        // Prevent external HTTP requests for plugin updates during AJAX tests
        remove_action('admin_init', '_maybe_update_core');
        remove_action('admin_init', '_maybe_update_plugins');
        remove_action('admin_init', '_maybe_update_themes');
        
        add_filter('pre_http_request', function() {
            return [
                'headers' => [],
                'body' => '{"offers":[], "plugins":[], "themes":[]}',
                'response' => ['code' => 200, 'message' => 'OK'],
                'cookies' => [],
                'filename' => null
            ];
        }, 999);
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

    public function test_guest_cannot_update_progress(): void
    {
        // Set current user to 0 to simulate guest
        wp_set_current_user(0);
        $_SERVER['REQUEST_METHOD'] = 'POST';
        
        try {
            $this->_handleAjax('wp_academy_update_progress');
        } catch (WPAjaxDieContinueException $e) {
            // caught by core sometimes depending on WP version
        }

        $response = json_decode($this->_last_response, true);
        $this->assertFalse($response['success'] ?? true);
        $this->assertEquals('Unauthenticated.', $response['data']['message'] ?? '');
    }

    public function test_progress_update_requires_valid_nonce(): void
    {
        $userId = $this->factory->user->create();
        wp_set_current_user($userId);
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['nonce'] = 'invalid_nonce';
        
        try {
            $this->_handleAjax('wp_academy_update_progress');
        } catch (WPAjaxDieContinueException $e) {
        }
        
        $response = json_decode($this->_last_response, true);
        $this->assertFalse($response['success'] ?? true);
        $this->assertEquals('Invalid or missing nonce.', $response['data']['message'] ?? '');
    }

    public function test_cross_user_progress_mutation_prevented_by_access_manager(): void
    {
        $userA = $this->factory->user->create();
        $userB = $this->factory->user->create();

        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG, 'post_author' => $userB]);
        $lessonId = $this->createValidLesson($courseId, 'paid');
        $this->grantEntitlementAndEnrollment($userB, $courseId);

        wp_set_current_user($userA);
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['nonce'] = wp_create_nonce('wp_academy_progress_mutation');
        $_POST['lesson_id'] = $lessonId;
        $_POST['percent'] = 100;

        try {
            $this->_handleAjax('wp_academy_update_progress');
        } catch (WPAjaxDieContinueException $e) {
        }
        
        $response = json_decode($this->_last_response, true);
        $this->assertFalse($response['success'] ?? true);
        $this->assertStringContainsString('ACCESS DENIED', $response['data']['message'] ?? '');
    }

    public function test_authorized_user_can_update_progress(): void
    {
        $userId = $this->factory->user->create();

        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG, 'post_author' => $userId]);
        $lessonId = $this->createValidLesson($courseId, 'paid');
        $this->grantEntitlementAndEnrollment($userId, $courseId);

        wp_set_current_user($userId);
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['nonce'] = wp_create_nonce('wp_academy_progress_mutation');
        $_POST['lesson_id'] = $lessonId;
        $_POST['percent'] = 100;

        try {
            $this->_handleAjax('wp_academy_update_progress');
        } catch (WPAjaxDieContinueException $e) {
        }
        
        $rawResponse = $this->_last_response;
        
        // Assert we don't have double JSON strings (e.g. {success:true}{success:false})
        $this->assertDoesNotMatchRegularExpression('/\}\{/', $rawResponse, 'Response should not contain appended double JSON objects.');

        $response = json_decode($rawResponse, true);
        $this->assertNotNull($response, 'Response should be valid JSON. Raw: ' . $rawResponse);
        $this->assertTrue($response['success'] ?? false, 'Update progress failed. Raw response: ' . $rawResponse);
        $this->assertEquals(100, $response['data']['progress'] ?? 0);
    }
}
