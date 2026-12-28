<?php
/**
 * Dashboard Admin Controller.
 *
 * @package WPAcademy\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Application\Admin;

use WPAcademy\Application\Completion\CourseCompletionService;
use WPAcademy\Application\Enrollment\EnrollmentService;
use WPAcademy\Application\Purchase\PurchaseService;
use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;
use WPAcademy\Content\QuizPostType;

class DashboardAdmin
{
    private EnrollmentService $enrollmentService;
    private PurchaseService $purchaseService;
    private CourseCompletionService $completionService;

    public function __construct(
        EnrollmentService $enrollmentService,
        PurchaseService $purchaseService,
        CourseCompletionService $completionService
    ) {
        $this->enrollmentService = $enrollmentService;
        $this->purchaseService = $purchaseService;
        $this->completionService = $completionService;
    }

    /**
     * Render the main dashboard page.
     *
     * @return void
     */
    public function renderDashboard(): void
    {
        if (!current_user_can('edit_academy_courses')) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'wp-academy-core'));
        }

        $totalEnrollments = $this->enrollmentService->countAll();
        $totalPurchases = $this->purchaseService->countAll();
        $totalCompletions = $this->completionService->countAll();

        $coursesCount = wp_count_posts(CoursePostType::SLUG)->publish ?? 0;
        $lessonsCount = wp_count_posts(LessonPostType::SLUG)->publish ?? 0;
        $quizzesCount = wp_count_posts(QuizPostType::POST_TYPE)->publish ?? 0;

        wp_enqueue_style(
            'wp-academy-admin-dashboard',
            plugin_dir_url(dirname(__DIR__, 2)) . 'assets/css/admin-dashboard.css',
            [],
            '2.0.0'
        );

        $canManageStudents = current_user_can('manage_academy_students');
        $canReadReports = current_user_can('read_academy_reports');
        $canManageOptions = current_user_can('manage_academy_options');
        $newCourseUrl = admin_url('admin.php?page=wp-academy-course-builder');
        $actionHtml = '<a href="' . esc_url($newCourseUrl) . '" class="wpa-btn wpa-btn-primary"><span class="dashicons dashicons-plus" aria-hidden="true"></span> ' . esc_html__('Create New Course', 'wp-academy-core') . '</a>';

        ?>
        <div class="wrap wpa-admin-wrap">
            <?php AdminLayout::renderHeader('wp-academy-dashboard', __('WP Academy Overview', 'wp-academy-core'), __('Current counts across your published content, enrollments, completions, and purchases.', 'wp-academy-core'), $actionHtml); ?>

            <div class="wpa-dashboard-grid">
                <div class="wpa-metric-card">
                    <div class="wpa-metric-icon" aria-hidden="true">
                        <span class="dashicons dashicons-welcome-learn-more"></span>
                    </div>
                    <div class="wpa-metric-data">
                        <span class="wpa-metric-label"><?php esc_html_e('Published Courses', 'wp-academy-core'); ?></span>
                        <span class="wpa-metric-value"><?php echo esc_html((string) $coursesCount); ?></span>
                    </div>
                </div>

                <div class="wpa-metric-card">
                    <div class="wpa-metric-icon" aria-hidden="true">
                        <span class="dashicons dashicons-media-document"></span>
                    </div>
                    <div class="wpa-metric-data">
                        <span class="wpa-metric-label"><?php esc_html_e('Published Lessons', 'wp-academy-core'); ?></span>
                        <span class="wpa-metric-value"><?php echo esc_html((string) $lessonsCount); ?></span>
                    </div>
                </div>

                <div class="wpa-metric-card">
                    <div class="wpa-metric-icon" aria-hidden="true">
                        <span class="dashicons dashicons-editor-help"></span>
                    </div>
                    <div class="wpa-metric-data">
                        <span class="wpa-metric-label"><?php esc_html_e('Published Quizzes', 'wp-academy-core'); ?></span>
                        <span class="wpa-metric-value"><?php echo esc_html((string) $quizzesCount); ?></span>
                    </div>
                </div>

                <div class="wpa-metric-card">
                    <div class="wpa-metric-icon" aria-hidden="true">
                        <span class="dashicons dashicons-groups"></span>
                    </div>
                    <div class="wpa-metric-data">
                        <span class="wpa-metric-label"><?php esc_html_e('Total Enrollments', 'wp-academy-core'); ?></span>
                        <span class="wpa-metric-value"><?php echo esc_html((string) $totalEnrollments); ?></span>
                    </div>
                </div>

                <div class="wpa-metric-card">
                    <div class="wpa-metric-icon" aria-hidden="true">
                        <span class="dashicons dashicons-awards"></span>
                    </div>
                    <div class="wpa-metric-data">
                        <span class="wpa-metric-label"><?php esc_html_e('Course Completions', 'wp-academy-core'); ?></span>
                        <span class="wpa-metric-value"><?php echo esc_html((string) $totalCompletions); ?></span>
                    </div>
                </div>

                <div class="wpa-metric-card">
                    <div class="wpa-metric-icon" aria-hidden="true">
                        <span class="dashicons dashicons-cart"></span>
                    </div>
                    <div class="wpa-metric-data">
                        <span class="wpa-metric-label"><?php esc_html_e('Total Purchases', 'wp-academy-core'); ?></span>
                        <span class="wpa-metric-value"><?php echo esc_html((string) $totalPurchases); ?></span>
                    </div>
                </div>
            </div>

            <div class="wpa-dashboard-layout">
                <div class="wpa-dashboard-main">
                    <div class="wpa-panel">
                        <div class="wpa-panel-header">
                            <h2><?php esc_html_e('Recent Enrollments', 'wp-academy-core'); ?></h2>
                        </div>
                        <div class="wpa-panel-content">
                            <?php $this->renderRecentEnrollments($canManageStudents); ?>
                        </div>
                    </div>
                </div>
                <div class="wpa-dashboard-sidebar">
                    <div class="wpa-panel">
                        <div class="wpa-panel-header">
                            <h2><?php esc_html_e('Quick Links', 'wp-academy-core'); ?></h2>
                        </div>
                        <div class="wpa-panel-content wpa-quick-links">
                            <a href="<?php echo esc_url(admin_url('admin.php?page=wp-academy-courses')); ?>" class="wpa-quick-link">
                                <span class="dashicons dashicons-welcome-learn-more" aria-hidden="true"></span>
                                <?php esc_html_e('Course Builder', 'wp-academy-core'); ?>
                                <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
                            </a>
                            <a href="<?php echo esc_url(admin_url('edit.php?post_type=' . CoursePostType::SLUG)); ?>" class="wpa-quick-link">
                                <span class="dashicons dashicons-book" aria-hidden="true"></span>
                                <?php esc_html_e('Manage Courses', 'wp-academy-core'); ?>
                                <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
                            </a>
                            <a href="<?php echo esc_url(admin_url('edit.php?post_type=' . LessonPostType::SLUG)); ?>" class="wpa-quick-link">
                                <span class="dashicons dashicons-media-document" aria-hidden="true"></span>
                                <?php esc_html_e('Manage Lessons', 'wp-academy-core'); ?>
                                <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
                            </a>
                            <a href="<?php echo esc_url(admin_url('edit.php?post_type=' . QuizPostType::POST_TYPE)); ?>" class="wpa-quick-link">
                                <span class="dashicons dashicons-editor-help" aria-hidden="true"></span>
                                <?php esc_html_e('Manage Quizzes', 'wp-academy-core'); ?>
                                <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
                            </a>
                            <?php if ($canManageStudents): ?>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=wp-academy-students')); ?>" class="wpa-quick-link">
                                    <span class="dashicons dashicons-id" aria-hidden="true"></span>
                                    <?php esc_html_e('View Students', 'wp-academy-core'); ?>
                                    <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
                                </a>
                            <?php endif; ?>
                            <?php if ($canReadReports): ?>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=wp-academy-reports')); ?>" class="wpa-quick-link">
                                    <span class="dashicons dashicons-chart-bar" aria-hidden="true"></span>
                                    <?php esc_html_e('Analytics & Reports', 'wp-academy-core'); ?>
                                    <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
                                </a>
                            <?php endif; ?>
                            <?php if ($canManageOptions): ?>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=wp-academy-certificates')); ?>" class="wpa-quick-link">
                                    <span class="dashicons dashicons-awards" aria-hidden="true"></span>
                                    <?php esc_html_e('Certificate Templates', 'wp-academy-core'); ?>
                                    <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
                                </a>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=wp-academy-configuration')); ?>" class="wpa-quick-link">
                                    <span class="dashicons dashicons-admin-settings" aria-hidden="true"></span>
                                    <?php esc_html_e('Settings', 'wp-academy-core'); ?>
                                    <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    private function renderRecentEnrollments(bool $canManageStudents): void
    {
        $recentEnrollments = $this->enrollmentService->findAll(5, 0);

        if (empty($recentEnrollments)) {
            echo '<div class="wpa-empty-state">';
            echo '<span class="dashicons dashicons-info" aria-hidden="true"></span>';
            echo '<p>' . esc_html__('No enrollments yet. Create a course and enroll a student or connect a WooCommerce product to see activity here.', 'wp-academy-core') . '</p>';
            echo '</div>';
            return;
        }

        echo '<ul class="wpa-recent-list">';
        foreach ($recentEnrollments as $enrollment) {
            $userId = $enrollment->getUserId();
            $courseId = $enrollment->getCourseId();
            $user = get_userdata($userId);
            $userName = $user ? $user->display_name : sprintf(__('User #%d', 'wp-academy-core'), $userId);
            $courseTitle = get_the_title($courseId);
            $courseTitle = $courseTitle ?: sprintf(__('Course #%d', 'wp-academy-core'), $courseId);
            $date = $enrollment->getEnrolledAt()->format('M j, Y - H:i');

            $userHtml = '<strong>' . esc_html($userName) . '</strong>';
            if ($canManageStudents) {
                $studentUrl = add_query_arg(['page' => 'wp-academy-student', 'user_id' => $userId], admin_url('admin.php'));
                $userHtml = '<a href="' . esc_url($studentUrl) . '"><strong>' . esc_html($userName) . '</strong></a>';
            }

            $courseHtml = '<strong>' . esc_html($courseTitle) . '</strong>';
            $editCourseUrl = function_exists('get_edit_post_link') ? get_edit_post_link($courseId) : null;
            if ($editCourseUrl) {
                $courseHtml = '<a href="' . esc_url($editCourseUrl) . '"><strong>' . esc_html($courseTitle) . '</strong></a>';
            }

            echo '<li class="wpa-recent-item">';
            echo '<div class="wpa-recent-avatar">' . get_avatar($userId, 40) . '</div>';
            echo '<div class="wpa-recent-details">';
            echo '<span class="wpa-recent-title">' . $userHtml . ' ' . esc_html__('enrolled in', 'wp-academy-core') . ' ' . $courseHtml . '</span>';
            echo '<span class="wpa-recent-meta">' . esc_html($date) . ' (' . esc_html(ucfirst($enrollment->getStatus())) . ')</span>';
            echo '</div>';
            echo '</li>';
        }
        echo '</ul>';
    }
}
