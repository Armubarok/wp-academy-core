<?php
/**
 * REST API Unit Tests.
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\REST;

use PHPUnit\Framework\TestCase;
use WPAcademy\REST\CourseRestController;
use WPAcademy\REST\StudentRestController;
use WPAcademy\Application\Course\CourseService;
use WPAcademy\Application\Access\AccessManager;
use WPAcademy\Application\Enrollment\EnrollmentService;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Application\Completion\CourseCompletionService;
use WPAcademy\Application\Quiz\QuizService;
use WPAcademy\Application\Quiz\QuizAttemptService;
use WPAcademy\Application\Purchase\PurchaseService;
use WPAcademy\Application\Entitlement\EntitlementService;
use WPAcademy\Application\Certificate\CertificateService;
use WPAcademy\Domain\Course\Course;
use WPAcademy\Domain\Enrollment\Enrollment;
use WPAcademy\Domain\Purchase\Purchase;
use WPAcademy\Domain\Quiz\QuizAttempt;
use WPAcademy\Domain\Certificate\Certificate;

class RestApiTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($GLOBALS['mock_logged_in'], $GLOBALS['mock_get_current_user_id']);
        parent::tearDown();
    }

    private function buildStudentController(array $overrides = []): StudentRestController
    {
        return new StudentRestController(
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

    public function test_course_endpoint_requires_auth_for_item_details(): void
    {
        $courseService = $this->createMock(CourseService::class);
        $accessManager = $this->createMock(AccessManager::class);
        $controller = new CourseRestController($courseService, $accessManager);

        $request = new \WP_REST_Request('GET', '/academy/v1/courses/1');
        $request->set_param('id', 1);

        $GLOBALS['mock_logged_in'] = false;
        $guestResult = $controller->get_item_permissions_check($request);
        $this->assertInstanceOf(\WP_Error::class, $guestResult);
        $this->assertSame('rest_unauthorized', $guestResult->get_error_code());

        $GLOBALS['mock_logged_in'] = true;
        $GLOBALS['mock_get_current_user_id'] = 42;
        $accessManager->expects($this->once())
            ->method('canAccessCourse')
            ->with(42, 1)
            ->willReturn(false);

        $deniedResult = $controller->get_item_permissions_check($request);
        $this->assertInstanceOf(\WP_Error::class, $deniedResult);
        $this->assertSame('rest_forbidden', $deniedResult->get_error_code());
    }

    public function test_student_endpoints_require_auth(): void
    {
        $controller = $this->buildStudentController();
        $GLOBALS['mock_logged_in'] = false;

        $result = $controller->is_authenticated();
        $this->assertInstanceOf(\WP_Error::class, $result);
        $this->assertSame('rest_unauthorized', $result->get_error_code());
        $this->assertSame(401, $result->error_data['rest_unauthorized']['status']);
    }

    public function test_student_isolation_for_progress_and_quiz(): void
    {
        $quizAttemptService = $this->createMock(QuizAttemptService::class);
        $quizService = $this->createMock(QuizService::class);

        $submitted = new QuizAttempt(
            10,
            99,
            5,
            QuizAttempt::STATUS_SUBMITTED,
            85,
            true,
            new \DateTimeImmutable('2026-01-01 10:00:00'),
            new \DateTimeImmutable('2026-01-01 10:05:00')
        );

        $quizAttemptService->expects($this->once())
            ->method('findByUserId')
            ->with(99)
            ->willReturn([$submitted]);
        $quizService->expects($this->once())
            ->method('getQuizzesByIds')
            ->with([5])
            ->willReturn([]);

        $controller = $this->buildStudentController([
            'quizAttempt' => $quizAttemptService,
            'quiz' => $quizService,
        ]);

        $GLOBALS['mock_logged_in'] = true;
        $GLOBALS['mock_get_current_user_id'] = 99;
        $request = new \WP_REST_Request('GET', '/academy/v1/me/quizzes');
        $request->set_param('user_id', 1); // Attempted IDOR parameter must be ignored.

        $response = $controller->get_quizzes($request);
        $this->assertInstanceOf(\WP_REST_Response::class, $response);
        $this->assertCount(1, $response->data['items']);
        $this->assertSame(10, $response->data['items'][0]['id']);
    }

    public function test_student_isolation_for_certificates_and_purchases(): void
    {
        $purchaseService = $this->createMock(PurchaseService::class);
        $certificateService = $this->createMock(CertificateService::class);

        $purchase = new Purchase(
            77,
            'course',
            3,
            10000,
            'IDR',
            'completed',
            'woocommerce',
            'wc-12',
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            12
        );
        $cert = new Certificate(
            21,
            '123e4567-e89b-12d3-a456-426614174000',
            77,
            3,
            4,
            null,
            new \DateTimeImmutable()
        );

        $purchaseService->expects($this->once())->method('findByUserId')->with(77)->willReturn([$purchase]);
        $certificateService->expects($this->once())->method('findByUserId')->with(77)->willReturn([$cert]);

        $controller = $this->buildStudentController([
            'purchase' => $purchaseService,
            'certificate' => $certificateService,
        ]);

        $GLOBALS['mock_logged_in'] = true;
        $GLOBALS['mock_get_current_user_id'] = 77;

        $pResp = $controller->get_purchases(new \WP_REST_Request('GET', '/academy/v1/me/purchases'));
        $cResp = $controller->get_certificates(new \WP_REST_Request('GET', '/academy/v1/me/certificates'));

        $this->assertSame('wc-12', $pResp->data['items'][0]['provider_reference']);
        $this->assertSame('123e4567-e89b-12d3-a456-426614174000', $cResp->data['items'][0]['certificate_uuid']);
    }

    public function test_pagination_limits_are_enforced(): void
    {
        $courseService = $this->createMock(CourseService::class);
        $courseService->expects($this->once())
            ->method('listPublishedCourses')
            ->with(1, 100)
            ->willReturn([
                'items' => [],
                'total' => 0,
                'page' => 1,
                'per_page' => 100,
            ]);

        $controller = new CourseRestController($courseService, $this->createMock(AccessManager::class));
        $request = new \WP_REST_Request('GET', '/academy/v1/courses');
        $request->set_param('page', -5);
        $request->set_param('per_page', 999);

        $response = $controller->get_items($request);
        $this->assertInstanceOf(\WP_REST_Response::class, $response);
        $this->assertSame(100, $response->data['pagination']['per_page']);
        $this->assertSame(1, $response->data['pagination']['page']);
    }

    public function test_bulk_reads_prevent_n_plus_1(): void
    {
        $enrollmentService = $this->createMock(EnrollmentService::class);
        $courseService = $this->createMock(CourseService::class);
        $completionService = $this->createMock(CourseCompletionService::class);

        $e1 = new Enrollment(10, 101, 'active', new \DateTimeImmutable(), new \DateTimeImmutable(), null, 1);
        $e2 = new Enrollment(10, 102, 'active', new \DateTimeImmutable(), new \DateTimeImmutable(), null, 2);
        $c1 = new Course(101, 'Course A', 'Desc A', 1, false);
        $c2 = new Course(102, 'Course B', 'Desc B', 1, false);

        $enrollmentService->expects($this->once())->method('getEnrollmentsForStudent')->with(10)->willReturn([$e1, $e2]);
        $courseService->expects($this->once())->method('getCoursesByIds')->with([101, 102])->willReturn([$c1, $c2]);
        $completionService->expects($this->once())->method('getCompletionsForCourses')->with(10, [101, 102])->willReturn([]);

        $controller = $this->buildStudentController([
            'enrollment' => $enrollmentService,
            'course' => $courseService,
            'completion' => $completionService,
        ]);

        $GLOBALS['mock_logged_in'] = true;
        $GLOBALS['mock_get_current_user_id'] = 10;

        $response = $controller->get_courses(new \WP_REST_Request('GET', '/academy/v1/me/courses'));
        $this->assertCount(2, $response->data['items']);
    }

    public function test_response_schema_omits_internal_ids(): void
    {
        $purchaseService = $this->createMock(PurchaseService::class);
        $purchase = new Purchase(
            88,
            'course',
            12,
            50000,
            'IDR',
            'completed',
            'woocommerce',
            'ord-5',
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            5
        );
        $purchaseService->method('findByUserId')->with(88)->willReturn([$purchase]);

        $controller = $this->buildStudentController(['purchase' => $purchaseService]);
        $GLOBALS['mock_logged_in'] = true;
        $GLOBALS['mock_get_current_user_id'] = 88;

        $response = $controller->get_purchases(new \WP_REST_Request('GET', '/academy/v1/me/purchases'));
        $item = $response->data['items'][0];
        $this->assertIsArray($item);
        $this->assertArrayNotHasKey('user_id', $item);
        $this->assertArrayNotHasKey('created_at', $item);
    }
}
