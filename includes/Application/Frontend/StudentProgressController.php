<?php
/**
 * Student Progress Controller.
 *
 * @package WPAcademy\Application\Frontend
 */

declare(strict_types=1);

namespace WPAcademy\Application\Frontend;

use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Application\Access\AccessManager;
use WPAcademy\Application\Completion\CourseCompletionService;
use WPAcademy\Application\Content\ContentStructureResolver;

class StudentProgressController
{
    private ProgressService $progressService;
    private AccessManager $accessManager;
    private CourseCompletionService $completionService;
    private ContentStructureResolver $structureResolver;

    public function __construct(
        ProgressService $progressService,
        AccessManager $accessManager,
        CourseCompletionService $completionService,
        ContentStructureResolver $structureResolver
    ) {
        $this->progressService = $progressService;
        $this->accessManager = $accessManager;
        $this->completionService = $completionService;
        $this->structureResolver = $structureResolver;
    }

    public function init(): void
    {
        add_action('wp_ajax_wp_academy_update_progress', [$this, 'handleUpdateProgress']);
        // Intentionally omitting nopriv to reject logged-out users at the routing layer.
    }

    public function handleUpdateProgress(): void
    {
        // 1. Verify Authentication
        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => 'Unauthenticated.'], 401);
        }

        // 2. Verify Method
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            wp_send_json_error(['message' => 'Method not allowed.'], 405);
        }

        // 3. Verify Nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wp_academy_progress_mutation')) {
            wp_send_json_error(['message' => 'Invalid or missing nonce.'], 403);
        }

        // 4. Normalize Input (reject negative numbers rather than coercing via absint)
        $lessonId = isset($_POST['lesson_id']) ? absint($_POST['lesson_id']) : 0;
        $rawPercent = isset($_POST['percent']) ? wp_unslash($_POST['percent']) : null;

        if ($lessonId <= 0) {
            wp_send_json_error(['message' => 'Invalid lesson ID.'], 400);
        }

        if ($rawPercent === null || !is_numeric($rawPercent)) {
            wp_send_json_error(['message' => 'Progress out of range.'], 400);
        }

        $percent = (int) $rawPercent;
        if ($percent < 0 || $percent > 100) {
            wp_send_json_error(['message' => 'Progress out of range.'], 400);
        }

        $userId = get_current_user_id();

        // 5. Authorize via AccessManager
        if (!$this->accessManager->canAccessLesson($userId, $lessonId)) {
            wp_send_json_error(['message' => 'ACCESS DENIED. You do not have access to this lesson.'], 403);
        }

        try {
            // 6. Mutate Progress via Service Boundary
            $progress = $this->progressService->updateProgress($userId, $lessonId, $percent);

            // 7. Evaluate Course Completion
            $courseId = $this->structureResolver->resolveCourseForLesson($lessonId);
            $completion = ($courseId !== null && $courseId > 0)
                ? $this->completionService->evaluateCourseCompletion($userId, $courseId)
                : null;

            $responseData = [
                'progress' => $progress->getProgressPercent(),
                'course_completed' => $completion !== null
            ];
        } catch (\Exception $e) {
            error_log('WPAcademy StudentProgressController error: ' . $e->getMessage());
            wp_send_json_error(['message' => 'Failed to update progress.'], 500);
            return;
        }

        wp_send_json_success($responseData);
    }
}
