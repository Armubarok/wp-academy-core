<?php
/**
 * Student REST Controller.
 *
 * @package WPAcademy\REST
 */

declare(strict_types=1);

namespace WPAcademy\REST;

use WP_REST_Controller;
use WP_REST_Server;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

use WPAcademy\Application\Course\CourseService;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Application\Enrollment\EnrollmentService;
use WPAcademy\Application\Completion\CourseCompletionService;
use WPAcademy\Application\Quiz\QuizService;
use WPAcademy\Application\Quiz\QuizAttemptService;
use WPAcademy\Application\Purchase\PurchaseService;
use WPAcademy\Application\Entitlement\EntitlementService;
use WPAcademy\Application\Certificate\CertificateService;

class StudentRestController extends WP_REST_Controller
{
    private EnrollmentService $enrollmentService;
    private CourseService $courseService;
    private ProgressService $progressService;
    private CourseCompletionService $completionService;
    private QuizService $quizService;
    private QuizAttemptService $quizAttemptService;
    private PurchaseService $purchaseService;
    private EntitlementService $entitlementService;
    private ?CertificateService $certificateService;

    public function __construct(
        EnrollmentService $enrollmentService,
        CourseService $courseService,
        ProgressService $progressService,
        CourseCompletionService $completionService,
        QuizService $quizService,
        QuizAttemptService $quizAttemptService,
        PurchaseService $purchaseService,
        EntitlementService $entitlementService,
        ?CertificateService $certificateService = null
    ) {
        $this->namespace = 'academy/v1';
        $this->rest_base = 'me';
        $this->enrollmentService = $enrollmentService;
        $this->courseService = $courseService;
        $this->progressService = $progressService;
        $this->completionService = $completionService;
        $this->quizService = $quizService;
        $this->quizAttemptService = $quizAttemptService;
        $this->purchaseService = $purchaseService;
        $this->entitlementService = $entitlementService;
        $this->certificateService = $certificateService;
    }

    public function register_routes(): void
    {
        $endpoints = [
            'courses'      => 'get_courses',
            'quizzes'      => 'get_quizzes',
            'certificates' => 'get_certificates',
            'purchases'    => 'get_purchases',
            'entitlements' => 'get_entitlements',
        ];

        foreach ($endpoints as $route => $callback) {
            register_rest_route($this->namespace, '/' . $this->rest_base . '/' . $route, [
                [
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => [$this, $callback],
                    'permission_callback' => [$this, 'is_authenticated'],
                    'args'                => $this->get_collection_params(),
                ],
            ]);
        }
    }

    public function is_authenticated()
    {
        if (!is_user_logged_in()) {
            return new WP_Error('rest_unauthorized', esc_html__('Authentication required.'), ['status' => 401]);
        }
        return true;
    }

    /**
     * Get Pagination Parameters
     */
    private function getPaginationParams(WP_REST_Request $request): array
    {
        $page = (int) $request->get_param('page');
        $perPage = (int) $request->get_param('per_page');

        if ($page < 1) $page = 1;
        if ($perPage < 1) $perPage = 20;
        if ($perPage > 100) $perPage = 100;

        return [$page, $perPage];
    }

    public function get_courses(WP_REST_Request $request)
    {
        $userId = get_current_user_id();
        [$page, $perPage] = $this->getPaginationParams($request);
        
        try {
            $enrollments = $this->enrollmentService->getEnrollmentsForStudent($userId);
            
            $courseIds = [];
            foreach ($enrollments as $enrollment) {
                $courseIds[] = $enrollment->getCourseId();
            }
            $courseIds = array_unique($courseIds);

            // Manual pagination for now
            $total = count($courseIds);
            $courseIds = array_slice($courseIds, ($page - 1) * $perPage, $perPage);

            $courses = $this->courseService->getCoursesByIds($courseIds);
            $completions = $this->completionService->getCompletionsForCourses($userId, $courseIds);

            $completedCourseIds = [];
            foreach ($completions as $completion) {
                $completedCourseIds[] = $completion->getCourseId();
            }

            $data = [];
            foreach ($courses as $course) {
                $data[] = [
                    'id'     => $course->getId(),
                    'title'  => $course->getTitle(),
                    'status' => in_array($course->getId(), $completedCourseIds, true) ? 'completed' : 'in_progress',
                ];
            }

            $response = rest_ensure_response([
                'items' => $data,
                'pagination' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                ]
            ]);
            
            return $response;
        } catch (\Throwable $e) {
            return new WP_Error('rest_error', esc_html__('Internal Server Error.'), ['status' => 500]);
        }
    }

    public function get_quizzes(WP_REST_Request $request)
    {
        $userId = get_current_user_id();
        [$page, $perPage] = $this->getPaginationParams($request);

        try {
            $attempts = $this->quizAttemptService->findByUserId($userId);
            
            $submittedAttempts = [];
            $quizIds = [];
            foreach ($attempts as $attempt) {
                if ($attempt->isSubmitted()) {
                    $submittedAttempts[] = $attempt;
                    $quizIds[] = $attempt->getQuizId();
                }
            }
            $quizIds = array_unique($quizIds);

            // Sort by submitted DESC
            usort($submittedAttempts, function($a, $b) {
                return $b->getSubmittedAt() <=> $a->getSubmittedAt();
            });

            $total = count($submittedAttempts);
            $submittedAttempts = array_slice($submittedAttempts, ($page - 1) * $perPage, $perPage);

            $quizzes = $this->quizService->getQuizzesByIds($quizIds);
            $quizMap = [];
            foreach ($quizzes as $q) {
                $quizMap[$q->getId()] = $q;
            }

            $data = [];
            foreach ($submittedAttempts as $attempt) {
                $qId = $attempt->getQuizId();
                $data[] = [
                    'id'            => $attempt->getId(),
                    'quiz_id'       => $qId,
                    'score_percent' => $attempt->getScorePercent(),
                    'is_passed'     => $attempt->isPassed(),
                    'submitted_at'  => $attempt->getSubmittedAt() ? $attempt->getSubmittedAt()->format(\DateTimeInterface::ATOM) : null,
                ];
            }

            return rest_ensure_response([
                'items' => $data,
                'pagination' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                ]
            ]);
        } catch (\Throwable $e) {
            return new WP_Error('rest_error', esc_html__('Internal Server Error.'), ['status' => 500]);
        }
    }

    public function get_certificates(WP_REST_Request $request)
    {
        $userId = get_current_user_id();
        [$page, $perPage] = $this->getPaginationParams($request);

        if ($this->certificateService === null) {
            return new WP_Error('rest_disabled', esc_html__('Certificates not enabled.'), ['status' => 404]);
        }

        try {
            $certificates = $this->certificateService->findByUserId($userId);

            $total = count($certificates);
            $certificates = array_slice($certificates, ($page - 1) * $perPage, $perPage);

            $data = [];
            foreach ($certificates as $cert) {
                $data[] = [
                    'id'               => $cert->getId(),
                    'course_id'        => $cert->getCourseId(),
                    'certificate_uuid' => $cert->getCertificateUuid(),
                    'issued_at'        => $cert->getIssuedAt()->format(\DateTimeInterface::ATOM),
                ];
            }

            return rest_ensure_response([
                'items' => $data,
                'pagination' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                ]
            ]);
        } catch (\Throwable $e) {
            return new WP_Error('rest_error', esc_html__('Internal Server Error.'), ['status' => 500]);
        }
    }

    public function get_purchases(WP_REST_Request $request)
    {
        $userId = get_current_user_id();
        [$page, $perPage] = $this->getPaginationParams($request);

        try {
            $purchases = $this->purchaseService->findByUserId($userId);

            $total = count($purchases);
            $purchases = array_slice($purchases, ($page - 1) * $perPage, $perPage);

            $data = [];
            foreach ($purchases as $p) {
                $data[] = [
                    'id'                 => $p->getId(),
                    'product_type'       => $p->getProductType(),
                    'product_id'         => $p->getProductId(),
                    'status'             => $p->getStatus(),
                    'provider'           => $p->getProvider(),
                    'provider_reference' => $p->getProviderReference(),
                ];
            }

            return rest_ensure_response([
                'items' => $data,
                'pagination' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                ]
            ]);
        } catch (\Throwable $e) {
            return new WP_Error('rest_error', esc_html__('Internal Server Error.'), ['status' => 500]);
        }
    }

    public function get_entitlements(WP_REST_Request $request)
    {
        $userId = get_current_user_id();
        [$page, $perPage] = $this->getPaginationParams($request);

        try {
            $entitlements = $this->entitlementService->findByUserId($userId);

            $total = count($entitlements);
            $entitlements = array_slice($entitlements, ($page - 1) * $perPage, $perPage);

            $data = [];
            foreach ($entitlements as $e) {
                $data[] = [
                    'id'            => $e->getId(),
                    'resource_type' => $e->getResourceType(),
                    'resource_id'   => $e->getResourceId(),
                    'source'        => $e->getSource(),
                    'source_id'     => $e->getPurchaseId(),
                    'status'        => $e->getStatus(),
                    'granted_at'    => $e->getGrantedAt()->format(\DateTimeInterface::ATOM),
                    'expires_at'    => $e->getExpiresAt() ? $e->getExpiresAt()->format(\DateTimeInterface::ATOM) : null,
                ];
            }

            return rest_ensure_response([
                'items' => $data,
                'pagination' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                ]
            ]);
        } catch (\Throwable $e) {
            return new WP_Error('rest_error', esc_html__('Internal Server Error.'), ['status' => 500]);
        }
    }
}
