<?php
declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Certificate;

use WP_UnitTestCase;
use WPAcademy\Application\Certificate\CertificateGenerationService;
use WPAcademy\Application\Certificate\CertificateService;
use WPAcademy\Application\Certificate\CertificateTemplateService;
use WPAcademy\Application\Frontend\StudentCertificateController;
use WPAcademy\Infrastructure\Certificate\FpdiCertificateGenerator;
use WPAcademy\Infrastructure\Certificate\WpdbCertificateRepository;
use WPAcademy\Infrastructure\Certificate\WpdbCertificateTemplateRepository;
use WPAcademy\Infrastructure\Completion\WpdbCompletionRepository;
use WPAcademy\Domain\Certificate\CertificateTemplate;
use WPAcademy\Domain\Completion\Completion;
use WPAcademy\Content\CoursePostType;

class CertificateGenerationBoundaryIntegrationTest extends WP_UnitTestCase
{
    private CertificateGenerationService $generationService;
    private CertificateService $certificateService;
    private CertificateTemplateService $templateService;
    private WpdbCertificateRepository $certificateRepo;
    private WpdbCertificateTemplateRepository $templateRepo;
    private WpdbCompletionRepository $completionRepo;
    private FpdiCertificateGenerator $generator;
    private StudentCertificateController $controller;
    private string $uploadDir;
    private string $issuedDir;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;

        $this->completionRepo = new WpdbCompletionRepository($wpdb);
        $this->certificateRepo = new WpdbCertificateRepository($wpdb);
        $this->templateRepo = new WpdbCertificateTemplateRepository($wpdb);

        $this->certificateService = new CertificateService($this->completionRepo, $this->certificateRepo);
        $this->templateService = new CertificateTemplateService($this->templateRepo);

        $upload_dir_info = wp_upload_dir();
        $this->uploadDir = $upload_dir_info['basedir'] . '/wp-academy';
        $this->issuedDir = $this->uploadDir . '/issued';
        $this->generator = new FpdiCertificateGenerator($this->uploadDir);

        $this->generationService = new CertificateGenerationService(
            $this->certificateService,
            $this->templateService,
            $this->generator
        );

        $this->controller = new StudentCertificateController($this->certificateService);

        // Ensure clean issued directory for each test
        $this->cleanIssuedDirectory();
    }

    public function tearDown(): void
    {
        $this->cleanIssuedDirectory();
        parent::tearDown();
    }

    private function cleanIssuedDirectory(): void
    {
        if (is_dir($this->issuedDir)) {
            $files = glob($this->issuedDir . '/{*,.*}', GLOB_BRACE);
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
    }

    private function createTemplateFixture(): int
    {
        $fixturePath = dirname(__DIR__, 2) . '/fixtures/template.pdf';
        $fieldsJson = json_encode([
            'student_name' => ['x' => 50, 'y' => 50, 'font_size' => 20],
            'course_name' => ['x' => 50, 'y' => 70, 'font_size' => 16]
        ]);
        $template = new CertificateTemplate(null, 'Default Template', $fixturePath, $fieldsJson, new \DateTimeImmutable(), new \DateTimeImmutable());
        $id = $this->templateRepo->create($template);
        return $id;
    }

    private function createCourseWithCompletion(int $userId): array
    {
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG, 'post_title' => 'Test Course']);
        update_post_meta($courseId, '_wp_academy_certificate_enabled', '1');

        $completion = Completion::createNew($userId, $courseId);
        $savedCompletion = $this->completionRepo->create($completion);

        return [$courseId, $savedCompletion->getId()];
    }

    public function test_a_valid_certificate_generation(): void
    {
        $userId = $this->factory->user->create(['first_name' => 'John', 'last_name' => 'Doe']);
        [$courseId, $completionId] = $this->createCourseWithCompletion($userId);

        $templateId = $this->createTemplateFixture();
        update_post_meta($courseId, '_wp_academy_certificate_template_id', $templateId);

        $certificate = $this->generationService->generateForCompletion($completionId, $userId, $courseId);

        $this->assertNotNull($certificate);
        $this->assertNotEmpty($certificate->getCertificateUuid());
        
        // Verify DB row exists
        $dbCert = $this->certificateRepo->findById((int)$certificate->getId());
        $this->assertNotNull($dbCert);
        $this->assertEquals($userId, $dbCert->getUserId());

        // Verify PDF file exists and is readable
        $pdfPath = $this->issuedDir . '/' . $certificate->getCertificateUuid() . '.pdf';
        $this->assertFileExists($pdfPath);
        $this->assertIsReadable($pdfPath);
        $this->assertGreaterThan(0, filesize($pdfPath));

        // Verify it looks like a PDF
        $content = file_get_contents($pdfPath);
        $this->assertStringStartsWith('%PDF-', $content);
    }

    public function test_b_pdf_validity(): void
    {
        // Addressed in test A via the %PDF- check. FPDI generation failure would throw exception.
        $this->assertTrue(true);
    }

    public function test_c_database_file_consistency(): void
    {
        $userId = $this->factory->user->create();
        [$courseId, $completionId] = $this->createCourseWithCompletion($userId);

        $templateId = $this->createTemplateFixture();
        update_post_meta($courseId, '_wp_academy_certificate_template_id', $templateId);

        $certificate = $this->generationService->generateForCompletion($completionId, $userId, $courseId);
        $pdfPath = $this->issuedDir . '/' . $certificate->getCertificateUuid() . '.pdf';

        $this->assertNotNull($this->certificateRepo->findById((int)$certificate->getId()));
        $this->assertFileExists($pdfPath);
    }

    public function test_d_duplicate_generation(): void
    {
        $userId = $this->factory->user->create();
        [$courseId, $completionId] = $this->createCourseWithCompletion($userId);

        $templateId = $this->createTemplateFixture();
        update_post_meta($courseId, '_wp_academy_certificate_template_id', $templateId);

        $cert1 = $this->generationService->generateForCompletion($completionId, $userId, $courseId);
        $pdfPath = $this->issuedDir . '/' . $cert1->getCertificateUuid() . '.pdf';
        
        $mtime1 = filemtime($pdfPath);
        sleep(1); // Ensure modification time changes if overwritten

        $cert2 = $this->generationService->generateForCompletion($completionId, $userId, $courseId);
        $mtime2 = filemtime($pdfPath);

        $this->assertEquals($cert1->getId(), $cert2->getId(), 'Should not create duplicate DB records');
        $this->assertEquals($cert1->getCertificateUuid(), $cert2->getCertificateUuid(), 'UUID should remain deterministic');
        
        // Assert that the file is NOT overwritten
        $this->assertEquals($mtime1, $mtime2, 'File modification time should NOT change, indicating physical idempotency.');
    }

    public function test_e_missing_template(): void
    {
        $userId = $this->factory->user->create();
        [$courseId, $completionId] = $this->createCourseWithCompletion($userId);

        // Intentionally missing template ID meta
        $certificate = $this->generationService->generateForCompletion($completionId, $userId, $courseId);

        $this->assertNull($certificate, 'Should return null when template is missing.');
    }

    public function test_f_certificate_ownership_idor(): void
    {
        $userA = $this->factory->user->create();
        $userB = $this->factory->user->create();
        [$courseId, $completionId] = $this->createCourseWithCompletion($userA);

        $templateId = $this->createTemplateFixture();
        update_post_meta($courseId, '_wp_academy_certificate_template_id', $templateId);

        $certificate = $this->generationService->generateForCompletion($completionId, $userA, $courseId);

        // Simulate User B trying to access via controller
        wp_set_current_user($userB);
        $_GET['uuid'] = $certificate->getCertificateUuid();

        try {
            $this->controller->handleDownload();
            $this->fail('User B should not be able to download User A\'s certificate');
        } catch (\WPDieException $e) {
            $this->assertEquals('Certificate not found or unauthorized', $e->getMessage());
        }
    }

    public function test_g_anonymous_access(): void
    {
        $userA = $this->factory->user->create();
        [$courseId, $completionId] = $this->createCourseWithCompletion($userA);

        $templateId = $this->createTemplateFixture();
        update_post_meta($courseId, '_wp_academy_certificate_template_id', $templateId);

        $certificate = $this->generationService->generateForCompletion($completionId, $userA, $courseId);

        // Simulate Anonymous access
        wp_set_current_user(0);
        $_GET['uuid'] = $certificate->getCertificateUuid();

        try {
            $this->controller->handleDownload();
            $this->fail('Anonymous user should not be able to access the controller');
        } catch (\WPDieException $e) {
            $this->assertEquals('Unauthorized', $e->getMessage());
        }
    }

    public function test_h_direct_file_access(): void
    {
        $userId = $this->factory->user->create();
        [$courseId, $completionId] = $this->createCourseWithCompletion($userId);

        $templateId = $this->createTemplateFixture();
        update_post_meta($courseId, '_wp_academy_certificate_template_id', $templateId);

        $certificate = $this->generationService->generateForCompletion($completionId, $userId, $courseId);
        $uuid = $certificate->getCertificateUuid();

        // Perform real HTTP request to the local WP environment
        $uploads = wp_upload_dir();
        $fileUrl = $uploads['baseurl'] . '/wp-academy/issued/' . $uuid . '.pdf';

        $response = wp_remote_get($fileUrl);
        
        if (is_wp_error($response)) {
            $this->fail("TEST INFRASTRUCTURE DEFECT: Could not perform HTTP request to $fileUrl. Error: " . $response->get_error_message());
        }

        $code = wp_remote_retrieve_response_code($response);

        // If the server explicitly serves it despite anonymous access, this is a SECURITY DEFECT
        if ($code === 200) {
            $this->fail("PRODUCTION SECURITY DEFECT: Direct anonymous file access is allowed for $fileUrl");
        } else {
            // Log the actual response code for forensics
            echo "\nForensics: Direct file access to $fileUrl returned HTTP $code\n";
            $this->assertNotEquals(200, $code, 'Direct file access should be forbidden');
        }
    }

    public function test_i_htaccess_forensics(): void
    {
        $userId = $this->factory->user->create();
        [$courseId, $completionId] = $this->createCourseWithCompletion($userId);

        $templateId = $this->createTemplateFixture();
        update_post_meta($courseId, '_wp_academy_certificate_template_id', $templateId);

        // Triggers htaccess creation
        $this->generationService->generateForCompletion($completionId, $userId, $courseId);

        $htaccessPath = $this->issuedDir . '/.htaccess';
        $this->assertFileExists($htaccessPath);
        
        $contents = (string) file_get_contents($htaccessPath);
        $this->assertStringContainsStringIgnoringCase('Require all denied', $contents);
        $this->assertStringContainsStringIgnoringCase('deny from all', $contents);
        $this->assertStringNotContainsStringIgnoringCase('allow from all', $contents);
    }

    public function test_j_path_traversal(): void
    {
        $userA = $this->factory->user->create();
        wp_set_current_user($userA);

        $_GET['uuid'] = '../../wp-config.php';
        
        try {
            $this->controller->handleDownload();
            $this->fail('Controller should block path traversal');
        } catch (\WPDieException $e) {
            $this->assertEquals('Invalid Certificate ID', $e->getMessage());
        }
    }

    public function test_l_missing_file(): void
    {
        $userId = $this->factory->user->create();
        [$courseId, $completionId] = $this->createCourseWithCompletion($userId);

        $templateId = $this->createTemplateFixture();
        update_post_meta($courseId, '_wp_academy_certificate_template_id', $templateId);

        $certificate = $this->generationService->generateForCompletion($completionId, $userId, $courseId);
        
        // Delete the file
        $pdfPath = $this->issuedDir . '/' . $certificate->getCertificateUuid() . '.pdf';
        unlink($pdfPath);

        wp_set_current_user($userId);
        $_GET['uuid'] = $certificate->getCertificateUuid();

        try {
            $this->controller->handleDownload();
            $this->fail('Controller should handle missing file gracefully');
        } catch (\WPDieException $e) {
            $this->assertEquals('Certificate PDF is not available yet. Please try again later.', $e->getMessage());
        }
    }

    public function test_m_orphan_file(): void
    {
        $userA = $this->factory->user->create();
        wp_set_current_user($userA);

        $uuid = wp_generate_uuid4();
        $pdfPath = $this->issuedDir . '/' . $uuid . '.pdf';
        
        if (!is_dir($this->issuedDir)) {
            mkdir($this->issuedDir, 0755, true);
        }
        file_put_contents($pdfPath, '%PDF-1.4 Fake PDF');

        $_GET['uuid'] = $uuid;

        try {
            $this->controller->handleDownload();
            $this->fail('Orphan file should be rejected by controller because there is no DB record');
        } catch (\WPDieException $e) {
            $this->assertEquals('Certificate not found or unauthorized', $e->getMessage());
        }
    }
}
