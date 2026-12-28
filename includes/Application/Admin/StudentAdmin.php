<?php
/**
 * Student Admin Controller.
 *
 * @package WPAcademy\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Application\Admin;

use WPAcademy\Application\Certificate\CertificateGenerationService;
use WPAcademy\Application\Certificate\CertificateService;
use WPAcademy\Application\Completion\CourseCompletionService;
use WPAcademy\Application\Configuration\ConfigurationService;
use WPAcademy\Application\Enrollment\EnrollmentService;
use WPAcademy\Application\Entitlement\EntitlementService;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Application\Purchase\PurchaseService;
use WPAcademy\Application\Quiz\QuizAttemptService;
use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;
use WPAcademy\Domain\Purchase\PurchaseRepositoryInterface;
use WPAcademy\Domain\Quiz\QuestionOptionRepositoryInterface;
use WPAcademy\Domain\Quiz\QuestionRepositoryInterface;
use WPAcademy\Domain\Quiz\QuizAttemptAnswerRepositoryInterface;

class StudentAdmin
{
    private EnrollmentService $enrollmentService;
    private PurchaseRepositoryInterface $purchaseRepository;
    private EntitlementService $entitlementService;
    private ProgressService $progressService;
    private QuizAttemptService $quizAttemptService;
    private CertificateService $certificateService;
    private CourseCompletionService $completionService;
    private ConfigurationService $configurationService;
    private ?PurchaseService $purchaseService;
    private ?CertificateGenerationService $certificateGenerationService;
    private ?QuizAttemptAnswerRepositoryInterface $answerRepository;
    private ?QuestionRepositoryInterface $questionRepository;
    private ?QuestionOptionRepositoryInterface $questionOptionRepository;

    /** @var array<int, array{type: string, message: string}> */
    private array $notices = [];

    public function __construct(
        EnrollmentService $enrollmentService,
        PurchaseRepositoryInterface $purchaseRepository,
        EntitlementService $entitlementService,
        ProgressService $progressService,
        QuizAttemptService $quizAttemptService,
        CertificateService $certificateService,
        CourseCompletionService $completionService,
        ConfigurationService $configurationService,
        ?PurchaseService $purchaseService = null,
        ?CertificateGenerationService $certificateGenerationService = null,
        ?QuizAttemptAnswerRepositoryInterface $answerRepository = null,
        ?QuestionRepositoryInterface $questionRepository = null,
        ?QuestionOptionRepositoryInterface $questionOptionRepository = null
    ) {
        $this->enrollmentService = $enrollmentService;
        $this->purchaseRepository = $purchaseRepository;
        $this->entitlementService = $entitlementService;
        $this->progressService = $progressService;
        $this->quizAttemptService = $quizAttemptService;
        $this->certificateService = $certificateService;
        $this->completionService = $completionService;
        $this->configurationService = $configurationService;
        $this->purchaseService = $purchaseService;
        $this->certificateGenerationService = $certificateGenerationService;
        $this->answerRepository = $answerRepository;
        $this->questionRepository = $questionRepository;
        $this->questionOptionRepository = $questionOptionRepository;
    }

    /**
     * Render the main students list page.
     *
     * @return void
     */
    public function renderStudentList(): void
    {
        if (!current_user_can('manage_academy_students')) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'wp-academy-core'));
        }

        if (function_exists('wp_enqueue_style')) {
            wp_enqueue_style(
                'wp-academy-admin-dashboard',
                plugin_dir_url(dirname(__DIR__, 2)) . 'assets/css/admin-dashboard.css',
                [],
                '2.0.0'
            );
        }

        if (!class_exists('WP_List_Table')) {
            require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
        }

        $search = isset($_GET['s']) ? trim(sanitize_text_field(wp_unslash($_GET['s']))) : '';
        $roleFilter = isset($_GET['role']) ? sanitize_key($_GET['role']) : '';

        $listTable = new class($this->enrollmentService, $this->configurationService, $search, $roleFilter) extends \WP_List_Table {
            private EnrollmentService $enrollmentService;
            private ConfigurationService $configurationService;
            private string $search;
            private string $roleFilter;

            public function __construct(
                EnrollmentService $enrollmentService,
                ConfigurationService $configurationService,
                string $search,
                string $roleFilter
            ) {
                parent::__construct([
                    'singular' => 'student',
                    'plural'   => 'students',
                    'ajax'     => false,
                ]);
                $this->enrollmentService = $enrollmentService;
                $this->configurationService = $configurationService;
                $this->search = $search;
                $this->roleFilter = $roleFilter;
            }

            public function get_columns(): array
            {
                return [
                    'student'     => 'Student',
                    'email'       => 'Email',
                    'role'        => 'Role',
                    'enrollments' => 'Enrollments',
                    'actions'     => 'Actions',
                ];
            }

            public function no_items(): void
            {
                esc_html_e('No users match the current filter. Adjust the search or role filter.', 'wp-academy-core');
            }

            public function prepare_items(): void
            {
                $config = $this->configurationService->getConfiguration();
                $perPage = (int) $config->get('admin_items_per_page', 20);
                $perPage = max(5, min(100, $perPage));
                $currentPage = $this->get_pagenum();

                $args = [
                    'number' => $perPage,
                    'offset' => ($currentPage - 1) * $perPage,
                    'fields' => ['ID', 'display_name', 'user_email'],
                ];

                if ($this->roleFilter !== '') {
                    $args['role'] = $this->roleFilter;
                }

                if ($this->search !== '') {
                    $args['search'] = '*' . $this->search . '*';
                    $args['search_columns'] = ['user_login', 'user_email', 'display_name'];
                }

                $userQuery = new \WP_User_Query($args);
                $users = $userQuery->get_results();
                $totalItems = $userQuery->get_total();

                $userIds = [];
                foreach ($users as $user) {
                    $userIds[] = (int) $user->ID;
                }

                $counts = !empty($userIds) ? $this->enrollmentService->getEnrollmentCounts($userIds) : [];

                $items = [];
                foreach ($users as $user) {
                    $userData = get_userdata((int) $user->ID);
                    $roles = $userData ? implode(', ', (array) $userData->roles) : '';
                    $items[] = [
                        'id'           => (int) $user->ID,
                        'display_name' => $user->display_name,
                        'email'        => $user->user_email,
                        'role'         => $roles,
                        'enrollments'  => $counts[(int) $user->ID] ?? 0,
                    ];
                }

                $this->items = $items;
                $this->_column_headers = [$this->get_columns(), [], []];

                $this->set_pagination_args([
                    'total_items' => $totalItems,
                    'per_page'    => $perPage,
                    'total_pages' => (int) ceil($totalItems / $perPage),
                ]);
            }

            protected function column_student(array $item): string
            {
                $detailUrl = add_query_arg([
                    'page'    => 'wp-academy-student',
                    'user_id' => $item['id'],
                ], admin_url('admin.php'));

                return '<a href="' . esc_url($detailUrl) . '"><strong>' . esc_html($item['display_name']) . '</strong></a>';
            }

            protected function column_email(array $item): string
            {
                return esc_html($item['email']);
            }

            protected function column_role(array $item): string
            {
                return esc_html($item['role']);
            }

            protected function column_enrollments(array $item): string
            {
                return esc_html((string) $item['enrollments']);
            }

            protected function column_actions(array $item): string
            {
                $detailUrl = add_query_arg([
                    'page'    => 'wp-academy-student',
                    'user_id' => $item['id'],
                ], admin_url('admin.php'));

                return sprintf('<a href="%s" class="button">View Details</a>', esc_url($detailUrl));
            }
        };

        $listTable->prepare_items();

        echo '<div class="wrap wpa-admin-wrap">';
        AdminLayout::renderHeader('wp-academy-students', __('Student Management', 'wp-academy-core'), __('Search users, inspect learning activity, enroll students manually, and manage access.', 'wp-academy-core'));
        echo '<form method="get" action="' . esc_url(admin_url('admin.php')) . '" class="wpa-filter-bar">';
        echo '<input type="hidden" name="page" value="wp-academy-students">';
        echo '<label for="wpa-student-search" class="screen-reader-text">' . esc_html__('Search users', 'wp-academy-core') . '</label>';
        echo '<input type="search" id="wpa-student-search" name="s" value="' . esc_attr($search) . '" placeholder="' . esc_attr__('Search name or email...', 'wp-academy-core') . '">';
        echo '<label for="wpa-student-role" class="screen-reader-text">' . esc_html__('Filter by role', 'wp-academy-core') . '</label>';
        echo '<select id="wpa-student-role" name="role">';
        $roleOptions = [
            ''              => __('All roles', 'wp-academy-core'),
            'student'       => __('Student', 'wp-academy-core'),
            'customer'      => __('Customer (WooCommerce)', 'wp-academy-core'),
            'subscriber'    => __('Subscriber', 'wp-academy-core'),
            'instructor'    => __('Instructor', 'wp-academy-core'),
            'administrator' => __('Administrator', 'wp-academy-core'),
        ];
        foreach ($roleOptions as $val => $label) {
            echo '<option value="' . esc_attr($val) . '" ' . selected($roleFilter, $val, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select>';
        echo '<button type="submit" class="button">' . esc_html__('Filter', 'wp-academy-core') . '</button>';
        if ($search !== '' || $roleFilter !== '') {
            echo '<a href="' . esc_url(admin_url('admin.php?page=wp-academy-students')) . '" class="button">' . esc_html__('Reset', 'wp-academy-core') . '</a>';
        }
        echo '</form>';
        echo '<div class="wpa-table-scroll">';
        $listTable->display();
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render the student detail page.
     *
     * @return void
     */
    public function renderStudentDetail(): void
    {
        if (!current_user_can('manage_academy_students')) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'wp-academy-core'));
        }

        if (!isset($_GET['user_id'])) {
            wp_die(esc_html__('Invalid user ID.', 'wp-academy-core'));
        }

        $userId = absint($_GET['user_id']);
        if ($userId <= 0) {
            wp_die(esc_html__('Invalid user ID.', 'wp-academy-core'));
        }

        $user = get_userdata($userId);
        if (!$user) {
            wp_die(esc_html__('Student not found.', 'wp-academy-core'));
        }

        if (function_exists('wp_enqueue_style')) {
            wp_enqueue_style(
                'wp-academy-admin-dashboard',
                plugin_dir_url(dirname(__DIR__, 2)) . 'assets/css/admin-dashboard.css',
                [],
                '2.0.0'
            );
        }

        $this->notices = [];
        $this->handleMutations($userId);

        $enrollments = $this->enrollmentService->getEnrollmentsForStudent($userId);
        $purchases = $this->purchaseRepository->findByUser($userId);
        $entitlements = $this->entitlementService->findByUserId($userId);
        $progressRecords = $this->progressService->findByUserId($userId);
        $quizAttempts = $this->quizAttemptService->findByUserId($userId);
        $certificates = $this->certificateService->findByUserId($userId);
        $completions = $this->completionService->findByUserId($userId);

        $courses = function_exists('get_posts') ? get_posts([
            'post_type'      => CoursePostType::SLUG,
            'post_status'    => ['publish', 'draft'],
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ]) : [];
        $lessons = function_exists('get_posts') ? get_posts([
            'post_type'      => LessonPostType::SLUG,
            'post_status'    => ['publish', 'draft'],
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ]) : [];

        $rolesLabel = !empty($user->roles) ? implode(', ', (array) $user->roles) : 'none';
        $backUrl = admin_url('admin.php?page=wp-academy-students');

        echo '<div class="wrap wpa-admin-wrap">';
        $backBtn = '<a href="' . esc_url($backUrl) . '" class="wpa-btn wpa-btn-secondary wpa-btn-sm">&larr; ' . esc_html__('Back to Students', 'wp-academy-core') . '</a>';
        if (class_exists(AdminLayout::class)) {
            AdminLayout::renderHeader('wp-academy-student', sprintf('Student Details: %s', $user->display_name), sprintf('Email: %s | Roles: %s', $user->user_email, $rolesLabel), $backBtn);
        } else {
            echo '<h1>' . esc_html(sprintf('Student Details: %s', $user->display_name)) . '</h1>';
        }
        echo '<p class="screen-reader-text"><strong>Email:</strong> ' . esc_html($user->user_email) . '</p>';

        foreach ($this->notices as $notice) {
            $class = $notice['type'] === 'error' ? 'wpa-inline-notice wpa-notice-error' : 'wpa-inline-notice wpa-notice-success';
            echo '<div class="' . esc_attr($class) . '" role="status">' . esc_html($notice['message']) . '</div>';
        }

        $this->renderEnrollmentsSection($enrollments, $userId, $courses);
        $this->renderPurchasesSection($purchases, $userId, $courses, $lessons);
        $this->renderEntitlementsSection($entitlements, $userId, $courses, $lessons);
        $this->renderProgressSection($progressRecords);
        $this->renderQuizAttemptsSection($quizAttempts, $userId);
        $this->renderCertificatesSection($certificates);
        $this->renderCompletionsSection($completions, $userId, $courses);

        echo '</div>';
    }

    private function addNotice(string $type, string $message): void
    {
        $this->notices[] = ['type' => $type, 'message' => $message];
        add_action('admin_notices', function () use ($type, $message) {
            $class = $type === 'error' ? 'notice notice-error' : 'notice notice-success';
            echo '<div class="' . esc_attr($class) . '"><p>' . esc_html($message) . '</p></div>';
        });
    }

    /**
     * Handle enrollment and administrative mutations with nonce and ownership checks.
     */
    private function handleMutations(int $studentId): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        if (isset($_POST['wp_academy_enrollment_action']) && $_POST['wp_academy_enrollment_action'] === 'update_status') {
            if (!isset($_POST['wp_academy_student_nonce']) || !wp_verify_nonce($_POST['wp_academy_student_nonce'], 'update_enrollment_' . $studentId)) {
                $this->addNotice('error', 'Security check failed.');
                return;
            }

            if (!isset($_POST['enrollment_id'], $_POST['enrollment_status'])) {
                return;
            }

            $enrollmentId = absint($_POST['enrollment_id']);
            $newStatus = sanitize_text_field(wp_unslash($_POST['enrollment_status']));

            try {
                $enrollment = $this->enrollmentService->getEnrollment($enrollmentId);
                if ($enrollment->getUserId() !== $studentId) {
                    throw new \RuntimeException('Enrollment does not belong to this student.');
                }
                $this->enrollmentService->updateStatus($enrollmentId, $newStatus);
                $this->addNotice('success', 'Enrollment status updated.');
            } catch (\Throwable $e) {
                $this->addNotice('error', $e->getMessage());
            }
            return;
        }

        $action = isset($_POST['wp_academy_student_action']) ? sanitize_key($_POST['wp_academy_student_action']) : '';
        if ($action === '') {
            return;
        }

        if (!isset($_POST['wp_academy_student_action_nonce']) || !wp_verify_nonce($_POST['wp_academy_student_action_nonce'], 'student_action_' . $studentId)) {
            $this->addNotice('error', 'Security check failed.');
            return;
        }

        try {
            switch ($action) {
                case 'manual_enroll':
                    $courseId = isset($_POST['course_id']) ? absint($_POST['course_id']) : 0;
                    $status = isset($_POST['enrollment_status']) ? sanitize_key($_POST['enrollment_status']) : 'active';
                    if (!in_array($status, ['active', 'suspended', 'cancelled'], true)) {
                        $status = 'active';
                    }
                    $this->enrollmentService->enroll($studentId, $courseId, $status);
                    $this->addNotice('success', 'Student enrolled in course.');
                    break;

                case 'grant_entitlement':
                    $resourceType = isset($_POST['resource_type']) ? sanitize_key($_POST['resource_type']) : 'course';
                    $resourceId = $resourceType === 'lesson'
                        ? (isset($_POST['lesson_id']) ? absint($_POST['lesson_id']) : 0)
                        : (isset($_POST['course_id']) ? absint($_POST['course_id']) : 0);
                    $expiresRaw = isset($_POST['expires_at']) ? trim(sanitize_text_field(wp_unslash($_POST['expires_at']))) : '';
                    $expiresAt = null;
                    if ($expiresRaw !== '') {
                        $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $expiresRaw);
                        if (!$parsed) {
                            throw new \InvalidArgumentException('Expiration date must use YYYY-MM-DD format.');
                        }
                        $expiresAt = $parsed->setTime(23, 59, 59);
                    }
                    $this->entitlementService->grantAdmin($studentId, $resourceType, $resourceId, $expiresAt);
                    $this->addNotice('success', 'Entitlement granted.');
                    break;

                case 'suspend_entitlement':
                case 'revoke_entitlement':
                    $entitlementId = isset($_POST['entitlement_id']) ? absint($_POST['entitlement_id']) : 0;
                    $target = null;
                    foreach ($this->entitlementService->findByUserId($studentId) as $ent) {
                        if ((int) $ent->getId() === $entitlementId) {
                            $target = $ent;
                            break;
                        }
                    }
                    if ($target === null) {
                        throw new \RuntimeException('Entitlement not found for this student.');
                    }
                    if ($action === 'suspend_entitlement') {
                        $this->entitlementService->suspend($target);
                        $this->addNotice('success', 'Entitlement suspended.');
                    } else {
                        $this->entitlementService->revoke($target);
                        $this->addNotice('success', 'Entitlement revoked.');
                    }
                    break;

                case 'record_purchase':
                    if ($this->purchaseService === null) {
                        throw new \RuntimeException('Purchase service is unavailable.');
                    }
                    $productType = isset($_POST['product_type']) ? sanitize_key($_POST['product_type']) : 'course';
                    $productId = $productType === 'lesson'
                        ? (isset($_POST['lesson_id']) ? absint($_POST['lesson_id']) : 0)
                        : (isset($_POST['course_id']) ? absint($_POST['course_id']) : 0);
                    $amountRaw = isset($_POST['amount']) ? sanitize_text_field(wp_unslash($_POST['amount'])) : '0';
                    $amountMinorUnits = (int) round(max(0.0, (float) $amountRaw) * 100);
                    $currency = strtoupper(sanitize_text_field(wp_unslash($_POST['currency'] ?? 'USD')));
                    $status = sanitize_key($_POST['purchase_status'] ?? 'completed');
                    $provider = sanitize_key($_POST['provider'] ?? 'manual');
                    $reference = isset($_POST['provider_reference']) ? trim(sanitize_text_field(wp_unslash($_POST['provider_reference']))) : '';
                    $purchase = $this->purchaseService->createPurchase(
                        $studentId,
                        $productType,
                        $productId,
                        $amountMinorUnits,
                        $currency,
                        $status,
                        $provider,
                        $reference !== '' ? $reference : null
                    );
                    if (!empty($_POST['grant_entitlement'])) {
                        $this->entitlementService->grantFromPurchase($purchase);
                    }
                    $this->addNotice('success', 'Purchase recorded.');
                    break;

                case 'evaluate_completion':
                    $courseId = isset($_POST['course_id']) ? absint($_POST['course_id']) : 0;
                    $completion = $this->completionService->evaluateCourseCompletion($studentId, $courseId);
                    if ($completion !== null) {
                        $this->addNotice('success', 'Course completion verified.');
                    } else {
                        $this->addNotice('error', 'Course requirements are not complete yet.');
                    }
                    break;

                case 'issue_certificate':
                    $completionId = isset($_POST['completion_id']) ? absint($_POST['completion_id']) : 0;
                    $targetCompletion = null;
                    foreach ($this->completionService->findByUserId($studentId) as $c) {
                        if ((int) $c->getId() === $completionId) {
                            $targetCompletion = $c;
                            break;
                        }
                    }
                    if ($targetCompletion === null) {
                        throw new \RuntimeException('Completion not found for this student.');
                    }
                    if ($this->certificateGenerationService !== null) {
                        $cert = $this->certificateGenerationService->generateForCompletion(
                            $completionId,
                            $studentId,
                            $targetCompletion->getCourseId()
                        );
                        if ($cert === null) {
                            throw new \RuntimeException('Assign a certificate template to this course before generating a certificate PDF.');
                        }
                    } else {
                        $this->certificateService->issueCertificate(
                            $completionId,
                            $studentId,
                            $targetCompletion->getCourseId()
                        );
                    }
                    $this->addNotice('success', 'Certificate issued.');
                    break;
            }
        } catch (\Throwable $e) {
            $this->addNotice('error', $e->getMessage());
        }
    }

    /**
     * @param array $enrollments
     * @param array $courses
     */
    private function renderEnrollmentsSection(array $enrollments, int $studentId, array $courses): void
    {
        echo '<section class="wpa-detail-section">';
        echo '<h2>Enrollments</h2>';

        if (!empty($courses)) {
            echo '<form method="post" class="wpa-filter-bar">';
            wp_nonce_field('student_action_' . $studentId, 'wp_academy_student_action_nonce');
            echo '<input type="hidden" name="wp_academy_student_action" value="manual_enroll">';
            echo '<label for="wpa-enroll-course" class="screen-reader-text">Course</label>';
            echo '<select id="wpa-enroll-course" name="course_id" required>';
            echo '<option value="">Select course to enroll</option>';
            foreach ($courses as $c) {
                echo '<option value="' . esc_attr((string) $c->ID) . '">' . esc_html($c->post_title) . '</option>';
            }
            echo '</select>';
            echo '<select name="enrollment_status" aria-label="Initial enrollment status">';
            echo '<option value="active">Active</option><option value="suspended">Suspended</option><option value="cancelled">Cancelled</option>';
            echo '</select>';
            echo '<button type="submit" class="button button-primary">Enroll Student</button>';
            echo '</form>';
        }

        if (empty($enrollments)) {
            echo '<p>No enrollments found.</p>';
            echo '</section>';
            return;
        }

        echo '<div class="wpa-table-scroll"><table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr><th>Course</th><th>Status</th><th>Enrolled Date</th><th>Actions</th></tr></thead><tbody>';

        foreach ($enrollments as $enrollment) {
            echo '<tr>';
            echo '<td>' . $this->formatPostLink($enrollment->getCourseId(), 'Course') . '</td>';
            echo '<td>' . esc_html($enrollment->getStatus()) . '</td>';
            echo '<td>' . esc_html($enrollment->getEnrolledAt()->format('Y-m-d H:i:s')) . '</td>';
            echo '<td>';
            echo '<form method="post" class="wpa-action-row">';
            wp_nonce_field('update_enrollment_' . $studentId, 'wp_academy_student_nonce');
            echo '<input type="hidden" name="wp_academy_enrollment_action" value="update_status">';
            echo '<input type="hidden" name="enrollment_id" value="' . esc_attr((string) $enrollment->getId()) . '">';
            echo '<select name="enrollment_status" aria-label="Enrollment status">';
            foreach (['active', 'suspended', 'cancelled'] as $status) {
                $selected = selected($enrollment->getStatus(), $status, false);
                echo '<option value="' . esc_attr($status) . '" ' . $selected . '>' . esc_html(ucfirst($status)) . '</option>';
            }
            echo '</select>';
            echo '<button type="submit" class="button button-small">Update</button>';
            echo '</form>';
            echo '</td>';
            echo '</tr>';
        }

        echo '</tbody></table></div>';
        echo '</section>';
    }

    /**
     * @param array $purchases
     * @param array $courses
     * @param array $lessons
     */
    private function renderPurchasesSection(array $purchases, int $studentId, array $courses, array $lessons): void
    {
        echo '<section class="wpa-detail-section">';
        echo '<h2>Purchase History</h2>';

        if ($this->purchaseService !== null && (!empty($courses) || !empty($lessons))) {
            echo '<form method="post" class="wpa-filter-bar">';
            wp_nonce_field('student_action_' . $studentId, 'wp_academy_student_action_nonce');
            echo '<input type="hidden" name="wp_academy_student_action" value="record_purchase">';
            echo '<select name="product_type" aria-label="Product type">';
            echo '<option value="course">Course</option><option value="lesson">Lesson</option>';
            echo '</select>';
            echo '<select name="course_id" aria-label="Course">';
            echo '<option value="0">Course (if Course)</option>';
            foreach ($courses as $c) {
                echo '<option value="' . esc_attr((string) $c->ID) . '">' . esc_html($c->post_title) . '</option>';
            }
            echo '</select>';
            echo '<select name="lesson_id" aria-label="Lesson">';
            echo '<option value="0">Lesson (if Lesson)</option>';
            foreach ($lessons as $l) {
                echo '<option value="' . esc_attr((string) $l->ID) . '">' . esc_html($l->post_title) . '</option>';
            }
            echo '</select>';
            echo '<input type="number" step="0.01" min="0" name="amount" placeholder="0.00" style="width:90px;" aria-label="Amount" required>';
            echo '<input type="text" name="currency" value="USD" maxlength="3" style="width:60px; text-transform:uppercase;" aria-label="Currency" required>';
            echo '<input type="text" name="provider_reference" placeholder="Reference (optional)" style="width:140px;" aria-label="Provider reference">';
            echo '<input type="hidden" name="provider" value="manual">';
            echo '<input type="hidden" name="purchase_status" value="completed">';
            echo '<label class="wpa-inline-checkbox"><input type="checkbox" name="grant_entitlement" value="1" checked> Grant access</label>';
            echo '<button type="submit" class="button">Record Purchase</button>';
            echo '</form>';
        }

        if (empty($purchases)) {
            echo '<p>No purchases found.</p>';
            echo '</section>';
            return;
        }

        echo '<div class="wpa-table-scroll"><table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr><th>ID</th><th>Product Type</th><th>Product</th><th>Amount</th><th>Currency</th><th>Status</th><th>Provider</th><th>Reference</th><th>Date</th></tr></thead><tbody>';

        foreach ($purchases as $purchase) {
            echo '<tr>';
            echo '<td>' . esc_html((string) $purchase->getId()) . '</td>';
            echo '<td>' . esc_html($purchase->getProductType()) . '</td>';
            echo '<td>' . $this->formatPostLink($purchase->getProductId(), ucfirst($purchase->getProductType())) . '</td>';
            echo '<td>' . esc_html(number_format($purchase->getAmountMinorUnits() / 100, 2)) . '</td>';
            echo '<td>' . esc_html($purchase->getCurrency()) . '</td>';
            echo '<td>' . esc_html($purchase->getStatus()) . '</td>';
            echo '<td>' . esc_html($purchase->getProvider()) . '</td>';
            echo '<td>' . esc_html((string) ($purchase->getProviderReference() ?? '')) . '</td>';
            echo '<td>' . esc_html($purchase->getCreatedAt()->format('Y-m-d H:i:s')) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table></div>';
        echo '</section>';
    }

    /**
     * @param array $entitlements
     * @param array $courses
     * @param array $lessons
     */
    private function renderEntitlementsSection(array $entitlements, int $studentId, array $courses, array $lessons): void
    {
        echo '<section class="wpa-detail-section">';
        echo '<h2>Entitlements</h2>';

        if (!empty($courses) || !empty($lessons)) {
            echo '<form method="post" class="wpa-filter-bar">';
            wp_nonce_field('student_action_' . $studentId, 'wp_academy_student_action_nonce');
            echo '<input type="hidden" name="wp_academy_student_action" value="grant_entitlement">';
            echo '<select name="resource_type" aria-label="Resource type">';
            echo '<option value="course">Course</option><option value="lesson">Lesson</option>';
            echo '</select>';
            echo '<select name="course_id" aria-label="Course">';
            echo '<option value="0">Course (if Course)</option>';
            foreach ($courses as $c) {
                echo '<option value="' . esc_attr((string) $c->ID) . '">' . esc_html($c->post_title) . '</option>';
            }
            echo '</select>';
            echo '<select name="lesson_id" aria-label="Lesson">';
            echo '<option value="0">Lesson (if Lesson)</option>';
            foreach ($lessons as $l) {
                echo '<option value="' . esc_attr((string) $l->ID) . '">' . esc_html($l->post_title) . '</option>';
            }
            echo '</select>';
            echo '<input type="date" name="expires_at" aria-label="Optional expiration date">';
            echo '<button type="submit" class="button">Grant Access</button>';
            echo '</form>';
        }

        if (empty($entitlements)) {
            echo '<p>No entitlements found.</p>';
            echo '</section>';
            return;
        }

        echo '<div class="wpa-table-scroll"><table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr><th>ID</th><th>Type</th><th>Resource</th><th>Source</th><th>Status</th><th>Expires</th><th>Actions</th></tr></thead><tbody>';

        foreach ($entitlements as $entitlement) {
            $entId = (int) $entitlement->getId();
            $expires = $entitlement->getExpiresAt() ? $entitlement->getExpiresAt()->format('Y-m-d') : 'Never';
            echo '<tr>';
            echo '<td>' . esc_html((string) $entId) . '</td>';
            echo '<td>' . esc_html($entitlement->getResourceType()) . '</td>';
            echo '<td>' . $this->formatPostLink($entitlement->getResourceId(), ucfirst($entitlement->getResourceType())) . '</td>';
            echo '<td>' . esc_html($entitlement->getSource()) . '</td>';
            echo '<td>' . esc_html($entitlement->getStatus()) . '</td>';
            echo '<td>' . esc_html($expires) . '</td>';
            echo '<td class="wpa-action-row">';
            if ($entitlement->getStatus() === 'active') {
                echo '<form method="post" style="display:inline;">';
                wp_nonce_field('student_action_' . $studentId, 'wp_academy_student_action_nonce');
                echo '<input type="hidden" name="wp_academy_student_action" value="suspend_entitlement">';
                echo '<input type="hidden" name="entitlement_id" value="' . esc_attr((string) $entId) . '">';
                echo '<button type="submit" class="button button-small">Suspend</button>';
                echo '</form>';
            }
            if ($entitlement->getStatus() !== 'revoked') {
                echo '<form method="post" style="display:inline;">';
                wp_nonce_field('student_action_' . $studentId, 'wp_academy_student_action_nonce');
                echo '<input type="hidden" name="wp_academy_student_action" value="revoke_entitlement">';
                echo '<input type="hidden" name="entitlement_id" value="' . esc_attr((string) $entId) . '">';
                echo '<button type="submit" class="button button-small button-link-delete">Revoke</button>';
                echo '</form>';
            }
            echo '</td>';
            echo '</tr>';
        }

        echo '</tbody></table></div>';
        echo '</section>';
    }

    private function renderProgressSection(array $progressRecords): void
    {
        echo '<section class="wpa-detail-section">';
        echo '<h2>Progress</h2>';

        if (empty($progressRecords)) {
            echo '<p>No progress records found.</p>';
            echo '</section>';
            return;
        }

        echo '<div class="wpa-table-scroll"><table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr><th>Lesson</th><th>Progress (%)</th><th>Status</th><th>Last Activity</th></tr></thead><tbody>';

        foreach ($progressRecords as $progress) {
            $status = $progress->isCompleted() ? 'Completed' : 'In Progress';
            echo '<tr>';
            echo '<td>' . $this->formatPostLink($progress->getLessonId(), 'Lesson') . '</td>';
            echo '<td>' . esc_html((string) $progress->getProgressPercent()) . '%</td>';
            echo '<td>' . esc_html($status) . '</td>';
            echo '<td>' . esc_html($progress->getUpdatedAt()->format('Y-m-d H:i:s')) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table></div>';
        echo '</section>';
    }

    private function renderQuizAttemptsSection(array $attempts, int $studentId): void
    {
        echo '<section class="wpa-detail-section">';
        echo '<h2>Quiz Attempts</h2>';

        if (empty($attempts)) {
            echo '<p>No quiz attempts found.</p>';
            echo '</section>';
            return;
        }

        $selectedAttemptId = isset($_GET['attempt_id']) ? absint($_GET['attempt_id']) : 0;
        $selectedAttempt = null;

        echo '<div class="wpa-table-scroll"><table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr><th>ID</th><th>Quiz</th><th>Status</th><th>Score (%)</th><th>Started</th><th>Submitted</th><th>Details</th></tr></thead><tbody>';

        foreach ($attempts as $attempt) {
            $attemptId = (int) $attempt->getId();
            if ($attemptId === $selectedAttemptId) {
                $selectedAttempt = $attempt;
            }
            $score = $attempt->getScorePercent() !== null ? $attempt->getScorePercent() . '%' : 'N/A';
            $submitted = $attempt->getSubmittedAt() ? $attempt->getSubmittedAt()->format('Y-m-d H:i:s') : 'N/A';
            $answersUrl = add_query_arg([
                'page'       => 'wp-academy-student',
                'user_id'    => $studentId,
                'attempt_id' => $attemptId,
            ], admin_url('admin.php'));

            echo '<tr>';
            echo '<td>' . esc_html((string) $attemptId) . '</td>';
            echo '<td>' . $this->formatPostLink($attempt->getQuizId(), 'Quiz') . '</td>';
            echo '<td>' . esc_html($attempt->getStatus()) . '</td>';
            echo '<td>' . esc_html($score) . '</td>';
            echo '<td>' . esc_html($attempt->getStartedAt()->format('Y-m-d H:i:s')) . '</td>';
            echo '<td>' . esc_html($submitted) . '</td>';
            echo '<td>' . ($this->answerRepository !== null ? '<a class="button button-small" href="' . esc_url($answersUrl) . '">View Answers</a>' : '') . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table></div>';

        if ($selectedAttempt !== null && $this->answerRepository !== null) {
            $this->renderAttemptAnswers($selectedAttempt);
        }

        echo '</section>';
    }

    private function renderAttemptAnswers(object $attempt): void
    {
        $answers = $this->answerRepository ? $this->answerRepository->findByAttemptId((int) $attempt->getId()) : [];
        echo '<div class="wpa-panel" style="margin-top:16px;">';
        echo '<div class="wpa-panel-header"><h3>' . esc_html(sprintf('Answers for Attempt #%d', (int) $attempt->getId())) . '</h3></div>';
        echo '<div class="wpa-panel-content wpa-table-scroll">';

        if (empty($answers)) {
            echo '<p>No saved answers found for this attempt.</p>';
            echo '</div></div>';
            return;
        }

        $questionsById = [];
        if ($this->questionRepository !== null) {
            foreach ($this->questionRepository->findByQuizId((int) $attempt->getQuizId()) as $q) {
                $questionsById[$q->getId()] = $q;
            }
        }

        $optionsById = [];
        if ($this->questionOptionRepository !== null && !empty($questionsById)) {
            $grouped = $this->questionOptionRepository->findByQuestionIds(array_keys($questionsById));
            foreach ($grouped as $opts) {
                foreach ($opts as $opt) {
                    $optionsById[$opt->getId()] = $opt;
                }
            }
        }

        echo '<table class="widefat striped"><thead><tr><th>Question</th><th>Response</th><th>Points</th><th>Result</th></tr></thead><tbody>';
        foreach ($answers as $ans) {
            $qId = $ans->getQuestionId();
            $qText = isset($questionsById[$qId]) ? $questionsById[$qId]->getQuestionText() : sprintf('Question #%d', $qId);
            $optId = $ans->getSelectedOptionId();
            $response = $optId !== null && isset($optionsById[$optId])
                ? $optionsById[$optId]->getOptionText()
                : ($ans->getAnswerText() ?? ($optId !== null ? sprintf('Option #%d', $optId) : ''));

            echo '<tr>';
            echo '<td>' . esc_html($qText) . '</td>';
            echo '<td>' . esc_html($response) . '</td>';
            echo '<td>' . esc_html((string) $ans->getAwardedPoints()) . '</td>';
            echo '<td>' . esc_html($ans->isCorrect() ? 'Correct' : 'Incorrect') . '</td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
        echo '</div></div>';
    }

    private function renderCertificatesSection(array $certificates): void
    {
        echo '<section class="wpa-detail-section">';
        echo '<h2>Certificates</h2>';

        if (empty($certificates)) {
            echo '<p>No certificates found.</p>';
            echo '</section>';
            return;
        }

        echo '<div class="wpa-table-scroll"><table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr><th>Certificate ID</th><th>Course</th><th>UUID / Verify</th><th>Issued Date</th></tr></thead><tbody>';

        foreach ($certificates as $cert) {
            $uuid = $cert->getCertificateUuid();
            $uuidHtml = esc_html($uuid);
            if (function_exists('home_url')) {
                $verifyUrl = home_url('/certificate/verify/' . $uuid);
                $uuidHtml = '<a href="' . esc_url($verifyUrl) . '" target="_blank" rel="noopener noreferrer">' . esc_html($uuid) . '</a>';
            }

            echo '<tr>';
            echo '<td>' . esc_html((string) $cert->getId()) . '</td>';
            echo '<td>' . $this->formatPostLink($cert->getCourseId(), 'Course') . '</td>';
            echo '<td>' . $uuidHtml . '</td>';
            echo '<td>' . esc_html($cert->getIssuedAt()->format('Y-m-d H:i:s')) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table></div>';
        echo '</section>';
    }

    /**
     * @param array $completions
     * @param array $courses
     */
    private function renderCompletionsSection(array $completions, int $studentId, array $courses): void
    {
        echo '<section class="wpa-detail-section">';
        echo '<h2>Completion</h2>';

        if (!empty($courses)) {
            echo '<form method="post" class="wpa-filter-bar">';
            wp_nonce_field('student_action_' . $studentId, 'wp_academy_student_action_nonce');
            echo '<input type="hidden" name="wp_academy_student_action" value="evaluate_completion">';
            echo '<select name="course_id" aria-label="Course to evaluate" required>';
            echo '<option value="">Select course to check completion</option>';
            foreach ($courses as $c) {
                echo '<option value="' . esc_attr((string) $c->ID) . '">' . esc_html($c->post_title) . '</option>';
            }
            echo '</select>';
            echo '<button type="submit" class="button">Re-evaluate Completion</button>';
            echo '</form>';
        }

        if (empty($completions)) {
            echo '<p>No completion records found.</p>';
            echo '</section>';
            return;
        }

        echo '<div class="wpa-table-scroll"><table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr><th>ID</th><th>Course</th><th>Completed Date</th><th>Certificate ID</th><th>Actions</th></tr></thead><tbody>';

        foreach ($completions as $completion) {
            $completionId = (int) $completion->getId();
            $certId = $completion->getCertificateId() ? (string) $completion->getCertificateId() : 'None';
            echo '<tr>';
            echo '<td>' . esc_html((string) $completionId) . '</td>';
            echo '<td>' . $this->formatPostLink($completion->getCourseId(), 'Course') . '</td>';
            echo '<td>' . esc_html($completion->getCompletedAt()->format('Y-m-d H:i:s')) . '</td>';
            echo '<td>' . esc_html($certId) . '</td>';
            echo '<td>';
            echo '<form method="post" style="display:inline;">';
            wp_nonce_field('student_action_' . $studentId, 'wp_academy_student_action_nonce');
            echo '<input type="hidden" name="wp_academy_student_action" value="issue_certificate">';
            echo '<input type="hidden" name="completion_id" value="' . esc_attr((string) $completionId) . '">';
            echo '<button type="submit" class="button button-small">' . esc_html($completion->getCertificateId() ? 'Regenerate PDF' : 'Issue Certificate') . '</button>';
            echo '</form>';
            echo '</td>';
            echo '</tr>';
        }

        echo '</tbody></table></div>';
        echo '</section>';
    }

    private function formatPostLink(int $postId, string $fallbackLabel): string
    {
        if (function_exists('get_post')) {
            $post = get_post($postId);
            if ($post && !empty($post->post_title)) {
                $editUrl = function_exists('get_edit_post_link') ? get_edit_post_link($postId) : null;
                if ($editUrl) {
                    return '<a href="' . esc_url($editUrl) . '">' . esc_html($post->post_title) . '</a>';
                }
                return esc_html($post->post_title);
            }
        }

        return esc_html(sprintf('%s #%d', $fallbackLabel, $postId));
    }
}
