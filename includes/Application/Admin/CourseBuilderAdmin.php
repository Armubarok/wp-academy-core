<?php
/**
 * Modern Course Manager and Tutor-LMS-style Course Builder controller.
 *
 * @package WPAcademy\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Application\Admin;

use WPAcademy\Application\Certificate\CertificateTemplateService;
use WPAcademy\Application\Content\PricingValidator;
use WPAcademy\Application\Enrollment\EnrollmentService;
use WPAcademy\Application\Media\VideoMediaRenderer;
use WPAcademy\Application\Quiz\QuestionOptionService;
use WPAcademy\Application\Quiz\QuestionService;
use WPAcademy\Application\Quiz\QuizService;
use WPAcademy\Application\Section\SectionService;
use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;
use WPAcademy\Content\QuizPostType;
use WPAcademy\Domain\Section\Section;
use WPAcademy\Infrastructure\Meeting\MeetingProviderService;

class CourseBuilderAdmin
{
    private const NONCE_ACTION = 'wpa_course_builder_nonce';

    private InstructorAuthorization $authorization;
    private SectionService $sectionService;
    private QuizService $quizService;
    private QuestionService $questionService;
    private QuestionOptionService $questionOptionService;
    private CertificateTemplateService $templateService;
    private EnrollmentService $enrollmentService;
    private PricingValidator $pricingValidator;
    private ?MeetingProviderService $meetingProviderService;

    public function __construct(
        InstructorAuthorization $authorization,
        SectionService $sectionService,
        QuizService $quizService,
        QuestionService $questionService,
        QuestionOptionService $questionOptionService,
        CertificateTemplateService $templateService,
        EnrollmentService $enrollmentService,
        ?MeetingProviderService $meetingProviderService = null
    ) {
        $this->authorization = $authorization;
        $this->sectionService = $sectionService;
        $this->quizService = $quizService;
        $this->questionService = $questionService;
        $this->questionOptionService = $questionOptionService;
        $this->templateService = $templateService;
        $this->enrollmentService = $enrollmentService;
        $this->pricingValidator = new PricingValidator();
        $this->meetingProviderService = $meetingProviderService;
    }

    public function init(): void
    {
        add_action('admin_enqueue_scripts', [$this, 'enqueueAssets']);
        add_action('load-edit.php', [$this, 'redirectCourseListToManager']);
        add_action('load-post-new.php', [$this, 'redirectNewCourseToBuilder']);
        add_action('load-post.php', [$this, 'redirectEditCourseToBuilder']);
        add_filter('post_row_actions', [$this, 'addBuilderRowAction'], 10, 2);

        add_action('wp_ajax_wpa_builder_load', [$this, 'ajaxLoadCourse']);
        add_action('wp_ajax_wpa_builder_save_course', [$this, 'ajaxSaveCourse']);
        add_action('wp_ajax_wpa_builder_delete_course', [$this, 'ajaxDeleteCourse']);
        add_action('wp_ajax_wpa_builder_save_section', [$this, 'ajaxSaveSection']);
        add_action('wp_ajax_wpa_builder_delete_section', [$this, 'ajaxDeleteSection']);
        add_action('wp_ajax_wpa_builder_reorder_sections', [$this, 'ajaxReorderSections']);
        add_action('wp_ajax_wpa_builder_save_lesson', [$this, 'ajaxSaveLesson']);
        add_action('wp_ajax_wpa_builder_delete_lesson', [$this, 'ajaxDeleteLesson']);
        add_action('wp_ajax_wpa_builder_save_quiz', [$this, 'ajaxSaveQuiz']);
        add_action('wp_ajax_wpa_builder_delete_quiz', [$this, 'ajaxDeleteQuiz']);
    }

    public function redirectCourseListToManager(): void
    {
        if (
            !$this->isGetRequest()
            || ($_GET['post_type'] ?? '') !== CoursePostType::SLUG
            || !current_user_can('edit_academy_courses')
        ) {
            return;
        }

        wp_safe_redirect(admin_url('admin.php?page=wp-academy-courses'));
        exit;
    }

    public function redirectNewCourseToBuilder(): void
    {
        if (
            !$this->isGetRequest()
            || ($_GET['post_type'] ?? '') !== CoursePostType::SLUG
            || !current_user_can('edit_academy_courses')
        ) {
            return;
        }

        wp_safe_redirect(admin_url('admin.php?page=wp-academy-course-builder'));
        exit;
    }

    public function redirectEditCourseToBuilder(): void
    {
        if (!$this->isGetRequest() || !current_user_can('edit_academy_courses')) {
            return;
        }

        $action = $_GET['action'] ?? 'edit';
        $courseId = isset($_GET['post']) ? absint($_GET['post']) : 0;
        if ($action !== 'edit' || $courseId < 1) {
            return;
        }

        $course = get_post($courseId);
        if (!$course || $course->post_type !== CoursePostType::SLUG) {
            return;
        }

        $builderUrl = add_query_arg(
            'course_id',
            $courseId,
            admin_url('admin.php?page=wp-academy-course-builder')
        );
        wp_safe_redirect($builderUrl);
        exit;
    }

    private function isGetRequest(): bool
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) === 'GET';
    }

    /**
     * Add quick link to open WP native course rows in the custom Course Builder.
     *
     * @param array<string, string> $actions
     * @param \WP_Post $post
     * @return array<string, string>
     */
    public function addBuilderRowAction(array $actions, \WP_Post $post): array
    {
        if ($post->post_type === CoursePostType::SLUG && current_user_can('edit_academy_courses')) {
            $url = admin_url('admin.php?page=wp-academy-course-builder&course_id=' . $post->ID);
            $actions = ['wpa_builder' => '<a href="' . esc_url($url) . '"><strong>' . esc_html__('Course Builder', 'wp-academy-core') . '</strong></a>'] + $actions;
        }
        return $actions;
    }

    public function enqueueAssets(string $hook): void
    {
        $isList = str_ends_with($hook, '_page_wp-academy-courses');
        $isBuilder = str_ends_with($hook, '_page_wp-academy-course-builder');
        if (!$isList && !$isBuilder) {
            return;
        }

        $baseUrl = plugin_dir_url(dirname(__DIR__, 2));
        wp_enqueue_style('wp-academy-admin-dashboard', $baseUrl . 'assets/css/admin-dashboard.css', [], '2.0.0');

        if ($isBuilder) {
            wp_enqueue_media();
            wp_enqueue_style('wp-academy-course-builder', $baseUrl . 'assets/css/course-builder.css', ['wp-academy-admin-dashboard'], '2.1.0');
            wp_enqueue_script('wp-academy-course-builder', $baseUrl . 'assets/js/course-builder.js', [], '2.1.0', true);
            $courseId = isset($_GET['course_id']) ? absint($_GET['course_id']) : 0;
            wp_localize_script('wp-academy-course-builder', 'wpaBuilder', [
                'ajax_url'     => admin_url('admin-ajax.php'),
                'nonce'        => wp_create_nonce(self::NONCE_ACTION),
                'course_id'    => $courseId,
                'courses_url'  => admin_url('admin.php?page=wp-academy-courses'),
                'builder_url'  => admin_url('admin.php?page=wp-academy-course-builder'),
                'student_url'  => admin_url('admin.php?page=wp-academy-student'),
                'certs_url'    => admin_url('admin.php?page=wp-academy-certificates'),
                'drip_global'  => (bool) get_option('wp_academy_enable_drip_content', false),
                'prereq_global'=> (bool) get_option('wp_academy_enable_prerequisites', false),
                'meetings_url' => admin_url('admin.php?page=wp-academy-meeting-integrations'),
                'can_manage_meetings' => current_user_can('manage_academy_options'),
                'timezone' => wp_timezone_string(),
                'meeting_providers' => [
                    'zoom' => $this->meetingProviderStatus('zoom'),
                    'google' => $this->meetingProviderStatus('google'),
                ],
            ]);
        }
    }

    /**
     * Render modern courses directory page (replaces raw CPT list table).
     */
    public function renderCoursesPage(): void
    {
        if (!current_user_can('edit_academy_courses')) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'wp-academy-core'));
        }

        $baseUrl = plugin_dir_url(dirname(__DIR__, 2));
        wp_enqueue_style('wp-academy-admin-dashboard', $baseUrl . 'assets/css/admin-dashboard.css', [], '2.0.0');

        $search = isset($_GET['s']) ? trim(sanitize_text_field(wp_unslash($_GET['s']))) : '';
        $statusFilter = isset($_GET['status']) ? sanitize_key($_GET['status']) : '';

        $args = [
            'post_type'      => CoursePostType::SLUG,
            'post_status'    => in_array($statusFilter, ['publish', 'draft'], true) ? $statusFilter : ['publish', 'draft', 'pending'],
            'posts_per_page' => 100,
            'orderby'        => 'modified',
            'order'          => 'DESC',
        ];
        if (!current_user_can('edit_others_academy_courses')) {
            $args['author'] = get_current_user_id();
        }
        if ($search !== '') {
            $args['s'] = $search;
        }

        $courses = get_posts($args);
        $config = get_option('wp_academy_configuration', []);
        $currency = is_array($config) && !empty($config['default_currency']) ? strtoupper((string) $config['default_currency']) : 'USD';
        $newUrl = admin_url('admin.php?page=wp-academy-course-builder');
        $actionHtml = '<a href="' . esc_url($newUrl) . '" class="wpa-btn wpa-btn-primary"><span class="dashicons dashicons-plus" aria-hidden="true"></span> New Course</a>';

        echo '<div class="wrap wpa-admin-wrap">';
        AdminLayout::renderHeader('wp-academy-courses', 'Courses', 'Create and organize courses with the visual Course Builder.', $actionHtml);

        echo '<form method="get" action="' . esc_url(admin_url('admin.php')) . '" class="wpa-filter-bar">';
        echo '<input type="hidden" name="page" value="wp-academy-courses">';
        echo '<input type="search" name="s" value="' . esc_attr($search) . '" placeholder="Search courses..." aria-label="Search courses">';
        echo '<select name="status" aria-label="Filter by status">';
        echo '<option value="">All statuses</option>';
        echo '<option value="publish" ' . selected($statusFilter, 'publish', false) . '>Published</option>';
        echo '<option value="draft" ' . selected($statusFilter, 'draft', false) . '>Draft</option>';
        echo '</select>';
        echo '<button type="submit" class="wpa-btn wpa-btn-secondary">Filter</button>';
        if ($search !== '' || $statusFilter !== '') {
            echo '<a href="' . esc_url(admin_url('admin.php?page=wp-academy-courses')) . '" class="wpa-btn wpa-btn-secondary">Reset</a>';
        }
        echo '</form>';

        if (empty($courses)) {
            echo '<div class="wpa-panel"><div class="wpa-empty-state">';
            echo '<span class="dashicons dashicons-welcome-learn-more" aria-hidden="true"></span>';
            echo '<p>No courses found. Click <strong>New Course</strong> to launch the Course Builder.</p>';
            echo '<a href="' . esc_url($newUrl) . '" class="wpa-btn wpa-btn-primary" style="margin-top:12px;">Create First Course</a>';
            echo '</div></div>';
            echo '</div>';
            return;
        }

        echo '<div class="wpa-panel wpa-table-scroll"><table class="wpa-modern-table">';
        echo '<thead><tr><th>Course</th><th>Status</th><th>Topics / Lessons</th><th>Price</th><th>Students</th><th>Actions</th></tr></thead><tbody>';

        foreach ($courses as $course) {
            $cId = (int) $course->ID;
            $sections = $this->sectionService->getSectionsByCourse($cId);
            $lessonCount = count(get_posts([
                'post_type'      => LessonPostType::SLUG,
                'post_status'    => ['publish', 'draft'],
                'posts_per_page' => -1,
                'fields'         => 'ids',
                'meta_key'       => '_wp_academy_course_id',
                'meta_value'     => $cId,
            ]));
            $enrollCount = count($this->enrollmentService->getEnrollmentsForCourse($cId));
            $pricingMode = get_post_meta($cId, '_wp_academy_pricing_mode', true) ?: 'paid';
            $price = (float) get_post_meta($cId, '_wp_academy_price', true);
            $priceLabel = ($pricingMode === 'free' || $price <= 0) ? 'Free' : $currency . ' ' . number_format($price, 2);
            $statusClass = $course->post_status === 'publish' ? 'wpa-status-ok' : 'wpa-status-muted';
            $builderUrl = admin_url('admin.php?page=wp-academy-course-builder&course_id=' . $cId);
            $viewUrl = get_permalink($cId) ?: '';
            $thumb = get_the_post_thumbnail_url($cId, 'thumbnail') ?: '';

            echo '<tr>';
            echo '<td><div class="wpa-course-row-cell">';
            if ($thumb) {
                echo '<img src="' . esc_url($thumb) . '" alt="" class="wpa-course-row-thumb" width="56" height="36">';
            } else {
                echo '<span class="wpa-course-row-thumb wpa-course-row-thumb-empty" aria-hidden="true">' . esc_html(strtoupper(mb_substr($course->post_title ?: 'C', 0, 1))) . '</span>';
            }
            echo '<div><a href="' . esc_url($builderUrl) . '"><strong>' . esc_html($course->post_title ?: '(Untitled)') . '</strong></a><div class="wpa-row-sub">ID #' . esc_html((string) $cId) . '</div></div>';
            echo '</div></td>';
            echo '<td><span class="wpa-status-label ' . esc_attr($statusClass) . '">' . esc_html(ucfirst($course->post_status)) . '</span></td>';
            echo '<td>' . esc_html(sprintf('%d topics, %d lessons', count($sections), $lessonCount)) . '</td>';
            echo '<td><strong>' . esc_html($priceLabel) . '</strong></td>';
            echo '<td>' . esc_html((string) $enrollCount) . '</td>';
            echo '<td><div class="wpa-action-row">';
            echo '<a href="' . esc_url($builderUrl) . '" class="wpa-btn wpa-btn-primary wpa-btn-sm">Edit in Builder</a>';
            if ($viewUrl) {
                echo '<a href="' . esc_url($viewUrl) . '" target="_blank" rel="noopener noreferrer" class="wpa-btn wpa-btn-secondary wpa-btn-sm">View</a>';
            }
            echo '</div></td>';
            echo '</tr>';
        }

        echo '</tbody></table></div>';
        echo '</div>';
    }

    /**
     * Render the Tutor-LMS-style Course Builder workspace.
     */
    public function renderBuilderPage(): void
    {
        if (!current_user_can('edit_academy_courses')) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'wp-academy-core'));
        }

        $courseId = isset($_GET['course_id']) ? absint($_GET['course_id']) : 0;
        if ($courseId > 0) {
            $this->authorization->authorize($courseId, CoursePostType::SLUG);
        }

        echo '<div class="wrap wpa-admin-wrap wpa-builder-wrap">';
        echo '<div id="wpa-course-builder-root" data-course-id="' . esc_attr((string) $courseId) . '">';
        echo '<div class="wpa-builder-loading">Loading Course Builder...</div>';
        echo '</div>';
        echo '</div>';
    }

    private function guardAjax(): void
    {
        check_ajax_referer(self::NONCE_ACTION, 'nonce');
        if (!current_user_can('edit_academy_courses')) {
            wp_send_json_error(['message' => 'Unauthorized.'], 403);
        }
    }

    private function guardCourseOwnership(int $courseId): void
    {
        $post = get_post($courseId);
        if (!$post || $post->post_type !== CoursePostType::SLUG) {
            wp_send_json_error(['message' => 'Course not found.'], 404);
        }
        if ((int) $post->post_author !== get_current_user_id() && !current_user_can('edit_others_academy_courses')) {
            wp_send_json_error(['message' => 'You are not allowed to edit this course.'], 403);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeCourse(int $courseId): array
    {
        $config = get_option('wp_academy_configuration', []);
        $currency = is_array($config) && !empty($config['default_currency']) ? strtoupper((string) $config['default_currency']) : 'USD';

        $templates = array_map(static function ($t) {
            return ['id' => (int) $t->getId(), 'name' => $t->getName()];
        }, $this->templateService->findAll(100, 0));

        $otherCoursesPosts = get_posts([
            'post_type'      => CoursePostType::SLUG,
            'post_status'    => ['publish', 'draft'],
            'posts_per_page' => 100,
            'exclude'        => $courseId > 0 ? [$courseId] : [],
            'orderby'        => 'title',
            'order'          => 'ASC',
        ]);
        $otherCourses = array_map(static function ($p) {
            return ['id' => (int) $p->ID, 'title' => $p->post_title];
        }, $otherCoursesPosts);

        if ($courseId <= 0) {
            return [
                'course'        => [
                    'id'              => 0,
                    'title'           => '',
                    'description'     => '',
                    'excerpt'         => '',
                    'status'          => 'draft',
                    'thumbnail_id'    => 0,
                    'thumbnail_url'   => '',
                    'preview_video_provider' => '',
                    'preview_video_url' => '',
                    'preview_video_attachment_id' => 0,
                    'pricing_mode'    => 'paid',
                    'price'           => 0,
                    'cert_enabled'    => false,
                    'cert_template_id'=> 0,
                    'prereq_enabled'  => false,
                    'prereq_course_id'=> 0,
                    'permalink'       => '',
                    'checkout_url'    => '',
                    'wc_products'     => [],
                ],
                'sections'      => [],
                'students'      => [],
                'templates'     => $templates,
                'other_courses' => $otherCourses,
                'currency'      => $currency,
            ];
        }

        $post = get_post($courseId);
        $thumbId = (int) get_post_thumbnail_id($courseId);
        $thumbUrl = $thumbId > 0 ? (wp_get_attachment_image_url($thumbId, 'medium') ?: '') : '';

        $sectionsData = [];
        $sections = $this->sectionService->getSectionsByCourse($courseId);
        foreach ($sections as $sec) {
            $secId = (int) $sec->getId();
            $lessonPosts = get_posts([
                'post_type'      => LessonPostType::SLUG,
                'post_status'    => ['publish', 'draft'],
                'posts_per_page' => -1,
                'meta_query'     => [['key' => '_wp_academy_section_id', 'value' => $secId, 'compare' => '=']],
                'meta_key'       => '_wp_academy_sort_order',
                'orderby'        => ['meta_value_num' => 'ASC', 'ID' => 'ASC'],
            ]);
            $lessons = [];
            foreach ($lessonPosts as $lp) {
                $lessons[] = [
                    'id'              => (int) $lp->ID,
                    'title'           => $lp->post_title,
                    'content'         => $lp->post_content,
                    'status'          => $lp->post_status,
                    'video_provider'  => (string) get_post_meta($lp->ID, '_wp_academy_video_provider', true),
                    'video_url'       => (string) get_post_meta($lp->ID, '_wp_academy_video_url', true),
                    'video_attachment_id' => (int) get_post_meta($lp->ID, '_wp_academy_video_attachment_id', true),
                    'sort_order'      => (int) get_post_meta($lp->ID, '_wp_academy_sort_order', true) ?: 1,
                    'pricing_mode'    => get_post_meta($lp->ID, '_wp_academy_pricing_mode', true) ?: 'inherit',
                    'price'           => (float) get_post_meta($lp->ID, '_wp_academy_price', true),
                    'drip_enabled'    => get_post_meta($lp->ID, '_wp_academy_drip_enabled', true) === '1',
                    'drip_delay_days' => (int) get_post_meta($lp->ID, '_wp_academy_drip_delay_days', true),
                ];
            }

            $quizPosts = get_posts([
                'post_type'      => QuizPostType::POST_TYPE,
                'post_status'    => ['publish', 'draft'],
                'posts_per_page' => -1,
                'meta_query'     => [['key' => '_wp_academy_section_id', 'value' => $secId, 'compare' => '=']],
                'orderby'        => 'ID',
                'order'          => 'ASC',
            ]);
            $quizzes = [];
            foreach ($quizPosts as $qp) {
                $quizObj = $this->quizService->getQuiz((int) $qp->ID);
                $questions = [];
                foreach ($this->questionService->getQuestionsByQuiz((int) $qp->ID) as $q) {
                    $opts = [];
                    foreach ($this->questionOptionService->getOptionsByQuestion($q->getId()) as $o) {
                        $opts[] = [
                            'id'          => $o->getId(),
                            'option_text' => $o->getOptionText(),
                            'is_correct'  => $o->isCorrect(),
                            'sort_order'  => $o->getSortOrder(),
                        ];
                    }
                    $questions[] = [
                        'id'            => $q->getId(),
                        'question_type' => $q->getQuestionType(),
                        'question_text' => $q->getQuestionText(),
                        'points'        => $q->getPoints(),
                        'sort_order'    => $q->getSortOrder(),
                        'options'       => $opts,
                    ];
                }
                $quizzes[] = [
                    'id'              => (int) $qp->ID,
                    'title'           => $qp->post_title,
                    'pass_percentage' => $quizObj->getPassPercentage(),
                    'attempt_limit'   => $quizObj->getAttemptLimit(),
                    'sort_order'      => max(1, $quizObj->getSortOrder()),
                    'questions'       => $questions,
                ];
            }

            $sectionsData[] = [
                'id'          => $secId,
                'title'       => $sec->getTitle(),
                'description' => $sec->getDescription() ?? '',
                'sort_order'  => $sec->getSortOrder(),
                'featured_image_id' => $sec->getFeaturedImageId(),
                'featured_image_url' => $sec->getFeaturedImageId() > 0
                    ? (wp_get_attachment_image_url($sec->getFeaturedImageId(), 'medium') ?: '')
                    : '',
                'preview_video_provider' => $sec->getPreviewVideoProvider(),
                'preview_video_url' => $sec->getPreviewVideoUrl(),
                'preview_video_attachment_id' => $sec->getPreviewVideoAttachmentId(),
                'meeting_provider' => $sec->getMeetingProvider(),
                'meeting_url' => $sec->getMeetingUrl(),
                'meeting_start_at' => $sec->getMeetingStartAt(),
                'meeting_duration' => $sec->getMeetingDuration(),
                'meeting_timezone' => $sec->getMeetingTimezone(),
                'meeting_status' => $sec->getMeetingExternalId() !== '' && $sec->getMeetingUrl() === '' ? 'pending' : '',
                'lessons'     => $lessons,
                'quizzes'     => $quizzes,
            ];
        }

        $students = [];
        foreach ($this->enrollmentService->getEnrollmentsForCourse($courseId) as $enr) {
            $u = get_userdata($enr->getUserId());
            $students[] = [
                'user_id'     => $enr->getUserId(),
                'name'        => $u ? $u->display_name : 'User #' . $enr->getUserId(),
                'email'       => $u ? $u->user_email : '',
                'status'      => $enr->getStatus(),
                'enrolled_at' => $enr->getEnrolledAt()->format('Y-m-d H:i'),
            ];
        }

        $wcProducts = [];
        if (function_exists('WC')) {
            $mapped = get_posts([
                'post_type'      => 'product',
                'post_status'    => ['publish', 'draft'],
                'posts_per_page' => 10,
                'meta_key'       => '_wp_academy_course_id',
                'meta_value'     => $courseId,
            ]);
            foreach ($mapped as $mp) {
                $wcProducts[] = [
                    'id'       => (int) $mp->ID,
                    'title'    => $mp->post_title,
                    'edit_url' => get_edit_post_link($mp->ID, 'raw') ?: '',
                ];
            }
        }

        return [
            'course' => [
                'id'               => $courseId,
                'title'            => $post ? $post->post_title : '',
                'description'      => $post ? $post->post_content : '',
                'excerpt'          => $post ? $post->post_excerpt : '',
                'status'           => $post ? $post->post_status : 'draft',
                'thumbnail_id'     => $thumbId,
                'thumbnail_url'    => $thumbUrl,
                'preview_video_provider' => (string) get_post_meta($courseId, '_wp_academy_preview_video_provider', true),
                'preview_video_url' => (string) get_post_meta($courseId, '_wp_academy_preview_video_url', true),
                'preview_video_attachment_id' => (int) get_post_meta($courseId, '_wp_academy_preview_video_attachment_id', true),
                'pricing_mode'     => get_post_meta($courseId, '_wp_academy_pricing_mode', true) ?: 'paid',
                'price'            => (float) get_post_meta($courseId, '_wp_academy_price', true),
                'cert_enabled'     => get_post_meta($courseId, '_wp_academy_certificate_enabled', true) === '1',
                'cert_template_id' => (int) get_post_meta($courseId, '_wp_academy_certificate_template_id', true),
                'prereq_enabled'   => get_post_meta($courseId, '_wp_academy_prerequisite_enabled', true) === '1',
                'prereq_course_id' => (int) get_post_meta($courseId, '_wp_academy_prerequisite_course_id', true),
                'permalink'        => get_permalink($courseId) ?: '',
                'checkout_url'     => \WPAcademy\Application\Frontend\FrontendPagesController::getCheckoutUrl('course', $courseId),
                'wc_products'      => $wcProducts,
            ],
            'sections'      => $sectionsData,
            'students'      => $students,
            'templates'     => $templates,
            'other_courses' => $otherCourses,
            'currency'      => $currency,
        ];
    }

    public function ajaxLoadCourse(): void
    {
        $this->guardAjax();
        $courseId = isset($_REQUEST['course_id']) ? absint($_REQUEST['course_id']) : 0;
        if ($courseId > 0) {
            $this->guardCourseOwnership($courseId);
        }
        wp_send_json_success($this->serializeCourse($courseId));
    }

    public function ajaxSaveCourse(): void
    {
        $this->guardAjax();
        $courseId = isset($_POST['course_id']) ? absint($_POST['course_id']) : 0;
        $title = isset($_POST['title']) ? trim(sanitize_text_field(wp_unslash($_POST['title']))) : '';
        $description = isset($_POST['description']) ? wp_kses_post(wp_unslash($_POST['description'])) : '';
        $excerpt = isset($_POST['excerpt']) ? sanitize_textarea_field(wp_unslash($_POST['excerpt'])) : '';
        $status = isset($_POST['status']) && sanitize_key($_POST['status']) === 'publish' ? 'publish' : 'draft';

        if ($title === '') {
            wp_send_json_error(['message' => 'Course title is required.'], 400);
        }

        try {
            $previewVideo = $this->readVideoSource('preview_video_provider', 'preview_video_url', 'preview_video_attachment_id');
        } catch (\InvalidArgumentException $e) {
            wp_send_json_error(['message' => $e->getMessage()], 400);
        }

        if ($courseId > 0) {
            $this->guardCourseOwnership($courseId);
            $updated = wp_update_post([
                'ID'           => $courseId,
                'post_title'   => $title,
                'post_content' => $description,
                'post_excerpt' => $excerpt,
                'post_status'  => $status,
            ], true);
            if (is_wp_error($updated)) {
                wp_send_json_error(['message' => $updated->get_error_message()], 500);
            }
        } else {
            $created = wp_insert_post([
                'post_type'    => CoursePostType::SLUG,
                'post_title'   => $title,
                'post_content' => $description,
                'post_excerpt' => $excerpt,
                'post_status'  => $status,
                'post_author'  => get_current_user_id(),
            ], true);
            if (is_wp_error($created)) {
                wp_send_json_error(['message' => $created->get_error_message()], 500);
            }
            $courseId = (int) $created;
        }

        $thumbId = isset($_POST['thumbnail_id']) ? absint($_POST['thumbnail_id']) : 0;
        if ($thumbId > 0) {
            set_post_thumbnail($courseId, $thumbId);
        } else {
            delete_post_thumbnail($courseId);
        }
        update_post_meta($courseId, '_wp_academy_preview_video_provider', $previewVideo['provider']);
        update_post_meta($courseId, '_wp_academy_preview_video_url', $previewVideo['url']);
        update_post_meta($courseId, '_wp_academy_preview_video_attachment_id', $previewVideo['attachment_id']);

        $pricingMode = isset($_POST['pricing_mode']) && sanitize_key($_POST['pricing_mode']) === 'free' ? 'free' : 'paid';
        $price = isset($_POST['price']) && is_numeric($_POST['price']) ? max(0.0, (float) $_POST['price']) : 0.0;
        $config = get_option('wp_academy_configuration', []);
        $currency = is_array($config) && !empty($config['default_currency']) ? strtoupper((string) $config['default_currency']) : 'USD';
        update_post_meta($courseId, '_wp_academy_pricing_mode', $pricingMode);
        if ($pricingMode === 'free' || $this->pricingValidator->isValid('paid', (int) round($price * 100), $currency)) {
            update_post_meta($courseId, '_wp_academy_price', $price);
        }

        $certEnabled = !empty($_POST['cert_enabled']) ? '1' : '0';
        update_post_meta($courseId, '_wp_academy_certificate_enabled', $certEnabled);
        $templateId = isset($_POST['cert_template_id']) ? absint($_POST['cert_template_id']) : 0;
        if ($templateId > 0) {
            $this->templateService->assignTemplateToCourse($courseId, $templateId);
        } else {
            delete_post_meta($courseId, '_wp_academy_certificate_template_id');
        }

        $prereqEnabled = !empty($_POST['prereq_enabled']) ? '1' : '0';
        $prereqCourseId = isset($_POST['prereq_course_id']) ? absint($_POST['prereq_course_id']) : 0;
        update_post_meta($courseId, '_wp_academy_prerequisite_enabled', $prereqEnabled);
        update_post_meta($courseId, '_wp_academy_prerequisite_course_id', $prereqCourseId);

        wp_send_json_success($this->serializeCourse($courseId));
    }

    public function ajaxDeleteCourse(): void
    {
        $this->guardAjax();
        $courseId = isset($_POST['course_id']) ? absint($_POST['course_id']) : 0;
        $this->guardCourseOwnership($courseId);

        try {
            foreach ($this->sectionService->getSectionsByCourse($courseId) as $section) {
                if ($section->getMeetingExternalId() === '') {
                    continue;
                }
                if (!$this->meetingProviderService) {
                    throw new \RuntimeException('The meeting integration service is unavailable; the course was not moved to trash.');
                }
                $this->meetingProviderService->deleteMeeting($section->getMeetingProvider(), $section->getMeetingExternalId());
            }
        } catch (\Throwable $e) {
            wp_send_json_error(['message' => $e->getMessage()], 400);
        }

        wp_trash_post($courseId);
        wp_send_json_success(['deleted' => true]);
    }

    public function ajaxSaveSection(): void
    {
        $this->guardAjax();
        $courseId = isset($_POST['course_id']) ? absint($_POST['course_id']) : 0;
        $this->guardCourseOwnership($courseId);
        $sectionId = isset($_POST['section_id']) ? absint($_POST['section_id']) : 0;
        $title = isset($_POST['title']) ? trim(sanitize_text_field(wp_unslash($_POST['title']))) : '';
        $desc = isset($_POST['description']) ? sanitize_textarea_field(wp_unslash($_POST['description'])) : '';
        $sort = isset($_POST['sort_order']) ? (int) $_POST['sort_order'] : 1;

        if ($title === '') {
            wp_send_json_error(['message' => 'Topic title is required.'], 400);
        }

        try {
            $featuredImageInput = $_POST['featured_image_id'] ?? 0;
            if (!is_scalar($featuredImageInput)) {
                throw new \InvalidArgumentException('Select a valid featured image.');
            }
            $featuredImageId = absint($featuredImageInput);
            if ($featuredImageId > 0) {
                $mimeType = get_post_mime_type($featuredImageId);
                if (!is_string($mimeType) || strpos($mimeType, 'image/') !== 0 || !current_user_can('edit_post', $featuredImageId)) {
                    throw new \InvalidArgumentException('Select an image from the Media Library that you are allowed to use.');
                }
            }
            $previewVideo = $this->readVideoSource('preview_video_provider', 'preview_video_url', 'preview_video_attachment_id');
            $attributes = [
                'featured_image_id' => $featuredImageId,
                'preview_video_provider' => $previewVideo['provider'],
                'preview_video_url' => $previewVideo['url'],
                'preview_video_attachment_id' => $previewVideo['attachment_id'],
            ];
            $meetingProviderInput = $_POST['meeting_provider'] ?? '';
            if (!is_string($meetingProviderInput)) {
                throw new \InvalidArgumentException('Choose a supported meeting provider.');
            }
            $meetingProvider = sanitize_key(wp_unslash($meetingProviderInput));

            if ($sectionId > 0) {
                $existing = $this->sectionService->getSection($sectionId);
                if ($existing->getCourseId() !== $courseId) {
                    wp_send_json_error(['message' => 'Topic does not belong to this course.'], 403);
                }
                $meetingAttributes = $this->prepareMeetingAttributes($existing, $meetingProvider, $title, $desc);
                $attributes = array_merge($attributes, $meetingAttributes);
                $this->sectionService->updateSection($sectionId, $title, $desc, $sort, $attributes);
                $this->deleteReplacedMeeting($existing, $meetingProvider);
            } else {
                $meetingAttributes = $meetingProvider !== ''
                    ? $this->prepareMeetingAttributes(null, $meetingProvider, $title, $desc)
                    : [];
                $saveAttributes = array_merge($attributes, $meetingAttributes);

                try {
                    $this->sectionService->createSection($courseId, $title, $desc, $sort, $saveAttributes);
                } catch (\Throwable $e) {
                    if (!empty($meetingAttributes['meeting_external_id']) && $this->meetingProviderService) {
                        try {
                            $this->meetingProviderService->deleteMeeting(
                                $meetingAttributes['meeting_provider'],
                                $meetingAttributes['meeting_external_id']
                            );
                        } catch (\RuntimeException $cleanupError) {
                            throw new \RuntimeException(
                                'The topic could not be saved, and its newly created meeting could not be removed: ' . $cleanupError->getMessage(),
                                0,
                                $e
                            );
                        }
                    }
                    throw $e;
                }
            }
            wp_send_json_success($this->serializeCourse($courseId));
        } catch (\InvalidArgumentException $e) {
            wp_send_json_error(['message' => $e->getMessage()], 400);
        } catch (\Throwable $e) {
            wp_send_json_error(['message' => $e->getMessage()], 400);
        }
    }

    public function ajaxDeleteSection(): void
    {
        $this->guardAjax();
        $courseId = isset($_POST['course_id']) ? absint($_POST['course_id']) : 0;
        $sectionId = isset($_POST['section_id']) ? absint($_POST['section_id']) : 0;
        $this->guardCourseOwnership($courseId);

        try {
            $existing = $this->sectionService->getSection($sectionId);
            if ($existing->getCourseId() !== $courseId) {
                wp_send_json_error(['message' => 'Topic does not belong to this course.'], 403);
            }
            if ($existing->getMeetingExternalId() !== '') {
                if (!$this->meetingProviderService) {
                    throw new \RuntimeException('The meeting integration service is unavailable; the topic was not deleted.');
                }
                $this->meetingProviderService->deleteMeeting($existing->getMeetingProvider(), $existing->getMeetingExternalId());
            }
            $this->sectionService->deleteSection($sectionId);
            wp_send_json_success($this->serializeCourse($courseId));
        } catch (\Throwable $e) {
            wp_send_json_error(['message' => $e->getMessage()], 400);
        }
    }

    public function ajaxReorderSections(): void
    {
        $this->guardAjax();
        $courseId = isset($_POST['course_id']) ? absint($_POST['course_id']) : 0;
        $this->guardCourseOwnership($courseId);
        $orderRaw = isset($_POST['order']) ? wp_unslash($_POST['order']) : [];
        $order = is_array($orderRaw) ? array_map('absint', $orderRaw) : [];

        $pos = 1;
        foreach ($order as $secId) {
            if ($secId <= 0) {
                continue;
            }
            try {
                $sec = $this->sectionService->getSection($secId);
                if ($sec->getCourseId() === $courseId) {
                    $this->sectionService->updateSection($secId, $sec->getTitle(), $sec->getDescription(), $pos);
                    $pos++;
                }
            } catch (\Throwable $e) {
            }
        }
        wp_send_json_success($this->serializeCourse($courseId));
    }

    public function ajaxSaveLesson(): void
    {
        $this->guardAjax();
        $courseId = isset($_POST['course_id']) ? absint($_POST['course_id']) : 0;
        $sectionId = isset($_POST['section_id']) ? absint($_POST['section_id']) : 0;
        $lessonId = isset($_POST['lesson_id']) ? absint($_POST['lesson_id']) : 0;
        $this->guardCourseOwnership($courseId);

        $sec = $this->sectionService->getSection($sectionId);
        if ($sec->getCourseId() !== $courseId) {
            wp_send_json_error(['message' => 'Topic does not belong to this course.'], 403);
        }

        $title = isset($_POST['title']) ? trim(sanitize_text_field(wp_unslash($_POST['title']))) : '';
        $content = isset($_POST['content']) ? wp_kses_post(wp_unslash($_POST['content'])) : '';
        $status = isset($_POST['status']) && sanitize_key($_POST['status']) === 'draft' ? 'draft' : 'publish';
        $sortOrder = isset($_POST['sort_order']) ? max(1, absint($_POST['sort_order'])) : 1;
        $pricingRaw = isset($_POST['pricing_mode']) ? sanitize_key($_POST['pricing_mode']) : 'inherit';
        $pricingMode = in_array($pricingRaw, ['inherit', 'free', 'paid'], true) ? $pricingRaw : 'inherit';
        $price = isset($_POST['price']) && is_numeric($_POST['price']) ? max(0.0, (float) $_POST['price']) : 0.0;

        if ($title === '') {
            wp_send_json_error(['message' => 'Lesson title is required.'], 400);
        }

        try {
            $video = $this->readVideoSource('video_provider', 'video_url', 'video_attachment_id');
        } catch (\InvalidArgumentException $e) {
            wp_send_json_error(['message' => $e->getMessage()], 400);
        }

        if ($lessonId > 0) {
            $existing = get_post($lessonId);
            if (!$existing || $existing->post_type !== LessonPostType::SLUG) {
                wp_send_json_error(['message' => 'Lesson not found.'], 404);
            }
            $res = wp_update_post([
                'ID'           => $lessonId,
                'post_title'   => $title,
                'post_content' => $content,
                'post_status'  => $status,
            ], true);
            if (is_wp_error($res)) {
                wp_send_json_error(['message' => $res->get_error_message()], 500);
            }
        } else {
            $res = wp_insert_post([
                'post_type'    => LessonPostType::SLUG,
                'post_title'   => $title,
                'post_content' => $content,
                'post_status'  => $status,
                'post_author'  => get_current_user_id(),
            ], true);
            if (is_wp_error($res)) {
                wp_send_json_error(['message' => $res->get_error_message()], 500);
            }
            $lessonId = (int) $res;
        }

        update_post_meta($lessonId, '_wp_academy_course_id', $courseId);
        update_post_meta($lessonId, '_wp_academy_section_id', $sectionId);
        update_post_meta($lessonId, '_wp_academy_sort_order', $sortOrder);
        update_post_meta($lessonId, '_wp_academy_pricing_mode', $pricingMode);
        update_post_meta($lessonId, '_wp_academy_price', $price);
        update_post_meta($lessonId, '_wp_academy_drip_enabled', !empty($_POST['drip_enabled']) ? '1' : '0');
        update_post_meta($lessonId, '_wp_academy_drip_delay_days', isset($_POST['drip_delay_days']) ? absint($_POST['drip_delay_days']) : 0);
        update_post_meta($lessonId, '_wp_academy_video_provider', $video['provider']);
        update_post_meta($lessonId, '_wp_academy_video_url', $video['url']);
        update_post_meta($lessonId, '_wp_academy_video_attachment_id', $video['attachment_id']);

        wp_send_json_success($this->serializeCourse($courseId));
    }

    public function ajaxDeleteLesson(): void
    {
        $this->guardAjax();
        $courseId = isset($_POST['course_id']) ? absint($_POST['course_id']) : 0;
        $lessonId = isset($_POST['lesson_id']) ? absint($_POST['lesson_id']) : 0;
        $this->guardCourseOwnership($courseId);
        if ((int) get_post_meta($lessonId, '_wp_academy_course_id', true) !== $courseId) {
            wp_send_json_error(['message' => 'Lesson does not belong to this course.'], 403);
        }
        wp_trash_post($lessonId);
        wp_send_json_success($this->serializeCourse($courseId));
    }

    public function ajaxSaveQuiz(): void
    {
        $this->guardAjax();
        $courseId = isset($_POST['course_id']) ? absint($_POST['course_id']) : 0;
        $sectionId = isset($_POST['section_id']) ? absint($_POST['section_id']) : 0;
        $quizId = isset($_POST['quiz_id']) ? absint($_POST['quiz_id']) : 0;
        $this->guardCourseOwnership($courseId);

        $sec = $this->sectionService->getSection($sectionId);
        if ($sec->getCourseId() !== $courseId) {
            wp_send_json_error(['message' => 'Topic does not belong to this course.'], 403);
        }

        $title = isset($_POST['title']) ? trim(sanitize_text_field(wp_unslash($_POST['title']))) : '';
        $passPercentage = isset($_POST['pass_percentage']) ? max(0, min(100, absint($_POST['pass_percentage']))) : 80;
        $attemptRaw = isset($_POST['attempt_limit']) ? trim(sanitize_text_field(wp_unslash($_POST['attempt_limit']))) : '';
        $attemptLimit = $attemptRaw === '' ? null : max(1, absint($attemptRaw));
        $sortOrder = isset($_POST['sort_order']) ? max(1, absint($_POST['sort_order'])) : 1;

        if ($title === '') {
            wp_send_json_error(['message' => 'Quiz title is required.'], 400);
        }

        if ($quizId > 0) {
            wp_update_post(['ID' => $quizId, 'post_title' => $title, 'post_status' => 'publish']);
        } else {
            $res = wp_insert_post([
                'post_type'   => QuizPostType::POST_TYPE,
                'post_title'  => $title,
                'post_status' => 'publish',
                'post_author' => get_current_user_id(),
            ], true);
            if (is_wp_error($res)) {
                wp_send_json_error(['message' => $res->get_error_message()], 500);
            }
            $quizId = (int) $res;
        }

        $this->quizService->updateQuiz($quizId, $sectionId, $passPercentage, $attemptLimit, $sortOrder);

        // Sync questions and options from JSON payload
        $questionsJson = isset($_POST['questions']) ? wp_unslash($_POST['questions']) : '[]';
        $questionsPayload = json_decode((string) $questionsJson, true);
        if (is_array($questionsPayload)) {
            $existingQuestions = $this->questionService->getQuestionsByQuiz($quizId);
            $keptQuestionIds = [];

            foreach ($questionsPayload as $qIdx => $qData) {
                $qId = isset($qData['id']) ? absint($qData['id']) : 0;
                $qText = trim(sanitize_textarea_field((string) ($qData['question_text'] ?? '')));
                $qTypeRaw = sanitize_key((string) ($qData['question_type'] ?? 'single_choice'));
                $qType = in_array($qTypeRaw, ['single_choice', 'multiple_choice', 'true_false'], true) ? $qTypeRaw : 'single_choice';
                $qPoints = max(0, absint($qData['points'] ?? 1));
                if ($qText === '') {
                    continue;
                }

                if ($qId > 0) {
                    $q = $this->questionService->getQuestion($qId);
                    if ($q->getQuizId() === $quizId) {
                        $this->questionService->updateQuestion($qId, $quizId, $qType, $qText, $qPoints, $qIdx + 1);
                    } else {
                        continue;
                    }
                } else {
                    $q = $this->questionService->createQuestion($quizId, $qType, $qText, $qPoints, $qIdx + 1);
                    $qId = $q->getId();
                }
                $keptQuestionIds[] = $qId;

                $existingOpts = $this->questionOptionService->getOptionsByQuestion($qId);
                $keptOptIds = [];
                $optsPayload = isset($qData['options']) && is_array($qData['options']) ? $qData['options'] : [];
                foreach ($optsPayload as $oIdx => $oData) {
                    $oId = isset($oData['id']) ? absint($oData['id']) : 0;
                    $oText = trim(sanitize_text_field((string) ($oData['option_text'] ?? '')));
                    $isCorrect = !empty($oData['is_correct']);
                    if ($oText === '') {
                        continue;
                    }
                    if ($oId > 0) {
                        $opt = $this->questionOptionService->getOption($oId);
                        if ($opt->getQuestionId() === $qId) {
                            $this->questionOptionService->updateOption($oId, $qId, $oText, $isCorrect, $oIdx + 1);
                            $keptOptIds[] = $oId;
                        }
                    } else {
                        $opt = $this->questionOptionService->createOption($qId, $oText, $isCorrect, $oIdx + 1);
                        $keptOptIds[] = $opt->getId();
                    }
                }

                foreach ($existingOpts as $oldOpt) {
                    if (!in_array($oldOpt->getId(), $keptOptIds, true)) {
                        try {
                            $this->questionOptionService->deleteOption($oldOpt->getId());
                        } catch (\Throwable $e) {
                        }
                    }
                }
            }

            foreach ($existingQuestions as $oldQ) {
                if (!in_array($oldQ->getId(), $keptQuestionIds, true)) {
                    try {
                        $this->questionService->deleteQuestion($oldQ->getId());
                    } catch (\Throwable $e) {
                    }
                }
            }
        }

        wp_send_json_success($this->serializeCourse($courseId));
    }

    public function ajaxDeleteQuiz(): void
    {
        $this->guardAjax();
        $courseId = isset($_POST['course_id']) ? absint($_POST['course_id']) : 0;
        $quizId = isset($_POST['quiz_id']) ? absint($_POST['quiz_id']) : 0;
        $this->guardCourseOwnership($courseId);
        $quiz = $this->quizService->getQuiz($quizId);
        $sec = $this->sectionService->getSection($quiz->getSectionId());
        if ($sec->getCourseId() !== $courseId) {
            wp_send_json_error(['message' => 'Quiz does not belong to this course.'], 403);
        }
        wp_trash_post($quizId);
        wp_send_json_success($this->serializeCourse($courseId));
    }

    /**
     * Validate a lesson or preview video source submitted by the builder.
     *
     * @return array{provider: string, url: string, attachment_id: int}
     */
    private function readVideoSource(string $providerKey, string $urlKey, string $attachmentKey): array
    {
        $providerInput = $_POST[$providerKey] ?? '';
        $urlInput = $_POST[$urlKey] ?? '';
        $attachmentInput = $_POST[$attachmentKey] ?? 0;
        if (!is_string($providerInput) || !is_string($urlInput) || !is_scalar($attachmentInput)) {
            throw new \InvalidArgumentException('Provide a valid video source.');
        }

        $provider = sanitize_key(wp_unslash($providerInput));
        $url = esc_url_raw(wp_unslash($urlInput), ['https']);
        $attachmentId = absint($attachmentInput);

        if ($provider === '') {
            return ['provider' => '', 'url' => '', 'attachment_id' => 0];
        }

        if (!in_array($provider, ['youtube', 'vimeo', 'oembed', 'self_hosted'], true)) {
            throw new \InvalidArgumentException('Choose a supported video source.');
        }

        if (!VideoMediaRenderer::isSupportedSource($provider, $url, $attachmentId)) {
            throw new \InvalidArgumentException('Enter a valid HTTPS video URL or select a video from the Media Library.');
        }

        if ($provider === 'self_hosted' && !current_user_can('edit_post', $attachmentId)) {
            throw new \InvalidArgumentException('Select a video from the Media Library that you are allowed to use.');
        }

        if ($provider !== 'self_hosted') {
            $attachmentId = 0;
        } else {
            $url = '';
        }

        return [
            'provider' => $provider,
            'url' => $url,
            'attachment_id' => $attachmentId,
        ];
    }

    /**
     * @return array{meeting_provider: string, meeting_external_id: string, meeting_url: string, meeting_start_at: string, meeting_duration: int, meeting_timezone: string}
     */
    private function prepareMeetingAttributes(?Section $existing, string $provider, string $title, string $description): array
    {
        if ($provider === '') {
            if ($existing && $existing->getMeetingExternalId() !== '') {
                if (!$this->meetingProviderService) {
                    throw new \RuntimeException('The meeting integration service is unavailable; the existing meeting was not changed.');
                }
                $this->meetingProviderService->deleteMeeting($existing->getMeetingProvider(), $existing->getMeetingExternalId());
            }

            return [
                'meeting_provider' => '',
                'meeting_external_id' => '',
                'meeting_url' => '',
                'meeting_start_at' => '',
                'meeting_duration' => 0,
                'meeting_timezone' => '',
            ];
        }

        if (!in_array($provider, ['zoom', 'google'], true) || !$this->meetingProviderService) {
            throw new \InvalidArgumentException('Choose Zoom or Google Meet and connect it in WP Academy → Meetings.');
        }

        $status = $this->meetingProviderService->getStatus($provider);
        if (!$status['connected']) {
            throw new \InvalidArgumentException(
                sprintf('Connect %s in WP Academy → Meetings before adding a live session.', $provider === 'google' ? 'Google Meet' : 'Zoom')
            );
        }

        $startAt = isset($_POST['meeting_start_at']) && is_string($_POST['meeting_start_at'])
            ? sanitize_text_field(wp_unslash($_POST['meeting_start_at']))
            : '';
        $duration = isset($_POST['meeting_duration']) && is_scalar($_POST['meeting_duration'])
            ? absint($_POST['meeting_duration'])
            : 0;
        $timezone = isset($_POST['meeting_timezone']) && is_string($_POST['meeting_timezone'])
            ? sanitize_text_field(wp_unslash($_POST['meeting_timezone']))
            : wp_timezone_string();
        if ($startAt === '' || $duration < 15 || $duration > 240 || $timezone === '') {
            throw new \InvalidArgumentException('Choose a meeting date, time, timezone, and duration between 15 and 240 minutes.');
        }

        $oldExternalId = $existing && $existing->getMeetingProvider() === $provider
            ? $existing->getMeetingExternalId()
            : '';
        $meeting = $this->meetingProviderService->saveMeeting(
            $provider,
            $oldExternalId,
            $title,
            $description,
            $startAt,
            $duration,
            $timezone
        );
        if ($meeting['external_id'] === '') {
            throw new \RuntimeException('The provider did not return a meeting ID. The topic was saved without a live session.');
        }

        return [
            'meeting_provider' => $provider,
            'meeting_external_id' => $meeting['external_id'],
            'meeting_url' => $meeting['join_url'],
            'meeting_start_at' => $startAt,
            'meeting_duration' => $duration,
            'meeting_timezone' => $timezone,
        ];
    }

    private function deleteReplacedMeeting(Section $existing, string $newProvider): void
    {
        if (
            $existing->getMeetingExternalId() === ''
            || $existing->getMeetingProvider() === ''
            || $newProvider === ''
            || $existing->getMeetingProvider() === $newProvider
        ) {
            return;
        }

        if (!$this->meetingProviderService) {
            throw new \RuntimeException('The old meeting could not be removed because the meeting integration service is unavailable.');
        }

        $this->meetingProviderService->deleteMeeting($existing->getMeetingProvider(), $existing->getMeetingExternalId());
    }

    /**
     * @return array{connected: bool, account_email: string}
     */
    private function meetingProviderStatus(string $provider): array
    {
        if (!$this->meetingProviderService) {
            return ['connected' => false, 'account_email' => ''];
        }

        $status = $this->meetingProviderService->getStatus($provider);
        return ['connected' => $status['connected'], 'account_email' => $status['account_email']];
    }
}
