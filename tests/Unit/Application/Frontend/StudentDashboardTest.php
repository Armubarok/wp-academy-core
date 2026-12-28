<?php
/**
 * Student Dashboard Tests.
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Frontend;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Certificate\CertificateService;
use WPAcademy\Application\Completion\CourseCompletionService;
use WPAcademy\Application\Course\CourseService;
use WPAcademy\Application\Enrollment\EnrollmentService;
use WPAcademy\Application\Entitlement\EntitlementService;
use WPAcademy\Application\Frontend\StudentDashboard;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Application\Purchase\PurchaseService;
use WPAcademy\Application\Quiz\QuizAttemptService;
use WPAcademy\Application\Quiz\QuizService;
use WPAcademy\Domain\Certificate\Certificate;
use WPAcademy\Domain\Course\Course;
use WPAcademy\Domain\Enrollment\Enrollment;
use WPAcademy\Domain\Entitlement\Entitlement;
use WPAcademy\Domain\Purchase\Purchase;
use WPAcademy\Domain\Quiz\QuizAttempt;

class StudentDashboardTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($GLOBALS['mock_logged_in'], $GLOBALS['mock_get_current_user_id']);
        parent::tearDown();
    }

    private function buildDashboard(array $overrides = []): StudentDashboard
    {
        return new StudentDashboard(
            $overrides['enrollment'] ?? $this->createMock(EnrollmentService::class),
            $overrides['course'] ?? $this->createMock(CourseService::class),
            $overrides['progress'] ?? $this->createMock(ProgressService::class),
            $overrides['completion'] ?? $this->createMock(CourseCompletionService::class),
            $overrides['quiz'] ?? $this->createMock(QuizService::class),
            $overrides['quizAttempt'] ?? $this->createMock(QuizAttemptService::class),
            $overrides['purchase'] ?? $this->createMock(PurchaseService::class),
            $overrides['entitlement'] ?? $this->createMock(EntitlementService::class),
            $overrides['certificate'] ?? $this->createMock(CertificateService::class)
        );
    }

    public function test_unauthenticated_user_cannot_access_dashboard(): void
    {
        $GLOBALS['mock_logged_in'] = false;
        $dashboard = $this->buildDashboard();

        // Pass empty string to mimic WordPress invoking a shortcode with no attributes.
        $html = $dashboard->renderShortcode('');
        $this->assertStringContainsString('You must be logged in to view your dashboard.', $html);
    }

    public function test_student_isolation_for_courses_and_progress(): void
    {
        $enrollmentService = $this->createMock(EnrollmentService::class);
        $courseService = $this->createMock(CourseService::class);
        $completionService = $this->createMock(CourseCompletionService::class);

        $enrollment = new Enrollment(55, 10, 'active', new \DateTimeImmutable(), new \DateTimeImmutable(), null, 1);
        $course = new Course(10, 'Student 55 Course', '', 1, false);

        $enrollmentService->expects($this->once())->method('getEnrollmentsForStudent')->with(55)->willReturn([$enrollment]);
        $courseService->method('getCoursesByIds')->with([10])->willReturn([$course]);
        $completionService->expects($this->once())->method('getCompletionsForCourses')->with(55, [10])->willReturn([]);

        $GLOBALS['mock_logged_in'] = true;
        $GLOBALS['mock_get_current_user_id'] = 55;

        $html = $this->buildDashboard([
            'enrollment' => $enrollmentService,
            'course' => $courseService,
            'completion' => $completionService,
        ])->renderShortcode([]);

        $this->assertStringContainsString('Student 55 Course', $html);
        $this->assertStringContainsString('http://example.com/academy-learn/?course_id=10', $html);
    }

    public function test_student_isolation_for_quiz_attempts(): void
    {
        $quizAttemptService = $this->createMock(QuizAttemptService::class);
        $attempt = new QuizAttempt(
            1,
            55,
            22,
            QuizAttempt::STATUS_SUBMITTED,
            90,
            true,
            new \DateTimeImmutable('2026-01-01 10:00:00'),
            new \DateTimeImmutable('2026-01-01 10:02:00')
        );
        $quizAttemptService->expects($this->once())->method('findByUserId')->with(55)->willReturn([$attempt]);

        $GLOBALS['mock_logged_in'] = true;
        $GLOBALS['mock_get_current_user_id'] = 55;

        $html = $this->buildDashboard(['quizAttempt' => $quizAttemptService])->renderShortcode([]);
        $this->assertStringContainsString('90%', $html);
        $this->assertStringContainsString('Passed', $html);
    }

    public function test_student_isolation_for_certificates(): void
    {
        $certService = $this->createMock(CertificateService::class);
        $courseService = $this->createMock(CourseService::class);

        $cert = new Certificate(1, '123e4567-e89b-12d3-a456-426614174000', 55, 10, 3, null, new \DateTimeImmutable('2026-01-01'));
        $course = new Course(10, 'Certified Course', '', 1, true);

        $certService->expects($this->once())->method('findByUserId')->with(55)->willReturn([$cert]);
        $courseService->method('getCoursesByIds')->with([10])->willReturn([$course]);

        $GLOBALS['mock_logged_in'] = true;
        $GLOBALS['mock_get_current_user_id'] = 55;

        $html = $this->buildDashboard([
            'certificate' => $certService,
            'course' => $courseService,
        ])->renderShortcode([]);

        $this->assertStringContainsString('Certified Course', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
    }

    public function test_student_isolation_for_purchases(): void
    {
        $purchaseService = $this->createMock(PurchaseService::class);
        $purchase = new Purchase(
            55,
            'course',
            10,
            150000,
            'IDR',
            'completed',
            'woocommerce',
            'ref-55',
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            9
        );
        $purchaseService->expects($this->once())->method('findByUserId')->with(55)->willReturn([$purchase]);

        $GLOBALS['mock_logged_in'] = true;
        $GLOBALS['mock_get_current_user_id'] = 55;

        $html = $this->buildDashboard(['purchase' => $purchaseService])->renderShortcode([]);
        $this->assertStringContainsString('ref-55', $html);
    }

    public function test_revoked_entitlement_is_displayed_correctly(): void
    {
        $purchaseService = $this->createMock(PurchaseService::class);
        $entitlementService = $this->createMock(EntitlementService::class);

        $purchase = new Purchase(
            55,
            'course',
            10,
            150000,
            'IDR',
            'refunded',
            'woocommerce',
            'ref-revoked',
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            9
        );
        $entitlement = new Entitlement(
            55,
            'course',
            10,
            'course_purchase',
            9,
            'revoked',
            new \DateTimeImmutable(),
            null,
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            1
        );

        $purchaseService->method('findByUserId')->with(55)->willReturn([$purchase]);
        $entitlementService->method('findByUserId')->with(55)->willReturn([$entitlement]);

        $GLOBALS['mock_logged_in'] = true;
        $GLOBALS['mock_get_current_user_id'] = 55;

        $html = $this->buildDashboard([
            'purchase' => $purchaseService,
            'entitlement' => $entitlementService,
        ])->renderShortcode([]);

        $this->assertStringContainsString('ref-revoked', $html);
        $this->assertStringContainsString('Revoked', $html);
    }

    public function test_dashboard_renders_empty_states_gracefully(): void
    {
        $GLOBALS['mock_logged_in'] = true;
        $GLOBALS['mock_get_current_user_id'] = 55;

        $html = $this->buildDashboard()->renderShortcode([]);
        $this->assertStringContainsString("don&#039;t have any courses yet", $html);
        $this->assertStringContainsString('<h1>Welcome back, Student</h1>', $html);
        $this->assertStringContainsString('aria-labelledby="wpa-tab-button-courses"', $html);
        $this->assertStringContainsString('class="wpa-btn wpa-btn-outline">Browse Courses</a>', $html);
        $this->assertStringContainsString("haven&#039;t completed any quizzes yet", $html);
        $this->assertStringContainsString('No certificates have been issued yet.', $html);
        $this->assertStringContainsString('No purchase history is available.', $html);
    }

    public function test_dashboard_error_state_suggests_a_next_action(): void
    {
        $enrollmentService = $this->createMock(EnrollmentService::class);
        $enrollmentService->method('getEnrollmentsForStudent')->willThrowException(new \RuntimeException('Database unavailable.'));

        $GLOBALS['mock_logged_in'] = true;
        $GLOBALS['mock_get_current_user_id'] = 55;

        $html = $this->buildDashboard(['enrollment' => $enrollmentService])->renderShortcode([]);

        $this->assertStringContainsString('We could not load your dashboard.', $html);
        $this->assertStringContainsString('Refresh the page and try again.', $html);
    }

    public function test_dynamic_content_is_escaped(): void
    {
        $enrollmentService = $this->createMock(EnrollmentService::class);
        $courseService = $this->createMock(CourseService::class);

        $enrollment = new Enrollment(55, 10, 'active', new \DateTimeImmutable(), new \DateTimeImmutable(), null, 1);
        $course = new Course(10, '<script>alert(1)</script>Safe Course', '', 1, false);

        $enrollmentService->method('getEnrollmentsForStudent')->with(55)->willReturn([$enrollment]);
        $courseService->method('getCoursesByIds')->with([10])->willReturn([$course]);

        $GLOBALS['mock_logged_in'] = true;
        $GLOBALS['mock_get_current_user_id'] = 55;

        $html = $this->buildDashboard([
            'enrollment' => $enrollmentService,
            'course' => $courseService,
        ])->renderShortcode([]);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;Safe Course', $html);
    }

    public function test_dashboard_uses_bulk_reads_preventing_n_plus_1(): void
    {
        $enrollmentService = $this->createMock(EnrollmentService::class);
        $courseService = $this->createMock(CourseService::class);
        $completionService = $this->createMock(CourseCompletionService::class);

        $e1 = new Enrollment(55, 10, 'active', new \DateTimeImmutable(), new \DateTimeImmutable(), null, 1);
        $e2 = new Enrollment(55, 11, 'active', new \DateTimeImmutable(), new \DateTimeImmutable(), null, 2);
        $c1 = new Course(10, 'One', '', 1, false);
        $c2 = new Course(11, 'Two', '', 1, false);

        $enrollmentService->expects($this->once())->method('getEnrollmentsForStudent')->with(55)->willReturn([$e1, $e2]);
        $courseService->expects($this->once())->method('getCoursesByIds')->with([10, 11])->willReturn([$c1, $c2]);
        $completionService->expects($this->once())->method('getCompletionsForCourses')->with(55, [10, 11])->willReturn([]);

        $GLOBALS['mock_logged_in'] = true;
        $GLOBALS['mock_get_current_user_id'] = 55;

        $html = $this->buildDashboard([
            'enrollment' => $enrollmentService,
            'course' => $courseService,
            'completion' => $completionService,
        ])->renderShortcode([]);

        $this->assertStringContainsString('One', $html);
        $this->assertStringContainsString('Two', $html);
    }
}
