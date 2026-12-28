<?php
/**
 * Student Dashboard (modern workspace + tabs + real lesson progress).
 *
 * @package WPAcademy\Application\Frontend
 */

declare(strict_types=1);

namespace WPAcademy\Application\Frontend;

use WPAcademy\Application\Access\AccessManager;
use WPAcademy\Application\Certificate\CertificateService;
use WPAcademy\Application\Completion\CourseCompletionService;
use WPAcademy\Application\Content\ContentStructureResolver;
use WPAcademy\Application\Course\CourseService;
use WPAcademy\Application\Enrollment\EnrollmentService;
use WPAcademy\Application\Entitlement\EntitlementService;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Application\Purchase\PurchaseService;
use WPAcademy\Application\Quiz\QuizAttemptService;
use WPAcademy\Application\Quiz\QuizService;

class StudentDashboard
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
    private ?AccessManager $accessManager;
    private ?ContentStructureResolver $structureResolver;

    public function __construct(
        EnrollmentService $enrollmentService,
        CourseService $courseService,
        ProgressService $progressService,
        CourseCompletionService $completionService,
        QuizService $quizService,
        QuizAttemptService $quizAttemptService,
        PurchaseService $purchaseService,
        EntitlementService $entitlementService,
        ?CertificateService $certificateService = null,
        ?AccessManager $accessManager = null,
        ?ContentStructureResolver $structureResolver = null
    ) {
        $this->enrollmentService = $enrollmentService;
        $this->courseService = $courseService;
        $this->progressService = $progressService;
        $this->completionService = $completionService;
        $this->quizService = $quizService;
        $this->quizAttemptService = $quizAttemptService;
        $this->purchaseService = $purchaseService;
        $this->entitlementService = $entitlementService;
        $this->certificateService = $certificateService;
        $this->accessManager = $accessManager;
        $this->structureResolver = $structureResolver;
    }

    public function init(): void
    {
        add_action('wp_enqueue_scripts', [$this, 'enqueueScripts']);
        add_shortcode('wp_academy_student_dashboard', [$this, 'renderShortcode']);
    }

    public function enqueueScripts(): void
    {
        wp_register_style('wp-academy-frontend', plugins_url('assets/css/frontend.css', dirname(__DIR__, 2)), [], '2.0.1');
        wp_register_script('wp-academy-frontend-checkout', plugins_url('assets/js/frontend-checkout.js', dirname(__DIR__, 2)), [], '2.0.1', true);
    }

    /**
     * @param array|string $atts WordPress passes an empty string when no attributes are supplied.
     */
    public function renderShortcode($atts = []): string
    {
        wp_enqueue_style('wp-academy-frontend');
        wp_enqueue_script('wp-academy-frontend-checkout');

        if (!is_user_logged_in()) {
            return '<div class="wpa-frontend-wrapper"><div class="wpa-alert wpa-alert-error">' . esc_html__('You must be logged in to view your dashboard.', 'wp-academy') . '</div></div>';
        }

        $userId = get_current_user_id();

        try {
            $enrollments = $this->enrollmentService->getEnrollmentsForStudent($userId);
            $courseIds = [];
            foreach ($enrollments as $enrollment) {
                $courseIds[] = $enrollment->getCourseId();
            }
            $courseIds = array_slice(array_values(array_unique($courseIds)), 0, 50);

            $courses = !empty($courseIds) ? $this->courseService->getCoursesByIds($courseIds) : [];
            $completions = !empty($courseIds) ? $this->completionService->getCompletionsForCourses($userId, $courseIds) : [];
            $attempts = $this->quizAttemptService->findByUserId($userId);
            $certificates = $this->certificateService !== null ? $this->certificateService->findByUserId($userId) : [];
            $purchases = $this->purchaseService->findByUserId($userId);

            $completedCourseIds = [];
            foreach ($completions as $completion) {
                $completedCourseIds[] = $completion->getCourseId();
            }

            $user = function_exists('get_userdata') ? get_userdata($userId) : false;
            $displayName = $user && !empty($user->display_name) ? (string) $user->display_name : __('Student', 'wp-academy');

            $html = '<div class="wpa-frontend-wrapper">';
            $html .= '<section class="wpa-student-dashboard" data-wpa-tabs>';

            $html .= '<div class="wpa-student-hero">';
            $html .= '<div>';
            $html .= '<h1>' . esc_html(sprintf(__('Welcome back, %s', 'wp-academy'), $displayName)) . '</h1>';
            $html .= '<p>' . esc_html__('Track your courses, quiz results, certificates, and order history.', 'wp-academy') . '</p>';
            $html .= '</div>';
            $html .= '<a href="' . esc_url(home_url('/courses/')) . '" class="wpa-btn wpa-btn-outline">' . esc_html__('Browse Courses', 'wp-academy') . '</a>';
            $html .= '</div>';

            $html .= '<div class="wpa-stats-row" role="group" aria-label="' . esc_attr__('Learning summary', 'wp-academy') . '">';
            $html .= '<div class="wpa-stat-card"><div class="wpa-stat-label">' . esc_html__('Enrolled Courses', 'wp-academy') . '</div><div class="wpa-stat-value">' . esc_html((string) count($courseIds)) . '</div></div>';
            $html .= '<div class="wpa-stat-card"><div class="wpa-stat-label">' . esc_html__('Completed', 'wp-academy') . '</div><div class="wpa-stat-value">' . esc_html((string) count(array_unique($completedCourseIds))) . '</div></div>';
            $html .= '<div class="wpa-stat-card"><div class="wpa-stat-label">' . esc_html__('Certificates', 'wp-academy') . '</div><div class="wpa-stat-value">' . esc_html((string) count($certificates)) . '</div></div>';
            $html .= '<div class="wpa-stat-card"><div class="wpa-stat-label">' . esc_html__('Orders', 'wp-academy') . '</div><div class="wpa-stat-value">' . esc_html((string) count($purchases)) . '</div></div>';
            $html .= '</div>';

            $html .= '<div class="wpa-tabs-bar" role="tablist" aria-label="' . esc_attr__('Dashboard sections', 'wp-academy') . '">';
            $html .= '<button id="wpa-tab-button-courses" type="button" role="tab" class="wpa-tab-btn is-active" tabindex="0" aria-selected="true" aria-controls="wpa-tab-courses">' . esc_html__('My Courses', 'wp-academy') . '</button>';
            $html .= '<button id="wpa-tab-button-quizzes" type="button" role="tab" class="wpa-tab-btn" tabindex="-1" aria-selected="false" aria-controls="wpa-tab-quizzes">' . esc_html__('Quiz Results', 'wp-academy') . '</button>';
            $html .= '<button id="wpa-tab-button-certs" type="button" role="tab" class="wpa-tab-btn" tabindex="-1" aria-selected="false" aria-controls="wpa-tab-certs">' . esc_html__('My Certificates', 'wp-academy') . '</button>';
            $html .= '<button id="wpa-tab-button-purchases" type="button" role="tab" class="wpa-tab-btn" tabindex="-1" aria-selected="false" aria-controls="wpa-tab-purchases">' . esc_html__('Purchase History', 'wp-academy') . '</button>';
            $html .= '</div>';

            $html .= '<div id="wpa-tab-courses" role="tabpanel" aria-labelledby="wpa-tab-button-courses">' . $this->renderMyCourses($userId, $courseIds, $courses, $completedCourseIds) . '</div>';
            $html .= '<div id="wpa-tab-quizzes" role="tabpanel" aria-labelledby="wpa-tab-button-quizzes" hidden>' . $this->renderQuizResults($attempts) . '</div>';
            $html .= '<div id="wpa-tab-certs" role="tabpanel" aria-labelledby="wpa-tab-button-certs" hidden>' . $this->renderCertificates($certificates) . '</div>';
            $html .= '<div id="wpa-tab-purchases" role="tabpanel" aria-labelledby="wpa-tab-button-purchases" hidden>' . $this->renderPurchaseHistory($userId, $purchases) . '</div>';

            $html .= '</section>';
            $html .= '</div>';

            return $html;
        } catch (\Throwable $e) {
            error_log('WPAcademy StudentDashboard error: ' . $e->getMessage());
            return '<div class="wpa-alert wpa-alert-error">' . esc_html__('We could not load your dashboard. Refresh the page and try again.', 'wp-academy') . '</div>';
        }
    }

    private function calculateCoursePercent(int $userId, int $courseId, bool $isCompleted): int
    {
        if ($isCompleted) {
            return 100;
        }
        if ($this->structureResolver === null) {
            return 0;
        }

        try {
            $sections = $this->structureResolver->getSectionsForCourse($courseId);
            $sectionIds = array_map(static fn ($s) => (int) $s->getId(), $sections);
            if (empty($sectionIds)) {
                return 0;
            }
            $lessonsBySec = $this->structureResolver->getLessonsForSections($sectionIds);
            $allLessonIds = [];
            foreach ($lessonsBySec as $ids) {
                $allLessonIds = array_merge($allLessonIds, $ids);
            }
            $allLessonIds = array_values(array_unique($allLessonIds));
            if (empty($allLessonIds)) {
                return 0;
            }

            $records = $this->progressService->getProgressForLessons($userId, $allLessonIds);
            $sum = 0;
            foreach ($records as $rec) {
                $sum += max(0, min(100, $rec->getProgressPercent()));
            }
            return (int) round($sum / count($allLessonIds));
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * @param int[] $courseIds
     * @param array $courses
     * @param int[] $completedCourseIds
     */
    private function renderMyCourses(int $userId, array $courseIds, array $courses, array $completedCourseIds): string
    {
        $html = '<section class="wpa-dashboard-courses">';
        $html .= '<h2>' . esc_html__('My Courses', 'wp-academy') . '</h2>';

        if (empty($courseIds)) {
            $html .= '<div class="wpa-notice">' . esc_html__('You don\'t have any courses yet.', 'wp-academy') . '</div>';
            $html .= '<a href="' . esc_url(home_url('/courses/')) . '" class="wpa-btn wpa-btn-outline">' . esc_html__('Browse Courses', 'wp-academy') . '</a>';
            $html .= '</section>';
            return $html;
        }

        $courseMap = [];
        foreach ($courses as $course) {
            $courseMap[$course->getId()] = $course;
        }

        $html .= '<div class="wpa-course-grid">';
        foreach ($courseIds as $courseId) {
            if (!isset($courseMap[$courseId])) {
                continue;
            }

            $course = $courseMap[$courseId];
            $isCompleted = in_array($courseId, $completedCourseIds, true);
            $status = $isCompleted ? esc_html__('Completed', 'wp-academy') : esc_html__('In Progress', 'wp-academy');
            $progressPercent = $this->calculateCoursePercent($userId, $courseId, $isCompleted);
            $thumbUrl = get_the_post_thumbnail_url($courseId, 'medium');
            $courseUrl = FrontendPagesController::getLearnUrl($courseId);

            $html .= '<div class="wpa-course-card">';
            if ($thumbUrl) {
                $html .= '<img class="wpa-course-card-image" src="' . esc_url($thumbUrl) . '" alt="' . esc_attr($course->getTitle()) . '" width="480" height="270">';
            } else {
                $html .= '<div class="wpa-course-card-image wpa-course-card-thumb-fallback" aria-hidden="true">' . esc_html__('No image', 'wp-academy') . '</div>';
            }
            $html .= '<div class="wpa-course-card-content">';
            $html .= '<h3 class="wpa-course-card-title"><a href="' . esc_url($courseUrl) . '">' . esc_html($course->getTitle()) . '</a></h3>';
            $html .= '<div class="wpa-progress-wrapper">';
            $html .= '<div class="wpa-progress-text"><span>' . $status . '</span><span>' . $progressPercent . '%</span></div>';
            $html .= '<div class="wpa-progress-bar"><div class="wpa-progress-fill" style="width: ' . $progressPercent . '%;"></div></div>';
            $html .= '</div>';
            $html .= '<div class="wpa-course-card-meta">';
            if ($isCompleted) {
                $html .= '<a href="' . esc_url($courseUrl) . '" class="wpa-btn wpa-btn-outline wpa-btn-block">' . esc_html__('Review Course', 'wp-academy') . '</a>';
            } else {
                $html .= '<a href="' . esc_url($courseUrl) . '" class="wpa-btn wpa-btn-block">' . esc_html__('Continue Learning', 'wp-academy') . '</a>';
            }
            $html .= '</div></div></div>';
        }
        $html .= '</div></section>';
        return $html;
    }

    /**
     * @param array $attempts
     */
    private function renderQuizResults(array $attempts): string
    {
        $html = '<section class="wpa-dashboard-quiz-results">';
        $html .= '<h2>' . esc_html__('Quiz Results', 'wp-academy') . '</h2>';

        $submittedAttempts = [];
        $quizIds = [];
        foreach ($attempts as $attempt) {
            if ($attempt->isSubmitted()) {
                $submittedAttempts[] = $attempt;
                $quizIds[] = $attempt->getQuizId();
            }
        }
        $quizIds = array_unique($quizIds);

        if (empty($submittedAttempts)) {
            $html .= '<div class="wpa-notice">' . esc_html__('You haven\'t completed any quizzes yet.', 'wp-academy') . '</div>';
            $html .= '<a href="' . esc_url(home_url('/courses/')) . '" class="wpa-btn wpa-btn-outline">' . esc_html__('Browse Courses', 'wp-academy') . '</a>';
            $html .= '</section>';
            return $html;
        }

        usort($submittedAttempts, static fn ($a, $b) => $b->getSubmittedAt() <=> $a->getSubmittedAt());
        $submittedAttempts = array_slice($submittedAttempts, 0, 20);

        $quizzes = $this->quizService->getQuizzesByIds($quizIds);
        $quizMap = [];
        foreach ($quizzes as $quiz) {
            $quizMap[$quiz->getId()] = $quiz;
        }

        $html .= '<div class="wpa-table-wrap"><p class="wpa-table-scroll-hint">' . esc_html__('Scroll horizontally to view all columns.', 'wp-academy') . '</p><table class="wpa-table">';
        $html .= '<thead><tr><th>' . esc_html__('Quiz', 'wp-academy') . '</th><th>' . esc_html__('Score', 'wp-academy') . '</th><th>' . esc_html__('Status', 'wp-academy') . '</th><th>' . esc_html__('Date', 'wp-academy') . '</th></tr></thead><tbody>';

        foreach ($submittedAttempts as $attempt) {
            $qId = $attempt->getQuizId();
            $realTitle = function_exists('get_the_title') ? get_the_title($qId) : '';
            $quizTitle = $realTitle !== '' ? $realTitle : (isset($quizMap[$qId]) ? sprintf(__('Quiz #%d', 'wp-academy'), $qId) : __('Unknown Quiz', 'wp-academy'));
            $pillClass = $attempt->isPassed() ? 'wpa-pill-ok' : 'wpa-status-revoked';
            $status = $attempt->isPassed() ? esc_html__('Passed', 'wp-academy') : esc_html__('Failed', 'wp-academy');
            $date = $attempt->getSubmittedAt() ? $attempt->getSubmittedAt()->format('Y-m-d H:i') : '';

            $html .= '<tr>';
            $html .= '<td>' . esc_html($quizTitle) . '</td>';
            $html .= '<td><strong>' . esc_html((string) $attempt->getScorePercent()) . '%</strong></td>';
            $html .= '<td><span class="wpa-pill ' . esc_attr($pillClass) . '">' . $status . '</span></td>';
            $html .= '<td>' . esc_html($date) . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div></section>';
        return $html;
    }

    /**
     * @param array $certificates
     */
    private function renderCertificates(array $certificates): string
    {
        $html = '<section class="wpa-dashboard-certificates">';
        $html .= '<h2>' . esc_html__('My Certificates', 'wp-academy') . '</h2>';

        if ($this->certificateService === null) {
            $html .= '<div class="wpa-notice">' . esc_html__('Certificate system is not active. Contact the site administrator for details.', 'wp-academy') . '</div>';
            $html .= '</section>';
            return $html;
        }

        if (empty($certificates)) {
            $html .= '<div class="wpa-notice">' . esc_html__('No certificates have been issued yet.', 'wp-academy') . '</div>';
            $html .= '<a href="' . esc_url(home_url('/courses/')) . '" class="wpa-btn wpa-btn-outline">' . esc_html__('Browse Courses', 'wp-academy') . '</a>';
            $html .= '</section>';
            return $html;
        }

        $courseIds = [];
        foreach ($certificates as $cert) {
            $courseIds[] = $cert->getCourseId();
        }
        $courses = $this->courseService->getCoursesByIds(array_unique($courseIds));
        $courseMap = [];
        foreach ($courses as $c) {
            $courseMap[$c->getId()] = $c;
        }

        $html .= '<div class="wpa-table-wrap"><p class="wpa-table-scroll-hint">' . esc_html__('Scroll horizontally to view all columns.', 'wp-academy') . '</p><table class="wpa-table">';
        $html .= '<thead><tr><th>' . esc_html__('Course', 'wp-academy') . '</th><th>' . esc_html__('Issue Date', 'wp-academy') . '</th><th>' . esc_html__('Actions', 'wp-academy') . '</th></tr></thead><tbody>';

        foreach ($certificates as $cert) {
            $courseTitle = isset($courseMap[$cert->getCourseId()]) ? $courseMap[$cert->getCourseId()]->getTitle() : __('Unknown Course', 'wp-academy');
            $date = $cert->getIssuedAt()->format('Y-m-d');
            $downloadUrl = admin_url('admin-ajax.php?action=wpa_download_certificate&uuid=' . urlencode($cert->getCertificateUuid()));
            $verifyUrl = home_url('/certificate/verify/' . $cert->getCertificateUuid());

            $html .= '<tr>';
            $html .= '<td>' . esc_html($courseTitle) . '</td>';
            $html .= '<td>' . esc_html($date) . '</td>';
            $html .= '<td class="wpa-btn-row" style="margin-top:0;">';
            $html .= '<a href="' . esc_url($downloadUrl) . '" target="_blank" rel="noopener noreferrer" class="wpa-btn">' . esc_html__('Download PDF', 'wp-academy') . '</a>';
            $html .= '<a href="' . esc_url($verifyUrl) . '" target="_blank" rel="noopener noreferrer" class="wpa-btn wpa-btn-outline">' . esc_html__('Verify', 'wp-academy') . '</a>';
            $html .= '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div></section>';
        return $html;
    }

    /**
     * @param array $purchases
     */
    private function renderPurchaseHistory(int $userId, array $purchases): string
    {
        $html = '<section class="wpa-dashboard-purchases">';
        $html .= '<h2>' . esc_html__('Purchase History', 'wp-academy') . '</h2>';

        if (empty($purchases)) {
            $html .= '<div class="wpa-notice">' . esc_html__('No purchase history is available.', 'wp-academy') . '</div>';
            $html .= '<a href="' . esc_url(home_url('/courses/')) . '" class="wpa-btn wpa-btn-outline">' . esc_html__('Browse Courses', 'wp-academy') . '</a>';
            $html .= '</section>';
            return $html;
        }

        $purchases = array_slice($purchases, 0, 50);

        $entitlements = $this->entitlementService->findByUserId($userId);
        $entitlementMap = [];
        foreach ($entitlements as $ent) {
            if (in_array($ent->getSource(), ['course_purchase', 'lesson_purchase', 'purchase'], true) && $ent->getPurchaseId() !== null) {
                $entitlementMap[$ent->getPurchaseId()] = $ent;
            }
        }

        $courseIds = [];
        foreach ($purchases as $p) {
            if ($p->getProductType() === 'course') {
                $courseIds[] = $p->getProductId();
            }
        }
        $courses = !empty($courseIds) ? $this->courseService->getCoursesByIds(array_unique($courseIds)) : [];
        $courseMap = [];
        foreach ($courses as $c) {
            $courseMap[$c->getId()] = $c;
        }

        $html .= '<div class="wpa-table-wrap"><p class="wpa-table-scroll-hint">' . esc_html__('Scroll horizontally to view all columns.', 'wp-academy') . '</p><table class="wpa-table">';
        $html .= '<thead><tr><th>' . esc_html__('Item', 'wp-academy') . '</th><th>' . esc_html__('Amount', 'wp-academy') . '</th><th>' . esc_html__('Provider', 'wp-academy') . '</th><th>' . esc_html__('Reference', 'wp-academy') . '</th><th>' . esc_html__('Date', 'wp-academy') . '</th><th>' . esc_html__('Access', 'wp-academy') . '</th></tr></thead><tbody>';

        foreach ($purchases as $p) {
            $itemName = __('Unknown Item', 'wp-academy');
            if ($p->getProductType() === 'course' && isset($courseMap[$p->getProductId()])) {
                $itemName = $courseMap[$p->getProductId()]->getTitle();
            } elseif ($p->getProductType() === 'lesson' && function_exists('get_the_title')) {
                $lessonTitle = get_the_title($p->getProductId());
                if ($lessonTitle !== '') {
                    $itemName = $lessonTitle;
                }
            }

            $entitlement = $entitlementMap[$p->getId()] ?? null;
            $accessStatus = $entitlement ? $entitlement->getStatus() : 'none';
            if ($accessStatus === 'active') {
                $accessText = esc_html__('Active', 'wp-academy');
                $accessClass = 'wpa-status-active';
            } elseif ($accessStatus === 'revoked') {
                $accessText = esc_html__('Revoked', 'wp-academy');
                $accessClass = 'wpa-status-revoked';
            } elseif ($accessStatus === 'suspended') {
                $accessText = esc_html__('Suspended', 'wp-academy');
                $accessClass = 'wpa-status-suspended';
            } else {
                $accessText = esc_html__('No Access', 'wp-academy');
                $accessClass = 'wpa-status-none';
            }

            $amountFormatted = $p->getCurrency() . ' ' . number_format($p->getAmountMinorUnits() / 100, 2);
            $html .= '<tr>';
            $html .= '<td>' . esc_html($itemName) . '</td>';
            $html .= '<td><strong>' . esc_html($amountFormatted) . '</strong></td>';
            $html .= '<td>' . esc_html(ucfirst($p->getProvider())) . '</td>';
            $html .= '<td><code>' . esc_html($p->getProviderReference() ?: 'N/A') . '</code></td>';
            $html .= '<td>' . esc_html($p->getCreatedAt()->format('Y-m-d')) . '</td>';
            $html .= '<td><span class="wpa-pill ' . esc_attr($accessClass) . '">' . $accessText . '</span></td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></div></section>';
        return $html;
    }
}
