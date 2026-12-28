<?php
/**
 * Certificate Security Tests.
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Admin\AdminCertificateController;
use WPAcademy\Application\Certificate\CertificateService;
use WPAcademy\Application\Certificate\CertificateTemplateService;
use WPAcademy\Application\Completion\CourseCompletionService;
use WPAcademy\Application\Content\ContentStructureResolver;
use WPAcademy\Application\Frontend\PublicCertificateVerificationController;
use WPAcademy\Application\Frontend\StudentCertificateController;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Database\Migrations\Migration_006_CreateCompletionsTable;
use WPAcademy\Domain\Certificate\CertificateRepositoryInterface;
use WPAcademy\Domain\Completion\Completion;
use WPAcademy\Domain\Completion\CompletionRepositoryInterface;
use WPAcademy\Domain\Progress\Progress;
use WPAcademy\Domain\Section\Section;
use WPAcademy\Infrastructure\Certificate\WpdbCertificateTemplateRepository;

class CertificateSecurityTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($GLOBALS['mock_logged_in'], $GLOBALS['mock_get_current_user_id'], $GLOBALS['capturedDbDeltaSql']);
        $_FILES = [];
        $_POST = [];
        $_GET = [];
        parent::tearDown();
    }

    public function test_template_upload_rejects_php_extension(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/includes/Application/Admin/AdminCertificateController.php');
        $this->assertStringContainsString("strtolower(pathinfo(\$file['name'], PATHINFO_EXTENSION))", $source);
        $this->assertStringContainsString("if (\$extension !== 'pdf')", $source);
        $this->assertStringContainsString("Only files with .pdf extension are allowed.", $source);
    }

    public function test_template_upload_accepts_pdf_extension(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/includes/Application/Admin/AdminCertificateController.php');
        $this->assertStringContainsString("if (\$mime !== 'application/pdf')", $source);
        $this->assertStringContainsString("if (\$header !== '%PDF-')", $source);
        $this->assertStringContainsString("preg_replace('/\\.pdf$/i', '', \$filename) . '.pdf'", $source);
    }

    public function test_certificate_template_repository_uses_correct_table(): void
    {
        $wpdb = $this->createMock(\wpdb::class);
        $wpdb->prefix = 'custom_';
        $wpdb->expects($this->once())
            ->method('get_var')
            ->with('SELECT COUNT(id) FROM custom_academy_certificate_templates')
            ->willReturn('3');

        $repo = new WpdbCertificateTemplateRepository($wpdb);
        $this->assertSame(3, $repo->countAll());
    }

    public function test_completion_uniqueness_is_enforced(): void
    {
        global $wpdb;
        $prevWpdb = $wpdb ?? null;
        $wpdb = $this->createMock(\wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->method('get_charset_collate')->willReturn('DEFAULT CHARACTER SET utf8mb4');
        $GLOBALS['capturedDbDeltaSql'] = '';

        try {
            $migration = new Migration_006_CreateCompletionsTable();
            $migration->up();
            $this->assertStringContainsString('UNIQUE KEY user_course (user_id, course_id)', $GLOBALS['capturedDbDeltaSql']);
        } finally {
            $wpdb = $prevWpdb;
        }
    }

    public function test_course_completion_service_is_idempotent(): void
    {
        $resolver = $this->createMock(ContentStructureResolver::class);
        $progressService = $this->createMock(ProgressService::class);
        $completionRepo = $this->createMock(CompletionRepositoryInterface::class);

        $section = new Section(10, 'Intro', '', 0, new \DateTimeImmutable(), new \DateTimeImmutable(), 1);
        $progress = Progress::createNew(7, 101);
        $progress->complete();
        $existing = Completion::createNew(7, 10);

        $resolver->method('getSectionsForCourse')->with(10)->willReturn([$section]);
        $resolver->method('getLessonsForSections')->with([1])->willReturn([1 => [101]]);
        $progressService->method('getProgressForLessons')->with(7, [101])->willReturn([$progress]);
        $completionRepo->method('findByUserAndCourse')->with(7, 10)->willReturn($existing);
        $completionRepo->expects($this->never())->method('create');

        $service = new CourseCompletionService($resolver, $progressService, $completionRepo);
        $this->assertSame($existing, $service->evaluateCourseCompletion(7, 10));
    }

    public function test_student_certificate_controller_rejects_unauthorized(): void
    {
        $certService = $this->createMock(CertificateService::class);
        $controller = new StudentCertificateController($certService);

        $GLOBALS['mock_logged_in'] = false;
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Unauthorized');
        $controller->handleDownload();
    }

    public function test_student_certificate_controller_sends_cache_control(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/includes/Application/Frontend/StudentCertificateController.php');
        $this->assertStringContainsString("Cache-Control: private, no-store, no-cache, must-revalidate", $source);
        $this->assertStringContainsString("realpath(", $source);
    }

    public function test_public_verification_rewrite_rule_exists(): void
    {
        $repo = $this->createMock(CertificateRepositoryInterface::class);
        $controller = new PublicCertificateVerificationController($repo);
        $vars = $controller->addQueryVars([]);
        $this->assertContains('wpa_verify_cert', $vars);

        $source = (string) file_get_contents(dirname(__DIR__, 2) . '/includes/Application/Frontend/PublicCertificateVerificationController.php');
        $this->assertStringContainsString('^certificate/verify/([a-f0-9\\-]{36})/?$', $source);
        $this->assertStringContainsString("preg_match('/^[a-f0-9\\-]{36}$/', \$uuid)", $source);
    }

    public function test_certificate_generation_remains_immutable(): void
    {
        $tempDir = sys_get_temp_dir() . '/wpa_test_' . uniqid();
        mkdir($tempDir);
        $issuedDir = $tempDir . '/issued';
        mkdir($issuedDir);

        $generator = new \WPAcademy\Infrastructure\Certificate\FpdiCertificateGenerator($tempDir);

        $cert = new \WPAcademy\Domain\Certificate\Certificate(
            1,
            '123e4567-e89b-12d3-a456-426614174000',
            1,
            1,
            1,
            null,
            new \DateTimeImmutable()
        );

        $template = new \WPAcademy\Domain\Certificate\CertificateTemplate(
            1,
            'Test',
            'non_existent_template.pdf',
            '{}',
            new \DateTimeImmutable(),
            new \DateTimeImmutable()
        );

        $outputPath = $issuedDir . '/123e4567-e89b-12d3-a456-426614174000.pdf';

        file_put_contents($outputPath, 'Dummy Content');
        $mtime = filemtime($outputPath);

        try {
            $resultPath = $generator->generate($cert, $template, []);
            $this->assertEquals($outputPath, $resultPath);
            $this->assertEquals('Dummy Content', file_get_contents($outputPath), 'Content should not be overwritten');
            $this->assertEquals($mtime, filemtime($outputPath), 'Modification time should not change');
        } finally {
            unlink($outputPath);
            rmdir($issuedDir);
            rmdir($tempDir);
        }
    }
}
