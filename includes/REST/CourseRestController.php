<?php
/**
 * Course REST Controller.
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
use WPAcademy\Application\Access\AccessManager;

class CourseRestController extends WP_REST_Controller
{
    private CourseService $courseService;
    private AccessManager $accessManager;

    public function __construct(CourseService $courseService, AccessManager $accessManager)
    {
        $this->namespace = 'academy/v1';
        $this->rest_base = 'courses';
        $this->courseService = $courseService;
        $this->accessManager = $accessManager;
    }

    public function register_routes(): void
    {
        register_rest_route($this->namespace, '/' . $this->rest_base, [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [$this, 'get_items'],
                'permission_callback' => '__return_true', // Publicly readable list of published courses
                'args'                => $this->get_collection_params(),
            ],
        ]);

        register_rest_route($this->namespace, '/' . $this->rest_base . '/(?P<id>[\d]+)', [
            [
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => [$this, 'get_item'],
                'permission_callback' => [$this, 'get_item_permissions_check'],
                'args'                => [
                    'id' => [
                        'validate_callback' => function($param, $request, $key) {
                            return is_numeric($param);
                        }
                    ],
                ],
            ],
        ]);
    }

    public function get_items($request)
    {
        $page = max(1, (int) $request->get_param('page'));
        $rawPerPage = (int) $request->get_param('per_page');
        $perPage = $rawPerPage > 0 ? min(100, $rawPerPage) : 20;

        try {
            $result = $this->courseService->listPublishedCourses($page, $perPage);
            $items = [];
            foreach ($result['items'] as $course) {
                $items[] = [
                    'id'                  => $course->getId(),
                    'title'               => $course->getTitle(),
                    'description'         => wp_kses_post($course->getContent()),
                    'certificate_enabled' => $course->isCertificateEnabled(),
                ];
            }

            $response = new WP_REST_Response([
                'items'      => $items,
                'pagination' => [
                    'page'     => $result['page'],
                    'per_page' => $result['per_page'],
                    'total'    => $result['total'],
                ],
            ], 200);
            $response->header('X-WP-Total', (string) $result['total']);
            $response->header('X-WP-TotalPages', (string) (int) ceil($result['total'] / $result['per_page']));

            return $response;
        } catch (\Throwable $e) {
            error_log('WPAcademy CourseRestController::get_items error: ' . $e->getMessage());
            return new WP_Error('rest_error', esc_html__('Internal Server Error.'), ['status' => 500]);
        }
    }

    public function get_item_permissions_check($request)
    {
        // We only allow authenticated students to view the actual detail if access is required.
        // Depending on PRD, course details might be public. We assume access is required for full details.
        if (!is_user_logged_in()) {
            return new WP_Error('rest_unauthorized', esc_html__('You must be logged in to view course details.'), ['status' => 401]);
        }
        
        $courseId = (int) $request->get_param('id');
        $userId = get_current_user_id();
        
        $canAccess = $this->accessManager->canAccessCourse($userId, $courseId);
        if (!$canAccess) {
            return new WP_Error('rest_forbidden', esc_html__('You do not have access to this course.'), ['status' => 403]);
        }
        
        return true;
    }

    public function get_item($request)
    {
        $courseId = (int) $request->get_param('id');

        try {
            $course = $this->courseService->getCourse($courseId);
            
            // Map Domain to DTO
            $data = [
                'id'          => $course->getId(),
                'title'       => $course->getTitle(),
                'description' => wp_kses_post($course->getContent()),
            ];

            return rest_ensure_response($data);
        } catch (\Throwable $e) {
            return new WP_Error('rest_not_found', esc_html__('Course not found.'), ['status' => 404]);
        }
    }
}
