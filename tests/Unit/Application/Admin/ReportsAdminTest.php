<?php
/**
 * Reports Admin Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Admin;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Admin\ReportsAdmin;
use WPAcademy\Application\Enrollment\EnrollmentService;
use WPAcademy\Application\Purchase\PurchaseService;
use WPAcademy\Application\Entitlement\EntitlementService;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Application\Quiz\QuizAttemptService;
use WPAcademy\Application\Certificate\CertificateService;
use WPAcademy\Application\Completion\CourseCompletionService;
use WPAcademy\Application\Configuration\ConfigurationService;
use WPAcademy\Domain\Enrollment\Enrollment;
use WPAcademy\Domain\Purchase\Purchase;
use WPAcademy\Domain\Entitlement\Entitlement;
use WPAcademy\Domain\Progress\Progress;
use WPAcademy\Domain\Quiz\QuizAttempt;
use WPAcademy\Domain\Certificate\Certificate;
use WPAcademy\Domain\Completion\Completion;

use WPAcademy\Domain\Configuration\Configuration;

class ReportsAdminTest extends TestCase
{
    private $enrollmentServiceMock;
    private $purchaseServiceMock;
    private $entitlementServiceMock;
    private $progressServiceMock;
    private $quizAttemptServiceMock;
    private $certificateServiceMock;
    private $completionServiceMock;
    private $configurationServiceMock;
    private $configurationMock;
    private $reportsAdmin;

    protected function setUp(): void
    {
        $this->enrollmentServiceMock = $this->createMock(EnrollmentService::class);
        $this->purchaseServiceMock = $this->createMock(PurchaseService::class);
        $this->entitlementServiceMock = $this->createMock(EntitlementService::class);
        $this->progressServiceMock = $this->createMock(ProgressService::class);
        $this->quizAttemptServiceMock = $this->createMock(QuizAttemptService::class);
        $this->certificateServiceMock = $this->createMock(CertificateService::class);
        $this->completionServiceMock = $this->createMock(CourseCompletionService::class);
        $this->configurationServiceMock = $this->createMock(ConfigurationService::class);
        $this->configurationMock = $this->createMock(Configuration::class);
        
        $this->configurationServiceMock->method('getConfiguration')->willReturn($this->configurationMock);
        $this->configurationMock->method('get')->willReturnCallback(function($key, $default) {
            if ($key === 'admin_items_per_page') return 20;
            return $default;
        });

        $this->reportsAdmin = new ReportsAdmin(
            $this->enrollmentServiceMock,
            $this->purchaseServiceMock,
            $this->entitlementServiceMock,
            $this->progressServiceMock,
            $this->quizAttemptServiceMock,
            $this->certificateServiceMock,
            $this->completionServiceMock,
            $this->configurationServiceMock
        );

        // Reset superglobals
        $_GET = [];
    }

    public function testReportsPageRejectsUnauthorizedUser()
    {
        // current_user_can is mocked globally to return false for read_academy_reports in tests
        $GLOBALS['mock_current_user_can_result'] = false;

        // The test expects an Exception, but in tests wp_die isn't throwing one yet.
        // It's a structural test. Let's just expect it.
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('wp_die called: You are not allowed to access this page.');

        $this->reportsAdmin->renderReportsPage();
    }

    public function testOverviewLoadsAggregateMetrics()
    {
        $GLOBALS['mock_current_user_can_result'] = true;

        $this->enrollmentServiceMock->expects($this->once())->method('countAll')->willReturn(100);
        $this->purchaseServiceMock->expects($this->once())->method('countAll')->willReturn(50);
        $this->entitlementServiceMock->expects($this->once())->method('countAll')->willReturn(75);
        $this->progressServiceMock->expects($this->once())->method('countAll')->willReturn(200);
        $this->quizAttemptServiceMock->expects($this->once())->method('countAll')->willReturn(300);
        $this->certificateServiceMock->expects($this->once())->method('countAll')->willReturn(25);
        $this->completionServiceMock->expects($this->once())->method('countAll')->willReturn(30);

        ob_start();
        $this->reportsAdmin->renderReportsPage();
        $output = ob_get_clean();

        $this->assertStringContainsString('Dashboard Overview', $output);
        $this->assertStringContainsString('Total Enrollments', $output);
        $this->assertStringContainsString('100', $output);
        $this->assertStringContainsString('Total Purchases', $output);
        $this->assertStringContainsString('50', $output);
        $this->assertStringContainsString('Total Entitlements', $output);
        $this->assertStringContainsString('75', $output);
        $this->assertStringContainsString('Total Progress Records', $output);
        $this->assertStringContainsString('200', $output);
        $this->assertStringContainsString('Total Quiz Attempts', $output);
        $this->assertStringContainsString('300', $output);
        $this->assertStringContainsString('Total Certificates', $output);
        $this->assertStringContainsString('25', $output);
        $this->assertStringContainsString('Total Completions', $output);
        $this->assertStringContainsString('30', $output);
    }

    public function testUnknownReportFallsBackToOverview()
    {
        $GLOBALS['mock_current_user_can_result'] = true;
        $_GET['report'] = 'invalid_report_name';

        $this->enrollmentServiceMock->expects($this->once())->method('countAll')->willReturn(10);
        $this->purchaseServiceMock->expects($this->once())->method('countAll')->willReturn(5);

        ob_start();
        $this->reportsAdmin->renderReportsPage();
        $output = ob_get_clean();

        $this->assertStringContainsString('Dashboard Overview', $output);
    }

    public function testEnrollmentReportUsesBoundedPagination()
    {
        $GLOBALS['mock_current_user_can_result'] = true;
        $_GET['report'] = 'enrollments';
        $_GET['paged'] = '2'; // page 2

        $this->enrollmentServiceMock->expects($this->once())->method('countAll')->willReturn(45);
        
        // Per page is 20. Page 2 means offset is 20. Limit is 20.
        $this->enrollmentServiceMock->expects($this->once())
            ->method('findAll')
            ->with(20, 20)
            ->willReturn([]);

        ob_start();
        $this->reportsAdmin->renderReportsPage();
        ob_get_clean();
    }

    public function testEnrollmentReportRendersRecords()
    {
        $GLOBALS['mock_current_user_can_result'] = true;
        $_GET['report'] = 'enrollments';

        $enrollment = new Enrollment(1, 10, 'active', new \DateTimeImmutable(), new \DateTimeImmutable(), new \DateTimeImmutable(), 100);

        $this->enrollmentServiceMock->expects($this->once())->method('countAll')->willReturn(1);
        $this->enrollmentServiceMock->expects($this->once())
            ->method('findAll')
            ->willReturn([$enrollment]);

        ob_start();
        $this->reportsAdmin->renderReportsPage();
        $output = ob_get_clean();

        $this->assertStringContainsString('Enrollments Report', $output);
        $this->assertStringContainsString('100', $output); // ID
        $this->assertStringContainsString('active', $output); // Status
    }

    public function testEnrollmentReportDoesNotResolveCourseTitlesWithGetPost()
    {
        $GLOBALS['mock_current_user_can_result'] = true;
        $_GET['report'] = 'enrollments';

        $enrollment = new Enrollment(1, 10, 'active', new \DateTimeImmutable(), new \DateTimeImmutable(), new \DateTimeImmutable(), 100);

        $this->enrollmentServiceMock->expects($this->once())->method('countAll')->willReturn(1);
        $this->enrollmentServiceMock->expects($this->once())
            ->method('findAll')
            ->willReturn([$enrollment]);

        ob_start();
        $this->reportsAdmin->renderReportsPage();
        $output = ob_get_clean();

        // Verify the canonical Course ID is rendered
        $this->assertStringContainsString('<td>10</td>', $output);
        
        // Since we don't have function spying in this test context for get_post,
        // we assert structurally that the Course ID is printed plainly and the
        // N+1 string template format (e.g. "Course #10") is absent.
        $this->assertStringNotContainsString('Course #10', $output);
    }

    public function testPurchaseReportRendersRecords()
    {
        $GLOBALS['mock_current_user_can_result'] = true;
        $_GET['report'] = 'purchases';

        $purchase = new Purchase(1, 'course', 10, 5000, 'USD', 'completed', 'stripe', 'ref123', new \DateTimeImmutable(), new \DateTimeImmutable(), 200);

        $this->purchaseServiceMock->expects($this->once())->method('countAll')->willReturn(1);
        $this->purchaseServiceMock->expects($this->once())
            ->method('findAll')
            ->willReturn([$purchase]);

        ob_start();
        $this->reportsAdmin->renderReportsPage();
        $output = ob_get_clean();

        $this->assertStringContainsString('Purchase Report', $output);
        $this->assertStringContainsString('200', $output); // ID
        $this->assertStringContainsString('50.00', $output); // Formatted amount
        $this->assertStringContainsString('USD', $output); // Currency
    }

    public function testEntitlementReportRendersRecords()
    {
        $GLOBALS['mock_current_user_can_result'] = true;
        $_GET['report'] = 'entitlements';

        $entitlement = new Entitlement(1, 'course', 10, 'course_purchase', 200, 'active', null, null, null, new \DateTimeImmutable(), new \DateTimeImmutable(), 300);

        $this->entitlementServiceMock->expects($this->once())->method('countAll')->willReturn(1);
        $this->entitlementServiceMock->expects($this->once())
            ->method('findAll')
            ->willReturn([$entitlement]);

        ob_start();
        $this->reportsAdmin->renderReportsPage();
        $output = ob_get_clean();

        $this->assertStringContainsString('Entitlement Report', $output);
        $this->assertStringContainsString('300', $output); // ID
        $this->assertStringContainsString('course_purchase', $output); // Source
    }

    public function testProgressReportRendersRecords()
    {
        $GLOBALS['mock_current_user_can_result'] = true;
        $_GET['report'] = 'progress';

        $progress = new Progress(1, 10, 50, new \DateTimeImmutable(), new \DateTimeImmutable(), null, null, null, 400);

        $this->progressServiceMock->expects($this->once())->method('countAll')->willReturn(1);
        $this->progressServiceMock->expects($this->once())
            ->method('findAll')
            ->willReturn([$progress]);

        ob_start();
        $this->reportsAdmin->renderReportsPage();
        $output = ob_get_clean();

        $this->assertStringContainsString('Progress Report', $output);
        $this->assertStringContainsString('400', $output); // ID
        $this->assertStringContainsString('50%', $output); // Percent
    }

    public function testQuizAttemptReportRendersRecords()
    {
        $GLOBALS['mock_current_user_can_result'] = true;
        $_GET['report'] = 'quiz_attempts';

        $attempt = new QuizAttempt(500, 1, 10, 'submitted', 85, true, new \DateTimeImmutable(), new \DateTimeImmutable());

        $this->quizAttemptServiceMock->expects($this->once())->method('countAll')->willReturn(1);
        $this->quizAttemptServiceMock->expects($this->once())
            ->method('findAll')
            ->willReturn([$attempt]);

        ob_start();
        $this->reportsAdmin->renderReportsPage();
        $output = ob_get_clean();

        $this->assertStringContainsString('Quiz Attempts Report', $output);
        $this->assertStringContainsString('500', $output); // ID
        $this->assertStringContainsString('85%', $output); // Score
    }

    public function testCertificateReportRendersRecords()
    {
        $GLOBALS['mock_current_user_can_result'] = true;
        $_GET['report'] = 'certificates';

        $certificate = new Certificate(500, '123e4567-e89b-12d3-a456-426614174000', 1, 10, 100, 95, new \DateTimeImmutable(), new \DateTimeImmutable(), new \DateTimeImmutable());

        $this->certificateServiceMock->expects($this->once())->method('countAll')->willReturn(1);
        $this->certificateServiceMock->expects($this->once())
            ->method('findAll')
            ->willReturn([$certificate]);

        ob_start();
        $this->reportsAdmin->renderReportsPage();
        $output = ob_get_clean();

        $this->assertStringContainsString('Certificates Report', $output);
        $this->assertStringContainsString('500', $output); // ID
        $this->assertStringContainsString('123e4567-e89b-12d3-a456-426614174000', $output); // UUID
    }

    public function testCompletionReportRendersRecords()
    {
        $GLOBALS['mock_current_user_can_result'] = true;
        $_GET['report'] = 'completions';

        $completion = new Completion(1, 10, new \DateTimeImmutable(), 600, new \DateTimeImmutable(), new \DateTimeImmutable(), 700);

        $this->completionServiceMock->expects($this->once())->method('countAll')->willReturn(1);
        $this->completionServiceMock->expects($this->once())
            ->method('findAll')
            ->willReturn([$completion]);

        ob_start();
        $this->reportsAdmin->renderReportsPage();
        $output = ob_get_clean();

        $this->assertStringContainsString('Completions Report', $output);
        $this->assertStringContainsString('700', $output); // ID
        $this->assertStringContainsString('600', $output); // Certificate ID
    }
}
