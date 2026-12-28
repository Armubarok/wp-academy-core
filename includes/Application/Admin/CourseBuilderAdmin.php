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
use WPAcademy\Application\Course\CurriculumTransferService;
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
    private CurriculumTransferService $curriculumTransferService;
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
        $this->curriculumTransferService = new CurriculumTransferService();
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
        add_action('wp_ajax_wpa_builder_add_category', [$this, 'ajaxAddCategory']);
        add_action('wp_ajax_wpa_builder_delete_course', [$this, 'ajaxDeleteCourse']);
        add_action('wp_ajax_wpa_builder_duplicate_course', [$this, 'ajaxDuplicateCourse']);
        add_action('wp_ajax_wpa_builder_duplicate_section', [$this, 'ajaxDuplicateSection']);
        add_action('wp_ajax_wpa_builder_bulk_update_lessons', [$this, 'ajaxBulkUpdateLessons']);
        add_action('wp_ajax_wpa_builder_import_curriculum', [$this, 'ajaxImportCurriculum']);
        add_action('wp_ajax_wpa_builder_export_curriculum', [$this, 'ajaxExportCurriculum']);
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
            if (function_exists('wp_enqueue_editor')) {
                wp_enqueue_editor();
            }
        }

        $config = get_option('wp_academy_configuration', []);
        $currency = is_array($config) && !empty($config['default_currency']) ? strtoupper((string) $config['default_currency']) : 'USD';

        wp_enqueue_style('wp-academy-course-builder', $baseUrl . 'assets/css/course-builder.css', ['wp-academy-admin-dashboard'], '3.0.0');
        wp_enqueue_script('wp-academy-course-builder', $baseUrl . 'assets/js/course-builder.js', [], '3.0.0', true);
        $courseId = isset($_GET['course_id']) ? absint($_GET['course_id']) : 0;
        wp_localize_script('wp-academy-course-builder', 'wpaBuilder', [
            'ajax_url'     => admin_url('admin-ajax.php'),
            'nonce'        => wp_create_nonce(self::NONCE_ACTION),
            'course_id'    => $courseId,
            'is_manager'   => $isList,
            'site_name'    => (string) (get_bloginfo('name') ?: 'WP Academy'),
            'courses_base_url' => trailingslashit(home_url('/courses')),
            'can_assign_author' => current_user_can('edit_others_academy_courses'),
            'wc_active'    => function_exists('WC'),
            'currency_symbol' => $this->currencySymbol($currency),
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
        echo '<div class="wpa-course-transfer-tools">';
        echo '<button type="button" class="wpa-btn wpa-btn-secondary" id="wpa-import-curriculum">Import curriculum</button>';
        echo '<span>JSON or CSV. Imports create a draft without changing existing courses.</span>';
        echo '<input type="file" id="wpa-curriculum-file" accept=".json,.csv,application/json,text/csv" aria-label="Choose a JSON or CSV curriculum file" hidden>';
        echo '<span id="wpa-course-import-status" role="status" aria-live="polite"></span>';
        echo '</div>';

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
        echo '<p class="wpa-table-scroll-hint">Swipe the course table horizontally to reach all columns and actions.</p>';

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
            echo '<button type="button" class="wpa-btn wpa-btn-secondary wpa-btn-sm" data-duplicate-course="' . esc_attr((string) $cId) . '">Duplicate</button>';
            echo '<details class="wpa-course-export-menu"><summary>Export curriculum</summary><div>';
            echo '<a href="' . esc_url($this->curriculumExportUrl($cId, 'json')) . '">JSON</a>';
            echo '<a href="' . esc_url($this->curriculumExportUrl($cId, 'csv')) . '">CSV</a>';
            echo '</div></details>';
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
        $categories = $this->getCourseCategories();
        $authors = $this->getCourseAuthors();
        $wcData = $this->getWooCommerceProducts($courseId);
        $defaultAuthorId = get_current_user_id();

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
                    'slug'            => '',
                    'description'     => '',
                    'excerpt'         => '',
                    'status'          => 'draft',
                    'visibility'      => 'public',
                    'post_password'   => '',
                    'schedule_enabled'=> false,
                    'schedule_at'     => '',
                    'last_updated'    => '',
                    'author_id'       => $defaultAuthorId,
                    'thumbnail_id'    => 0,
                    'thumbnail_url'   => '',
                    'preview_video_provider' => '',
                    'preview_video_url' => '',
                    'preview_video_attachment_id' => 0,
                    'difficulty_level'=> 'all',
                    'public_course'   => false,
                    'qa_enabled'      => false,
                    'drip_enabled'    => false,
                    'pricing_mode'    => 'paid',
                    'price'           => 0,
                    'sale_price'      => 0,
                    'wc_product_id'   => 0,
                    'category_ids'    => [],
                    'tags'            => [],
                    'what_will_learn' => '',
                    'target_audience' => '',
                    'duration_hours'  => 0,
                    'duration_minutes'=> 0,
                    'materials_included' => '',
                    'requirements'    => '',
                    'attachments'     => [],
                    'cert_enabled'    => false,
                    'cert_template_id'=> 0,
                    'prereq_enabled'  => false,
                    'prereq_course_id'=> 0,
                    'permalink'       => '',
                    'checkout_url'    => '',
                    'wc_products'     => [],
                ],
                'sections'           => [],
                'students'           => [],
                'templates'          => $templates,
                'other_courses'      => $otherCourses,
                'categories'         => $categories,
                'authors'            => $authors,
                'wc_product_options' => $wcData['options'],
                'currency'           => $currency,
                'currency_symbol'    => $this->currencySymbol($currency),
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
                $lessonThumbId = (int) get_post_thumbnail_id((int) $lp->ID);
                $durationSeconds = max(0, (int) get_post_meta($lp->ID, '_wp_academy_video_duration_seconds', true));
                $lessons[] = [
                    'id'                => (int) $lp->ID,
                    'title'             => $lp->post_title,
                    'content'           => $lp->post_content,
                    'status'            => $lp->post_status,
                    'featured_image_id' => $lessonThumbId,
                    'featured_image_url'=> $lessonThumbId > 0 ? (wp_get_attachment_image_url($lessonThumbId, 'medium') ?: '') : '',
                    'video_provider'    => (string) get_post_meta($lp->ID, '_wp_academy_video_provider', true),
                    'video_url'         => (string) get_post_meta($lp->ID, '_wp_academy_video_url', true),
                    'video_attachment_id' => (int) get_post_meta($lp->ID, '_wp_academy_video_attachment_id', true),
                    'video_hours'       => intdiv($durationSeconds, 3600),
                    'video_minutes'     => intdiv($durationSeconds % 3600, 60),
                    'video_seconds'     => $durationSeconds % 60,
                    'materials'         => $this->serializeLessonMaterials((int) $lp->ID),
                    'sort_order'        => (int) get_post_meta($lp->ID, '_wp_academy_sort_order', true) ?: 1,
                    'pricing_mode'      => get_post_meta($lp->ID, '_wp_academy_pricing_mode', true) ?: 'inherit',
                    'price'             => (float) get_post_meta($lp->ID, '_wp_academy_price', true),
                    'drip_enabled'      => get_post_meta($lp->ID, '_wp_academy_drip_enabled', true) === '1',
                    'drip_delay_days'   => (int) get_post_meta($lp->ID, '_wp_academy_drip_delay_days', true),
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
                $questionOrder = (string) get_post_meta($qp->ID, '_wp_academy_quiz_question_order', true);
                $timeUnit = (string) get_post_meta($qp->ID, '_wp_academy_quiz_time_limit_unit', true);
                $quizLayout = (string) get_post_meta($qp->ID, '_wp_academy_quiz_layout', true);
                $quizzes[] = [
                    'id'              => (int) $qp->ID,
                    'title'           => $qp->post_title,
                    'summary'         => (string) ($qp->post_content ?? ''),
                    'pass_percentage' => $quizObj->getPassPercentage(),
                    'attempt_limit'   => $quizObj->getAttemptLimit(),
                    'sort_order'      => max(1, $quizObj->getSortOrder()),
                    'questions'       => $questions,
                    'settings'        => [
                        'question_order'       => in_array($questionOrder, ['random', 'sequential'], true) ? $questionOrder : 'random',
                        'max_questions'        => max(0, (int) get_post_meta($qp->ID, '_wp_academy_quiz_max_questions', true)),
                        'time_limit_enabled'   => get_post_meta($qp->ID, '_wp_academy_quiz_time_limit_enabled', true) === '1',
                        'time_limit_value'     => max(0, (int) get_post_meta($qp->ID, '_wp_academy_quiz_time_limit_value', true)),
                        'time_limit_unit'      => in_array($timeUnit, ['minutes', 'hours'], true) ? $timeUnit : 'minutes',
                        'auto_start'           => get_post_meta($qp->ID, '_wp_academy_quiz_auto_start', true) === '1',
                        'layout'               => in_array($quizLayout, ['single_question', 'full_page'], true) ? $quizLayout : 'single_question',
                        'show_pagination'      => get_post_meta($qp->ID, '_wp_academy_quiz_show_pagination', true) === '1',
                        'reveal_answers'       => get_post_meta($qp->ID, '_wp_academy_quiz_reveal_answers', true) === '1',
                        'hide_prev_button'     => get_post_meta($qp->ID, '_wp_academy_quiz_hide_prev_button', true) === '1',
                        'hide_question_number' => get_post_meta($qp->ID, '_wp_academy_quiz_hide_question_number', true) === '1',
                    ],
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
                'featured_image_original_url' => $sec->getFeaturedImageId() > 0
                    ? (wp_get_attachment_url($sec->getFeaturedImageId()) ?: '')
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

        $wcProducts = $wcData['linked'];
        $postStatus = $post ? (string) $post->post_status : 'draft';
        $postPassword = $post && isset($post->post_password) ? (string) $post->post_password : '';
        $visibility = 'public';
        if ($postStatus === 'private') {
            $visibility = 'private';
        } elseif ($postStatus === 'draft' || $postStatus === 'pending') {
            $visibility = 'draft';
        } elseif ($postPassword !== '') {
            $visibility = 'password';
        }
        $scheduleEnabled = $postStatus === 'future';
        $scheduleAt = '';
        if ($post && isset($post->post_date) && $post->post_date !== '' && $post->post_date !== '0000-00-00 00:00:00' && $scheduleEnabled) {
            $scheduleAt = str_replace(' ', 'T', substr((string) $post->post_date, 0, 16));
        }
        $lastUpdated = '';
        if ($post && isset($post->post_modified) && $post->post_modified !== '' && $post->post_modified !== '0000-00-00 00:00:00') {
            $ts = strtotime((string) $post->post_modified);
            $lastUpdated = $ts ? date('jS F, Y', $ts) : '';
        }

        $categoryIds = [];
        $tags = [];
        if (function_exists('wp_get_object_terms')) {
            $catTerms = wp_get_object_terms($courseId, CoursePostType::TAXONOMY_CATEGORY, ['fields' => 'ids']);
            if (is_array($catTerms)) {
                $categoryIds = array_values(array_map('intval', $catTerms));
            }
            $tagTerms = wp_get_object_terms($courseId, CoursePostType::TAXONOMY_TAG, ['fields' => 'names']);
            if (is_array($tagTerms)) {
                $tags = array_values(array_map('strval', $tagTerms));
            }
        }

        $difficulty = (string) get_post_meta($courseId, '_wp_academy_difficulty_level', true);
        if (!in_array($difficulty, ['all', 'beginner', 'intermediate', 'expert'], true)) {
            $difficulty = 'all';
        }

        return [
            'course' => [
                'id'               => $courseId,
                'title'            => $post ? $post->post_title : '',
                'slug'             => $post && isset($post->post_name) ? (string) $post->post_name : '',
                'description'      => $post ? $post->post_content : '',
                'excerpt'          => $post ? $post->post_excerpt : '',
                'status'           => $postStatus,
                'visibility'       => $visibility,
                'post_password'    => $postPassword,
                'schedule_enabled' => $scheduleEnabled,
                'schedule_at'      => $scheduleAt,
                'last_updated'     => $lastUpdated,
                'author_id'        => $post && isset($post->post_author) ? (int) $post->post_author : $defaultAuthorId,
                'thumbnail_id'     => $thumbId,
                'thumbnail_url'    => $thumbUrl,
                'preview_video_provider' => (string) get_post_meta($courseId, '_wp_academy_preview_video_provider', true),
                'preview_video_url' => (string) get_post_meta($courseId, '_wp_academy_preview_video_url', true),
                'preview_video_attachment_id' => (int) get_post_meta($courseId, '_wp_academy_preview_video_attachment_id', true),
                'difficulty_level' => $difficulty,
                'public_course'    => get_post_meta($courseId, '_wp_academy_public_course', true) === '1',
                'qa_enabled'       => get_post_meta($courseId, '_wp_academy_enable_qa', true) === '1',
                'drip_enabled'     => get_post_meta($courseId, '_wp_academy_drip_enabled', true) === '1',
                'pricing_mode'     => get_post_meta($courseId, '_wp_academy_pricing_mode', true) ?: 'paid',
                'price'            => (float) get_post_meta($courseId, '_wp_academy_price', true),
                'sale_price'       => (float) get_post_meta($courseId, '_wp_academy_sale_price', true),
                'wc_product_id'    => $wcData['linked_id'],
                'category_ids'     => $categoryIds,
                'tags'             => $tags,
                'what_will_learn'  => (string) get_post_meta($courseId, '_wp_academy_what_will_learn', true),
                'target_audience'  => (string) get_post_meta($courseId, '_wp_academy_target_audience', true),
                'duration_hours'   => max(0, (int) get_post_meta($courseId, '_wp_academy_duration_hours', true)),
                'duration_minutes' => max(0, min(59, (int) get_post_meta($courseId, '_wp_academy_duration_minutes', true))),
                'materials_included' => (string) get_post_meta($courseId, '_wp_academy_materials_included', true),
                'requirements'     => (string) get_post_meta($courseId, '_wp_academy_requirements', true),
                'attachments'      => $this->serializeAttachmentMeta($courseId, '_wp_academy_course_attachments'),
                'cert_enabled'     => get_post_meta($courseId, '_wp_academy_certificate_enabled', true) === '1',
                'cert_template_id' => (int) get_post_meta($courseId, '_wp_academy_certificate_template_id', true),
                'prereq_enabled'   => get_post_meta($courseId, '_wp_academy_prerequisite_enabled', true) === '1',
                'prereq_course_id' => (int) get_post_meta($courseId, '_wp_academy_prerequisite_course_id', true),
                'permalink'        => get_permalink($courseId) ?: '',
                'checkout_url'     => \WPAcademy\Application\Frontend\FrontendPagesController::getCheckoutUrl('course', $courseId),
                'wc_products'      => $wcProducts,
            ],
            'sections'           => $sectionsData,
            'students'           => $students,
            'templates'          => $templates,
            'other_courses'      => $otherCourses,
            'categories'         => $categories,
            'authors'            => $authors,
            'wc_product_options' => $wcData['options'],
            'currency'           => $currency,
            'currency_symbol'    => $this->currencySymbol($currency),
        ];
    }

    /**
     * @return array<int, array{id: int, title: string, mime_type: string, url: string}>
     */
    private function serializeAttachmentMeta(int $postId, string $metaKey): array
    {
        $attachmentIds = get_post_meta($postId, $metaKey, true);
        if (!is_array($attachmentIds)) {
            return [];
        }

        $items = [];
        foreach (array_unique(array_map('absint', $attachmentIds)) as $attachmentId) {
            if ($attachmentId <= 0 || get_post_type($attachmentId) !== 'attachment') {
                continue;
            }
            $items[] = [
                'id' => $attachmentId,
                'title' => (string) get_the_title($attachmentId),
                'mime_type' => (string) get_post_mime_type($attachmentId),
                'url' => (string) (function_exists('wp_get_attachment_url') ? (wp_get_attachment_url($attachmentId) ?: '') : ''),
            ];
        }
        return $items;
    }

    private function currencySymbol(string $currency): string
    {
        $map = [
            'USD' => '$',
            'SGD' => 'S$',
            'AUD' => 'A$',
            'EUR' => '€',
            'GBP' => '£',
            'IDR' => 'Rp',
            'MYR' => 'RM',
        ];
        return $map[strtoupper($currency)] ?? strtoupper($currency);
    }

    /**
     * @return array<int, array{id: int, name: string, slug: string}>
     */
    private function getCourseCategories(): array
    {
        if (!function_exists('get_terms')) {
            return [];
        }
        $terms = get_terms([
            'taxonomy'   => CoursePostType::TAXONOMY_CATEGORY,
            'hide_empty' => false,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ]);
        if (!is_array($terms)) {
            return [];
        }
        $result = [];
        foreach ($terms as $term) {
            if (is_object($term) && isset($term->term_id, $term->name, $term->slug)) {
                $result[] = [
                    'id'   => (int) $term->term_id,
                    'name' => (string) $term->name,
                    'slug' => (string) $term->slug,
                ];
            }
        }
        return $result;
    }

    /**
     * @return array<int, array{id: int, name: string, email: string, initials: string}>
     */
    private function getCourseAuthors(): array
    {
        if (!function_exists('get_users')) {
            return [];
        }
        $users = get_users([
            'orderby' => 'display_name',
            'order'   => 'ASC',
            'number'  => 100,
        ]);
        if (!is_array($users)) {
            return [];
        }
        $canAssignOthers = current_user_can('edit_others_academy_courses');
        $currentId = get_current_user_id();
        $result = [];
        foreach ($users as $u) {
            if (!is_object($u) || !isset($u->ID)) {
                continue;
            }
            $uId = (int) $u->ID;
            if (!$canAssignOthers && $uId !== $currentId) {
                continue;
            }
            if (method_exists($u, 'has_cap') && !$u->has_cap('edit_academy_courses') && !$u->has_cap('manage_options')) {
                continue;
            }
            $name = isset($u->display_name) ? (string) $u->display_name : ('User #' . $uId);
            $email = isset($u->user_email) ? (string) $u->user_email : '';
            $result[] = [
                'id'       => $uId,
                'name'     => $name,
                'email'    => $email,
                'initials' => strtoupper(mb_substr($name !== '' ? $name : 'U', 0, 1)),
            ];
        }
        return $result;
    }

    /**
     * @return array{options: array<int, array{id: int, title: string, edit_url: string}>, linked: array<int, array{id: int, title: string, edit_url: string}>, linked_id: int}
     */
    private function getWooCommerceProducts(int $courseId): array
    {
        $options = [];
        $linked = [];
        $linkedId = 0;
        if (!function_exists('WC')) {
            return ['options' => $options, 'linked' => $linked, 'linked_id' => $linkedId];
        }

        $allProducts = get_posts([
            'post_type'      => 'product',
            'post_status'    => ['publish', 'draft', 'private'],
            'posts_per_page' => 200,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ]);
        foreach ($allProducts as $mp) {
            $item = [
                'id'       => (int) $mp->ID,
                'title'    => $mp->post_title,
                'edit_url' => get_edit_post_link($mp->ID, 'raw') ?: '',
            ];
            $options[] = $item;
            if ($courseId > 0 && (int) get_post_meta($mp->ID, '_wp_academy_course_id', true) === $courseId) {
                $linked[] = $item;
                if ($linkedId === 0) {
                    $linkedId = (int) $mp->ID;
                }
            }
        }
        return ['options' => $options, 'linked' => $linked, 'linked_id' => $linkedId];
    }

    private function readImageAttachmentId(string $fieldName): int
    {
        $input = $_POST[$fieldName] ?? 0;
        if (!is_scalar($input)) {
            throw new \InvalidArgumentException('Select a valid featured image.');
        }
        $attachmentId = absint($input);
        if ($attachmentId > 0) {
            $mimeType = get_post_mime_type($attachmentId);
            if (!is_string($mimeType) || strpos($mimeType, 'image/') !== 0 || !current_user_can('edit_post', $attachmentId)) {
                throw new \InvalidArgumentException('Select an image from the Media Library that you are allowed to use.');
            }
        }
        return $attachmentId;
    }

    /**
     * @return array<int>
     */
    private function readAttachmentIds(string $fieldName, int $limit = 30): array
    {
        $raw = isset($_POST[$fieldName]) ? wp_unslash($_POST[$fieldName]) : [];
        if ($raw === '' || $raw === null) {
            return [];
        }
        if (!is_array($raw)) {
            throw new \InvalidArgumentException('Choose valid Media Library attachments.');
        }
        $ids = [];
        foreach ($raw as $entry) {
            if (!is_scalar($entry)) {
                continue;
            }
            $id = absint($entry);
            if ($id <= 0) {
                continue;
            }
            if (get_post_type($id) !== 'attachment' || !current_user_can('edit_post', $id)) {
                throw new \InvalidArgumentException('Select attachments from the Media Library that you are allowed to use.');
            }
            $ids[] = $id;
        }
        $ids = array_values(array_unique($ids));
        if (count($ids) > $limit) {
            throw new \InvalidArgumentException(sprintf('You can attach at most %d files.', $limit));
        }
        return $ids;
    }

    public function ajaxAddCategory(): void
    {
        $this->guardAjax();
        $name = isset($_POST['name']) ? trim(sanitize_text_field(wp_unslash($_POST['name']))) : '';
        if ($name === '') {
            wp_send_json_error(['message' => 'Category name is required.'], 400);
        }
        if (!function_exists('wp_insert_term')) {
            wp_send_json_error(['message' => 'Taxonomies are unavailable.'], 500);
        }
        $existing = term_exists($name, CoursePostType::TAXONOMY_CATEGORY);
        if (is_array($existing) && isset($existing['term_id'])) {
            $termId = (int) $existing['term_id'];
        } elseif (is_numeric($existing) && (int) $existing > 0) {
            $termId = (int) $existing;
        } else {
            $inserted = wp_insert_term($name, CoursePostType::TAXONOMY_CATEGORY);
            if (is_wp_error($inserted)) {
                wp_send_json_error(['message' => $inserted->get_error_message()], 400);
            }
            $termId = (int) ($inserted['term_id'] ?? 0);
        }
        wp_send_json_success([
            'term_id'    => $termId,
            'categories' => $this->getCourseCategories(),
        ]);
    }

    /**
     * @return array<int, array{id: int, title: string, mime_type: string}>
     */
    private function serializeLessonMaterials(int $lessonId): array
    {
        $attachmentIds = get_post_meta($lessonId, '_wp_academy_material_attachment_ids', true);
        if (!is_array($attachmentIds)) {
            return [];
        }

        $materials = [];
        foreach (array_unique(array_map('absint', $attachmentIds)) as $attachmentId) {
            if ($attachmentId <= 0 || get_post_type($attachmentId) !== 'attachment') {
                continue;
            }
            $materials[] = [
                'id' => $attachmentId,
                'title' => (string) get_the_title($attachmentId),
                'mime_type' => (string) get_post_mime_type($attachmentId),
            ];
        }
        return $materials;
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
        $slugInput = isset($_POST['slug']) ? sanitize_title(wp_unslash($_POST['slug'])) : '';
        $description = isset($_POST['description']) ? wp_kses_post(wp_unslash($_POST['description'])) : '';
        $excerpt = isset($_POST['excerpt']) ? sanitize_textarea_field(wp_unslash($_POST['excerpt'])) : '';
        $statusInput = isset($_POST['status']) ? sanitize_key($_POST['status']) : 'draft';
        $visibilityInput = isset($_POST['visibility']) ? sanitize_key($_POST['visibility']) : '';
        $postPassword = isset($_POST['post_password']) ? (string) sanitize_text_field(wp_unslash($_POST['post_password'])) : '';
        $scheduleEnabled = !empty($_POST['schedule_enabled']);
        $scheduleAtInput = isset($_POST['schedule_at']) ? trim(sanitize_text_field(wp_unslash($_POST['schedule_at']))) : '';

        if ($title === '') {
            wp_send_json_error(['message' => 'Course title is required.'], 400);
        }

        // Resolve WordPress post_status and password from status/visibility/schedule inputs.
        $status = 'draft';
        $savedPassword = '';
        if ($statusInput === 'draft') {
            $status = 'draft';
        } elseif ($visibilityInput === 'private') {
            $status = 'private';
        } elseif ($visibilityInput === 'draft') {
            $status = 'draft';
        } elseif ($visibilityInput === 'password') {
            if ($postPassword === '') {
                wp_send_json_error(['message' => 'Enter a password for a password-protected course.'], 400);
            }
            $status = 'publish';
            $savedPassword = $postPassword;
        } elseif ($statusInput === 'publish' || $visibilityInput === 'public') {
            $status = 'publish';
        }

        $postDates = [];
        if ($scheduleEnabled && $scheduleAtInput !== '' && $status !== 'draft') {
            try {
                $tz = function_exists('wp_timezone') ? wp_timezone() : new \DateTimeZone('UTC');
                $dt = new \DateTimeImmutable($scheduleAtInput, $tz);
                $now = new \DateTimeImmutable('now', $tz);
                if ($dt > $now) {
                    $status = 'future';
                }
                $postDates = [
                    'post_date'     => $dt->format('Y-m-d H:i:s'),
                    'post_date_gmt' => $dt->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
                    'edit_date'     => true,
                ];
            } catch (\Exception $e) {
                wp_send_json_error(['message' => 'Enter a valid schedule date and time.'], 400);
            }
        }

        try {
            $previewVideo = $this->readVideoSource('preview_video_provider', 'preview_video_url', 'preview_video_attachment_id');
            $thumbId = $this->readImageAttachmentId('thumbnail_id');
            $attachmentIds = isset($_POST['attachments_present']) ? $this->readAttachmentIds('attachments', 30) : null;
        } catch (\InvalidArgumentException $e) {
            wp_send_json_error(['message' => $e->getMessage()], 400);
        }

        $pricingMode = isset($_POST['pricing_mode']) && sanitize_key($_POST['pricing_mode']) === 'free' ? 'free' : 'paid';
        $price = isset($_POST['price']) && is_numeric($_POST['price']) ? max(0.0, (float) $_POST['price']) : 0.0;
        $salePrice = isset($_POST['sale_price']) && is_numeric($_POST['sale_price']) ? max(0.0, (float) $_POST['sale_price']) : 0.0;
        if ($pricingMode === 'paid' && $salePrice > 0 && $price > 0 && $salePrice >= $price) {
            wp_send_json_error(['message' => 'Sale price must be lower than the regular price.'], 400);
        }

        $authorId = get_current_user_id();
        if (isset($_POST['author_id']) && absint($_POST['author_id']) > 0) {
            $requestedAuthorId = absint($_POST['author_id']);
            if ($requestedAuthorId !== $authorId) {
                if (!current_user_can('edit_others_academy_courses')) {
                    wp_send_json_error(['message' => 'You are not allowed to reassign course author.'], 403);
                }
                if (!function_exists('get_userdata') || !get_userdata($requestedAuthorId)) {
                    wp_send_json_error(['message' => 'Selected author does not exist.'], 400);
                }
                $authorId = $requestedAuthorId;
            }
        }

        $postData = array_merge([
            'post_title'    => $title,
            'post_content'  => $description,
            'post_excerpt'  => $excerpt,
            'post_status'   => $status,
            'post_password' => $savedPassword,
            'post_author'   => $authorId,
        ], $postDates);
        if ($slugInput !== '') {
            $postData['post_name'] = $slugInput;
        }

        if ($courseId > 0) {
            $this->guardCourseOwnership($courseId);
            $postData['ID'] = $courseId;
            $updated = wp_update_post($postData, true);
            if (is_wp_error($updated)) {
                wp_send_json_error(['message' => $updated->get_error_message()], 500);
            }
        } else {
            $postData['post_type'] = CoursePostType::SLUG;
            $created = wp_insert_post($postData, true);
            if (is_wp_error($created)) {
                wp_send_json_error(['message' => $created->get_error_message()], 500);
            }
            $courseId = (int) $created;
        }

        if ($thumbId > 0) {
            set_post_thumbnail($courseId, $thumbId);
        } else {
            delete_post_thumbnail($courseId);
        }
        update_post_meta($courseId, '_wp_academy_preview_video_provider', $previewVideo['provider']);
        update_post_meta($courseId, '_wp_academy_preview_video_url', $previewVideo['url']);
        update_post_meta($courseId, '_wp_academy_preview_video_attachment_id', $previewVideo['attachment_id']);

        $difficultyInput = isset($_POST['difficulty_level']) ? sanitize_key($_POST['difficulty_level']) : 'all';
        $difficulty = in_array($difficultyInput, ['all', 'beginner', 'intermediate', 'expert'], true) ? $difficultyInput : 'all';
        update_post_meta($courseId, '_wp_academy_difficulty_level', $difficulty);
        update_post_meta($courseId, '_wp_academy_public_course', !empty($_POST['public_course']) ? '1' : '0');
        update_post_meta($courseId, '_wp_academy_enable_qa', !empty($_POST['qa_enabled']) ? '1' : '0');
        update_post_meta($courseId, '_wp_academy_drip_enabled', !empty($_POST['drip_enabled']) ? '1' : '0');

        $config = get_option('wp_academy_configuration', []);
        $currency = is_array($config) && !empty($config['default_currency']) ? strtoupper((string) $config['default_currency']) : 'USD';
        update_post_meta($courseId, '_wp_academy_pricing_mode', $pricingMode);
        if ($pricingMode === 'free' || $this->pricingValidator->isValid('paid', (int) round($price * 100), $currency)) {
            update_post_meta($courseId, '_wp_academy_price', $price);
        }
        update_post_meta($courseId, '_wp_academy_sale_price', $pricingMode === 'free' ? 0.0 : $salePrice);

        if (function_exists('WC') && isset($_POST['wc_product_id_present'])) {
            $selectedWcProductId = isset($_POST['wc_product_id']) ? absint($_POST['wc_product_id']) : 0;
            $existingMapped = get_posts([
                'post_type'      => 'product',
                'post_status'    => ['publish', 'draft', 'private'],
                'posts_per_page' => 50,
                'meta_key'       => '_wp_academy_course_id',
                'meta_value'     => $courseId,
            ]);
            foreach ($existingMapped as $mp) {
                if ((int) $mp->ID !== $selectedWcProductId && current_user_can('edit_post', (int) $mp->ID)) {
                    delete_post_meta((int) $mp->ID, '_wp_academy_course_id');
                }
            }
            if ($selectedWcProductId > 0) {
                $wcPost = get_post($selectedWcProductId);
                if ($wcPost && $wcPost->post_type === 'product' && current_user_can('edit_post', $selectedWcProductId)) {
                    update_post_meta($selectedWcProductId, '_wp_academy_item_type', 'course');
                    update_post_meta($selectedWcProductId, '_wp_academy_course_id', $courseId);
                }
            }
        }

        if (function_exists('wp_set_object_terms')) {
            if (isset($_POST['category_ids_present'])) {
                $rawCatIds = isset($_POST['category_ids']) ? wp_unslash($_POST['category_ids']) : [];
                $catIds = is_array($rawCatIds) ? array_values(array_unique(array_filter(array_map('absint', $rawCatIds)))) : [];
                wp_set_object_terms($courseId, $catIds, CoursePostType::TAXONOMY_CATEGORY, false);
            }
            if (isset($_POST['tags_present'])) {
                $rawTags = isset($_POST['tags']) ? wp_unslash($_POST['tags']) : [];
                $tags = [];
                if (is_array($rawTags)) {
                    foreach ($rawTags as $tag) {
                        $clean = trim(sanitize_text_field((string) $tag));
                        if ($clean !== '') {
                            $tags[] = $clean;
                        }
                    }
                }
                wp_set_object_terms($courseId, array_values(array_unique($tags)), CoursePostType::TAXONOMY_TAG, false);
            }
        }

        if (isset($_POST['what_will_learn'])) {
            update_post_meta($courseId, '_wp_academy_what_will_learn', sanitize_textarea_field(wp_unslash($_POST['what_will_learn'])));
        }
        if (isset($_POST['target_audience'])) {
            update_post_meta($courseId, '_wp_academy_target_audience', sanitize_textarea_field(wp_unslash($_POST['target_audience'])));
        }
        if (isset($_POST['duration_hours'])) {
            update_post_meta($courseId, '_wp_academy_duration_hours', max(0, absint($_POST['duration_hours'])));
        }
        if (isset($_POST['duration_minutes'])) {
            update_post_meta($courseId, '_wp_academy_duration_minutes', max(0, min(59, absint($_POST['duration_minutes']))));
        }
        if (isset($_POST['materials_included'])) {
            update_post_meta($courseId, '_wp_academy_materials_included', sanitize_textarea_field(wp_unslash($_POST['materials_included'])));
        }
        if (isset($_POST['requirements'])) {
            update_post_meta($courseId, '_wp_academy_requirements', sanitize_textarea_field(wp_unslash($_POST['requirements'])));
        }
        if ($attachmentIds !== null) {
            update_post_meta($courseId, '_wp_academy_course_attachments', $attachmentIds);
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

    public function ajaxDuplicateCourse(): void
    {
        $this->guardAjax();
        $courseId = isset($_POST['course_id']) ? absint($_POST['course_id']) : 0;
        $this->guardCourseOwnership($courseId);
        $created = $this->emptyCreatedRecords();

        try {
            $source = get_post($courseId);
            if (!$source) {
                throw new \RuntimeException('Course not found.');
            }
            $payload = $this->buildCurriculumPayload($courseId);
            $payload['course']['title'] = mb_substr($source->post_title . ' (Copy)', 0, 255);
            $warnings = [];
            $copyId = $this->createCourseFromCurriculum($payload, $created, $warnings, true);
            foreach (['_wp_academy_certificate_enabled', '_wp_academy_certificate_template_id'] as $metaKey) {
                $metaValue = get_post_meta($courseId, $metaKey, true);
                if ($metaValue !== '') {
                    update_post_meta($copyId, $metaKey, $metaValue);
                }
            }
            wp_send_json_success([
                'course_id' => $copyId,
                'title' => get_the_title($copyId),
                'edit_url' => admin_url('admin.php?page=wp-academy-course-builder&course_id=' . $copyId),
                'warnings' => array_values(array_unique($warnings)),
            ]);
        } catch (\Throwable $e) {
            $cleanupErrors = $this->rollbackCreatedRecords($created);
            $message = $e->getMessage();
            if ($cleanupErrors !== []) {
                $message .= ' Cleanup was incomplete: ' . implode(' ', $cleanupErrors);
            }
            wp_send_json_error(['message' => $message], 400);
        }
    }

    public function ajaxDuplicateSection(): void
    {
        $this->guardAjax();
        $courseId = isset($_POST['course_id']) ? absint($_POST['course_id']) : 0;
        $sectionId = isset($_POST['section_id']) ? absint($_POST['section_id']) : 0;
        $this->guardCourseOwnership($courseId);
        $created = $this->emptyCreatedRecords();

        try {
            $sections = $this->sectionService->getSectionsByCourse($courseId);
            $sectionIndex = -1;
            $maxSortOrder = 0;
            foreach ($sections as $index => $section) {
                $maxSortOrder = max($maxSortOrder, $section->getSortOrder());
                if ($section->getId() === $sectionId) {
                    $sectionIndex = $index;
                }
            }
            if ($sectionIndex < 0) {
                throw new \InvalidArgumentException('Topic does not belong to this course.');
            }

            $curriculum = $this->buildCurriculumPayload($courseId);
            if (!isset($curriculum['sections'][$sectionIndex])) {
                throw new \RuntimeException('Topic curriculum could not be loaded.');
            }
            $topic = $curriculum['sections'][$sectionIndex];
            $topic['title'] = mb_substr($topic['title'] . ' (Copy)', 0, 255);
            $topic['sort_order'] = $maxSortOrder + 1;
            $warnings = [];
            $this->createSectionFromCurriculum($courseId, $topic, $created, $warnings);
            $data = $this->serializeCourse($courseId);
            $data['warnings'] = array_values(array_unique($warnings));
            wp_send_json_success($data);
        } catch (\Throwable $e) {
            $cleanupErrors = $this->rollbackCreatedRecords($created);
            $message = $e->getMessage();
            if ($cleanupErrors !== []) {
                $message .= ' Cleanup was incomplete: ' . implode(' ', $cleanupErrors);
            }
            wp_send_json_error(['message' => $message], 400);
        }
    }

    public function ajaxImportCurriculum(): void
    {
        $this->guardAjax();
        $file = $_FILES['curriculum_file'] ?? null;
        if (!is_array($file) || !isset($file['error'], $file['size'], $file['tmp_name'], $file['name'])
            || !is_int($file['error']) || !is_int($file['size'])
            || !is_string($file['tmp_name']) || !is_string($file['name'])
        ) {
            wp_send_json_error(['message' => 'Choose a JSON or CSV curriculum file.'], 400);
        }
        if ((int) $file['error'] !== UPLOAD_ERR_OK || (int) $file['size'] <= 0 || (int) $file['size'] > 5 * 1024 * 1024) {
            wp_send_json_error(['message' => 'The curriculum file must be uploaded successfully and be 5 MB or smaller.'], 400);
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            wp_send_json_error(['message' => 'The uploaded curriculum file could not be verified.'], 400);
        }
        $format = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!in_array($format, ['json', 'csv'], true)) {
            wp_send_json_error(['message' => 'Choose a JSON or CSV curriculum file.'], 400);
        }
        $contents = file_get_contents($file['tmp_name']);
        if (!is_string($contents)) {
            wp_send_json_error(['message' => 'The uploaded curriculum file could not be read.'], 400);
        }

        $created = $this->emptyCreatedRecords();
        try {
            $payload = $this->curriculumTransferService->decode($contents, $format);
            $warnings = [];
            $courseId = $this->createCourseFromCurriculum($payload, $created, $warnings);
            wp_send_json_success([
                'course_id' => $courseId,
                'title' => get_the_title($courseId),
                'edit_url' => admin_url('admin.php?page=wp-academy-course-builder&course_id=' . $courseId),
                'warnings' => array_values(array_unique($warnings)),
            ]);
        } catch (\Throwable $e) {
            $cleanupErrors = $this->rollbackCreatedRecords($created);
            $message = $e->getMessage();
            if ($cleanupErrors !== []) {
                $message .= ' Cleanup was incomplete: ' . implode(' ', $cleanupErrors);
            }
            wp_send_json_error(['message' => $message], 400);
        }
    }

    public function ajaxExportCurriculum(): void
    {
        $this->guardAjax();
        $courseId = isset($_GET['course_id']) ? absint($_GET['course_id']) : 0;
        $this->guardCourseOwnership($courseId);
        $format = isset($_GET['format']) && is_string($_GET['format']) ? sanitize_key($_GET['format']) : '';
        if (!in_array($format, ['json', 'csv'], true)) {
            wp_die(esc_html__('Choose JSON or CSV format.', 'wp-academy-core'), '', ['response' => 400]);
        }

        try {
            $payload = $this->buildCurriculumPayload($courseId);
            $contents = $format === 'json'
                ? $this->curriculumTransferService->encodeJson($payload)
                : $this->curriculumTransferService->encodeCsv($payload);
        } catch (\Throwable $e) {
            wp_die(esc_html($e->getMessage()), '', ['response' => 400]);
        }

        $title = sanitize_title((string) get_the_title($courseId));
        nocache_headers();
        header('Content-Type: ' . ($format === 'json' ? 'application/json' : 'text/csv') . '; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . ($title !== '' ? $title : 'course') . '-curriculum.' . $format . '"');
        header('X-Content-Type-Options: nosniff');
        echo $contents;
        exit;
    }

    public function ajaxBulkUpdateLessons(): void
    {
        $this->guardAjax();
        $courseId = isset($_POST['course_id']) ? absint($_POST['course_id']) : 0;
        $this->guardCourseOwnership($courseId);
        $lessonIdsRaw = isset($_POST['lesson_ids']) ? wp_unslash($_POST['lesson_ids']) : [];
        $lessonIds = is_array($lessonIdsRaw) ? array_values(array_unique(array_filter(array_map('absint', $lessonIdsRaw)))) : [];
        if ($lessonIds === [] || count($lessonIds) > 100) {
            wp_send_json_error(['message' => 'Select between 1 and 100 lessons.'], 400);
        }

        $attachmentIdsRaw = isset($_POST['attachment_ids']) ? wp_unslash($_POST['attachment_ids']) : [];
        $attachmentIds = is_array($attachmentIdsRaw) ? array_values(array_unique(array_filter(array_map('absint', $attachmentIdsRaw)))) : [];
        if (count($attachmentIds) > 20) {
            wp_send_json_error(['message' => 'Choose no more than 20 files at a time.'], 400);
        }
        foreach ($attachmentIds as $attachmentId) {
            if (get_post_type($attachmentId) !== 'attachment' || !current_user_can('edit_post', $attachmentId)) {
                wp_send_json_error(['message' => 'One or more selected files are not available to this account.'], 403);
            }
        }

        $replaceVideo = !empty($_POST['replace_video']);
        $video = ['provider' => '', 'url' => '', 'attachment_id' => 0];
        if ($replaceVideo) {
            try {
                $video = $this->readVideoSource('video_provider', 'video_url', 'video_attachment_id');
            } catch (\InvalidArgumentException $e) {
                wp_send_json_error(['message' => $e->getMessage()], 400);
            }
            if ($video['provider'] === '') {
                wp_send_json_error(['message' => 'Choose a video source to replace the selected lessons.'], 400);
            }
        }
        if ($attachmentIds === [] && !$replaceVideo) {
            wp_send_json_error(['message' => 'Choose files to add or select a replacement video.'], 400);
        }

        foreach ($lessonIds as $lessonId) {
            if (get_post_type($lessonId) !== LessonPostType::SLUG
                || (int) get_post_meta($lessonId, '_wp_academy_course_id', true) !== $courseId
            ) {
                wp_send_json_error(['message' => 'One or more selected lessons do not belong to this course.'], 403);
            }
        }

        if ($replaceVideo && $video['provider'] === 'self_hosted') {
            if (get_post_type($video['attachment_id']) !== 'attachment'
                || strpos((string) get_post_mime_type($video['attachment_id']), 'video/') !== 0
                || !current_user_can('edit_post', $video['attachment_id'])
            ) {
                wp_send_json_error(['message' => 'Select a video file from the Media Library that you are allowed to use.'], 400);
            }
        }

        foreach ($lessonIds as $lessonId) {
            if ($attachmentIds !== []) {
                $existing = get_post_meta($lessonId, '_wp_academy_material_attachment_ids', true);
                $existingIds = is_array($existing) ? array_map('absint', $existing) : [];
                update_post_meta(
                    $lessonId,
                    '_wp_academy_material_attachment_ids',
                    array_values(array_unique(array_merge($existingIds, $attachmentIds)))
                );
            }
            if ($replaceVideo) {
                update_post_meta($lessonId, '_wp_academy_video_provider', $video['provider']);
                update_post_meta($lessonId, '_wp_academy_video_url', $video['url']);
                update_post_meta($lessonId, '_wp_academy_video_attachment_id', $video['attachment_id']);
            }
        }

        wp_send_json_success($this->serializeCourse($courseId));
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
            $lessonThumbId = isset($_POST['featured_image_id']) ? $this->readImageAttachmentId('featured_image_id') : null;
            $materialIds = isset($_POST['material_ids_present']) ? $this->readAttachmentIds('material_ids', 20) : null;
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
        if ($lessonThumbId !== null) {
            if ($lessonThumbId > 0) {
                set_post_thumbnail($lessonId, $lessonThumbId);
            } else {
                delete_post_thumbnail($lessonId);
            }
        }
        if (isset($_POST['video_hours']) || isset($_POST['video_minutes']) || isset($_POST['video_seconds'])) {
            $vh = max(0, absint($_POST['video_hours'] ?? 0));
            $vm = max(0, min(59, absint($_POST['video_minutes'] ?? 0)));
            $vs = max(0, min(59, absint($_POST['video_seconds'] ?? 0)));
            update_post_meta($lessonId, '_wp_academy_video_duration_seconds', ($vh * 3600) + ($vm * 60) + $vs);
        }
        if ($materialIds !== null) {
            update_post_meta($lessonId, '_wp_academy_material_attachment_ids', $materialIds);
        }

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
        $summary = isset($_POST['summary']) ? sanitize_textarea_field(wp_unslash($_POST['summary'])) : '';
        $passPercentage = isset($_POST['pass_percentage']) ? max(0, min(100, absint($_POST['pass_percentage']))) : 80;
        $attemptRaw = isset($_POST['attempt_limit']) ? trim(sanitize_text_field(wp_unslash($_POST['attempt_limit']))) : '';
        $attemptLimit = $attemptRaw === '' ? null : max(1, absint($attemptRaw));
        $sortOrder = isset($_POST['sort_order']) ? max(1, absint($_POST['sort_order'])) : 1;

        if ($title === '') {
            wp_send_json_error(['message' => 'Quiz title is required.'], 400);
        }

        if ($quizId > 0) {
            wp_update_post([
                'ID'           => $quizId,
                'post_title'   => $title,
                'post_content' => $summary,
                'post_status'  => 'publish',
            ]);
        } else {
            $res = wp_insert_post([
                'post_type'    => QuizPostType::POST_TYPE,
                'post_title'   => $title,
                'post_content' => $summary,
                'post_status'  => 'publish',
                'post_author'  => get_current_user_id(),
            ], true);
            if (is_wp_error($res)) {
                wp_send_json_error(['message' => $res->get_error_message()], 500);
            }
            $quizId = (int) $res;
        }

        $this->quizService->updateQuiz($quizId, $sectionId, $passPercentage, $attemptLimit, $sortOrder);

        $settingsJson = isset($_POST['settings']) ? wp_unslash($_POST['settings']) : '';
        $settings = is_string($settingsJson) && $settingsJson !== '' ? json_decode($settingsJson, true) : null;
        if (is_array($settings)) {
            $qOrder = sanitize_key((string) ($settings['question_order'] ?? 'random'));
            $timeUnit = sanitize_key((string) ($settings['time_limit_unit'] ?? 'minutes'));
            $layout = sanitize_key((string) ($settings['layout'] ?? 'single_question'));
            update_post_meta($quizId, '_wp_academy_quiz_question_order', in_array($qOrder, ['random', 'sequential'], true) ? $qOrder : 'random');
            update_post_meta($quizId, '_wp_academy_quiz_max_questions', max(0, absint($settings['max_questions'] ?? 0)));
            update_post_meta($quizId, '_wp_academy_quiz_time_limit_enabled', !empty($settings['time_limit_enabled']) ? '1' : '0');
            update_post_meta($quizId, '_wp_academy_quiz_time_limit_value', max(0, absint($settings['time_limit_value'] ?? 0)));
            update_post_meta($quizId, '_wp_academy_quiz_time_limit_unit', in_array($timeUnit, ['minutes', 'hours'], true) ? $timeUnit : 'minutes');
            update_post_meta($quizId, '_wp_academy_quiz_auto_start', !empty($settings['auto_start']) ? '1' : '0');
            update_post_meta($quizId, '_wp_academy_quiz_layout', in_array($layout, ['single_question', 'full_page'], true) ? $layout : 'single_question');
            update_post_meta($quizId, '_wp_academy_quiz_show_pagination', !empty($settings['show_pagination']) ? '1' : '0');
            update_post_meta($quizId, '_wp_academy_quiz_reveal_answers', !empty($settings['reveal_answers']) ? '1' : '0');
            update_post_meta($quizId, '_wp_academy_quiz_hide_prev_button', !empty($settings['hide_prev_button']) ? '1' : '0');
            update_post_meta($quizId, '_wp_academy_quiz_hide_question_number', !empty($settings['hide_question_number']) ? '1' : '0');
        }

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

    private function curriculumExportUrl(int $courseId, string $format): string
    {
        return add_query_arg([
            'action' => 'wpa_builder_export_curriculum',
            'nonce' => wp_create_nonce(self::NONCE_ACTION),
            'course_id' => $courseId,
            'format' => $format,
        ], admin_url('admin-ajax.php'));
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCurriculumPayload(int $courseId): array
    {
        $serialized = $this->serializeCourse($courseId);
        $course = $serialized['course'];
        $courseImageId = (int) get_post_thumbnail_id($courseId);
        $previewAttachmentId = (int) $course['preview_video_attachment_id'];
        $payload = [
            'format' => 'wp-academy-curriculum',
            'schema_version' => 1,
            'course' => [
                'title' => $course['title'],
                'description' => $course['description'],
                'excerpt' => $course['excerpt'],
                'pricing_mode' => $course['pricing_mode'],
                'price' => $course['price'],
                'thumbnail_url' => $courseImageId > 0 ? (wp_get_attachment_url($courseImageId) ?: '') : '',
                'preview_video_provider' => $course['preview_video_provider'],
                'preview_video_url' => $course['preview_video_url'],
                'preview_video_media_url' => $previewAttachmentId > 0 ? (wp_get_attachment_url($previewAttachmentId) ?: '') : '',
                'cert_enabled' => $course['cert_enabled'],
            ],
            'sections' => [],
        ];

        foreach ($serialized['sections'] as $section) {
            $topicPreviewAttachmentId = (int) $section['preview_video_attachment_id'];
            $topic = [
                'title' => $section['title'],
                'description' => $section['description'],
                'sort_order' => $section['sort_order'],
                'featured_image_url' => $section['featured_image_original_url'],
                'preview_video_provider' => $section['preview_video_provider'],
                'preview_video_url' => $section['preview_video_url'],
                'preview_video_media_url' => $topicPreviewAttachmentId > 0 ? (wp_get_attachment_url($topicPreviewAttachmentId) ?: '') : '',
                'lessons' => [],
                'quizzes' => [],
            ];
            foreach ($section['lessons'] as $lesson) {
                $lessonVideoAttachmentId = (int) $lesson['video_attachment_id'];
                $materials = [];
                foreach ($lesson['materials'] as $material) {
                    $url = wp_get_attachment_url((int) $material['id']);
                    if ($url) {
                        $materials[] = ['url' => $url, 'title' => $material['title']];
                    }
                }
                $topic['lessons'][] = [
                    'title' => $lesson['title'],
                    'content' => $lesson['content'],
                    'status' => $lesson['status'],
                    'sort_order' => $lesson['sort_order'],
                    'pricing_mode' => $lesson['pricing_mode'],
                    'price' => $lesson['price'],
                    'drip_enabled' => $lesson['drip_enabled'],
                    'drip_delay_days' => $lesson['drip_delay_days'],
                    'video_provider' => $lesson['video_provider'],
                    'video_url' => $lesson['video_url'],
                    'video_media_url' => $lessonVideoAttachmentId > 0 ? (wp_get_attachment_url($lessonVideoAttachmentId) ?: '') : '',
                    'materials' => $materials,
                ];
            }
            foreach ($section['quizzes'] as $quiz) {
                $topic['quizzes'][] = [
                    'title' => $quiz['title'],
                    'sort_order' => $quiz['sort_order'],
                    'pass_percentage' => $quiz['pass_percentage'],
                    'attempt_limit' => $quiz['attempt_limit'],
                    'questions' => array_map(static function (array $question): array {
                        return [
                            'question_type' => $question['question_type'],
                            'question_text' => $question['question_text'],
                            'points' => $question['points'],
                            'options' => array_map(static function (array $option): array {
                                return [
                                    'option_text' => $option['option_text'],
                                    'is_correct' => $option['is_correct'],
                                ];
                            }, $question['options']),
                        ];
                    }, $quiz['questions']),
                ];
            }
            $payload['sections'][] = $topic;
        }

        return $this->curriculumTransferService->decode(
            $this->curriculumTransferService->encodeJson($payload),
            'json'
        );
    }

    /**
     * @return array{courses: array<int>, sections: array<int>, lessons: array<int>, quizzes: array<int>}
     */
    private function emptyCreatedRecords(): array
    {
        return ['courses' => [], 'sections' => [], 'lessons' => [], 'quizzes' => []];
    }

    /**
     * @param array<string, mixed> $curriculum
     * @param array{courses: array<int>, sections: array<int>, lessons: array<int>, quizzes: array<int>} $created
     * @param array<int, string> $warnings
     */
    private function createCourseFromCurriculum(array $curriculum, array &$created, array &$warnings, bool $isDuplicate = false): int
    {
        $course = $curriculum['course'];
        $courseId = wp_insert_post([
            'post_type' => CoursePostType::SLUG,
            'post_title' => sanitize_text_field($course['title']),
            'post_content' => wp_kses_post($course['description']),
            'post_excerpt' => sanitize_textarea_field($course['excerpt']),
            'post_status' => 'draft',
            'post_author' => get_current_user_id(),
        ], true);
        if (is_wp_error($courseId)) {
            throw new \RuntimeException('Course could not be created: ' . $courseId->get_error_message());
        }
        $courseId = (int) $courseId;
        $created['courses'][] = $courseId;

        $pricingMode = $course['pricing_mode'];
        $price = (float) $course['price'];
        $config = get_option('wp_academy_configuration', []);
        $currency = is_array($config) && !empty($config['default_currency']) ? strtoupper((string) $config['default_currency']) : 'USD';
        if ($pricingMode === 'paid' && !$this->pricingValidator->isValid('paid', (int) round($price * 100), $currency)) {
            throw new \InvalidArgumentException('The course price is not valid for the current currency settings.');
        }
        update_post_meta($courseId, '_wp_academy_pricing_mode', $pricingMode);
        update_post_meta($courseId, '_wp_academy_price', $pricingMode === 'free' ? 0 : $price);

        $imageId = $this->resolveCurriculumAttachment($course['thumbnail_url'], 'image/', $warnings, 'Course featured image');
        if ($imageId > 0) {
            set_post_thumbnail($courseId, $imageId);
        }
        $previewVideo = $this->resolveCurriculumVideo([
            'provider' => $course['preview_video_provider'],
            'url' => $course['preview_video_url'],
            'media_url' => $course['preview_video_media_url'],
        ], $warnings, 'Course preview');
        update_post_meta($courseId, '_wp_academy_preview_video_provider', $previewVideo['provider']);
        update_post_meta($courseId, '_wp_academy_preview_video_url', $previewVideo['url']);
        update_post_meta($courseId, '_wp_academy_preview_video_attachment_id', $previewVideo['attachment_id']);
        update_post_meta($courseId, '_wp_academy_certificate_enabled', '0');
        if (!empty($course['cert_enabled']) && !$isDuplicate) {
            $warnings[] = 'Certificate issuance was disabled because certificate templates are not included in curriculum files.';
        }

        foreach ($curriculum['sections'] as $section) {
            $this->createSectionFromCurriculum($courseId, $section, $created, $warnings);
        }
        return $courseId;
    }

    /**
     * @param array<string, mixed> $topic
     * @param array{courses: array<int>, sections: array<int>, lessons: array<int>, quizzes: array<int>} $created
     * @param array<int, string> $warnings
     */
    private function createSectionFromCurriculum(int $courseId, array $topic, array &$created, array &$warnings): int
    {
        $imageId = $this->resolveCurriculumAttachment($topic['featured_image_url'], 'image/', $warnings, 'Topic featured image');
        $previewVideo = $this->resolveCurriculumVideo([
            'provider' => $topic['preview_video_provider'],
            'url' => $topic['preview_video_url'],
            'media_url' => $topic['preview_video_media_url'],
        ], $warnings, 'Topic preview');
        $section = $this->sectionService->createSection(
            $courseId,
            sanitize_text_field($topic['title']),
            sanitize_textarea_field($topic['description']),
            (int) $topic['sort_order'],
            [
                'featured_image_id' => $imageId,
                'preview_video_provider' => $previewVideo['provider'],
                'preview_video_url' => $previewVideo['url'],
                'preview_video_attachment_id' => $previewVideo['attachment_id'],
            ]
        );
        $sectionId = $section->getId();
        $created['sections'][] = $sectionId;

        foreach ($topic['lessons'] as $lesson) {
            $lessonVideo = $this->resolveCurriculumVideo([
                'provider' => $lesson['video_provider'],
                'url' => $lesson['video_url'],
                'media_url' => $lesson['video_media_url'],
            ], $warnings, 'Lesson video');
            $lessonId = wp_insert_post([
                'post_type' => LessonPostType::SLUG,
                'post_title' => sanitize_text_field($lesson['title']),
                'post_content' => wp_kses_post($lesson['content']),
                'post_status' => 'draft',
                'post_author' => get_current_user_id(),
            ], true);
            if (is_wp_error($lessonId)) {
                throw new \RuntimeException('Lesson could not be created: ' . $lessonId->get_error_message());
            }
            $lessonId = (int) $lessonId;
            $created['lessons'][] = $lessonId;
            update_post_meta($lessonId, '_wp_academy_course_id', $courseId);
            update_post_meta($lessonId, '_wp_academy_section_id', $sectionId);
            update_post_meta($lessonId, '_wp_academy_sort_order', (int) $lesson['sort_order']);
            update_post_meta($lessonId, '_wp_academy_pricing_mode', $lesson['pricing_mode']);
            update_post_meta($lessonId, '_wp_academy_price', (float) $lesson['price']);
            update_post_meta($lessonId, '_wp_academy_drip_enabled', $lesson['drip_enabled'] ? '1' : '0');
            update_post_meta($lessonId, '_wp_academy_drip_delay_days', (int) $lesson['drip_delay_days']);
            update_post_meta($lessonId, '_wp_academy_video_provider', $lessonVideo['provider']);
            update_post_meta($lessonId, '_wp_academy_video_url', $lessonVideo['url']);
            update_post_meta($lessonId, '_wp_academy_video_attachment_id', $lessonVideo['attachment_id']);

            $materialIds = [];
            foreach ($lesson['materials'] as $material) {
                $materialId = $this->resolveCurriculumAttachment($material['url'], '', $warnings, 'Lesson material');
                if ($materialId > 0) {
                    $materialIds[] = $materialId;
                }
            }
            if ($materialIds !== []) {
                update_post_meta($lessonId, '_wp_academy_material_attachment_ids', array_values(array_unique($materialIds)));
            }
        }

        foreach ($topic['quizzes'] as $quizData) {
            $quiz = $this->quizService->createQuiz(
                $sectionId,
                (int) $quizData['pass_percentage'],
                $quizData['attempt_limit'] === null ? null : (int) $quizData['attempt_limit'],
                (int) $quizData['sort_order']
            );
            $quizId = $quiz->getId();
            $created['quizzes'][] = $quizId;
            $updatedQuiz = wp_update_post([
                'ID' => $quizId,
                'post_title' => sanitize_text_field($quizData['title']),
                'post_status' => 'draft',
                'post_author' => get_current_user_id(),
            ], true);
            if (is_wp_error($updatedQuiz)) {
                throw new \RuntimeException('Quiz could not be updated: ' . $updatedQuiz->get_error_message());
            }
            foreach ($quizData['questions'] as $questionIndex => $questionData) {
                $question = $this->questionService->createQuestion(
                    $quizId,
                    $questionData['question_type'],
                    sanitize_textarea_field($questionData['question_text']),
                    (int) $questionData['points'],
                    $questionIndex + 1
                );
                foreach ($questionData['options'] as $optionIndex => $optionData) {
                    $this->questionOptionService->createOption(
                        $question->getId(),
                        sanitize_text_field($optionData['option_text']),
                        (bool) $optionData['is_correct'],
                        $optionIndex + 1
                    );
                }
            }
        }

        return $sectionId;
    }

    /**
     * @param array<string, string> $video
     * @param array<int, string> $warnings
     * @return array{provider: string, url: string, attachment_id: int}
     */
    private function resolveCurriculumVideo(array $video, array &$warnings, string $label): array
    {
        $provider = sanitize_key($video['provider']);
        $url = (string) $video['url'];
        if ($provider === '') {
            return ['provider' => '', 'url' => '', 'attachment_id' => 0];
        }
        if ($provider === 'self_hosted') {
            $attachmentId = $this->resolveCurriculumAttachment($video['media_url'], 'video/', $warnings, $label);
            return $attachmentId > 0
                ? ['provider' => 'self_hosted', 'url' => '', 'attachment_id' => $attachmentId]
                : ['provider' => '', 'url' => '', 'attachment_id' => 0];
        }
        if (!VideoMediaRenderer::isSupportedSource($provider, $url, 0)) {
            throw new \InvalidArgumentException($label . ' has an unsupported video provider or URL.');
        }
        return ['provider' => $provider, 'url' => esc_url_raw($url, ['https']), 'attachment_id' => 0];
    }

    /**
     * @param array<int, string> $warnings
     */
    private function resolveCurriculumAttachment(string $url, string $requiredMimePrefix, array &$warnings, string $label): int
    {
        if ($url === '') {
            return 0;
        }
        $safeUrl = esc_url_raw($url, ['http', 'https']);
        $attachmentId = $safeUrl !== '' ? (int) attachment_url_to_postid($safeUrl) : 0;
        $mimeType = $attachmentId > 0 ? (string) get_post_mime_type($attachmentId) : '';
        if ($attachmentId <= 0 || get_post_type($attachmentId) !== 'attachment'
            || ($requiredMimePrefix !== '' && strpos($mimeType, $requiredMimePrefix) !== 0)
        ) {
            $warnings[] = $label . ' was skipped because its media URL does not match a valid local Media Library item.';
            return 0;
        }
        return $attachmentId;
    }

    /**
     * @param array{courses: array<int>, sections: array<int>, lessons: array<int>, quizzes: array<int>} $created
     * @return array<int, string>
     */
    private function rollbackCreatedRecords(array $created): array
    {
        $errors = [];
        foreach ($created['quizzes'] as $quizId) {
            $questions = [];
            try {
                $questions = $this->questionService->getQuestionsByQuiz($quizId);
            } catch (\Throwable $e) {
                $errors[] = 'Quiz questions could not be loaded for cleanup: ' . $e->getMessage();
            }
            foreach ($questions as $question) {
                $options = [];
                try {
                    $options = $this->questionOptionService->getOptionsByQuestion($question->getId());
                } catch (\Throwable $e) {
                    $errors[] = 'Quiz answer options could not be loaded for cleanup: ' . $e->getMessage();
                }
                foreach ($options as $option) {
                    try {
                        $this->questionOptionService->deleteOption($option->getId());
                    } catch (\Throwable $e) {
                        $errors[] = 'A partially created answer option could not be removed: ' . $e->getMessage();
                    }
                }
                try {
                    $this->questionService->deleteQuestion($question->getId());
                } catch (\Throwable $e) {
                    $errors[] = 'A partially created question could not be removed: ' . $e->getMessage();
                }
            }
            if (!wp_delete_post($quizId, true)) {
                $errors[] = 'A partially created quiz could not be removed.';
            }
        }
        foreach ($created['lessons'] as $lessonId) {
            if (!wp_delete_post($lessonId, true)) {
                $errors[] = 'A partially created lesson could not be removed.';
            }
        }
        foreach ($created['sections'] as $sectionId) {
            try {
                $this->sectionService->deleteSection($sectionId);
            } catch (\Throwable $e) {
                $errors[] = 'A partially created topic could not be removed: ' . $e->getMessage();
            }
        }
        foreach ($created['courses'] as $courseId) {
            if (!wp_delete_post($courseId, true)) {
                $errors[] = 'A partially created course could not be removed.';
            }
        }
        return $errors;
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
