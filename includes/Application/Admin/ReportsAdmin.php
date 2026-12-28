<?php
/**
 * Reports Admin Controller.
 *
 * @package WPAcademy\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Application\Admin;

use WPAcademy\Application\Certificate\CertificateService;
use WPAcademy\Application\Completion\CourseCompletionService;
use WPAcademy\Application\Configuration\ConfigurationService;
use WPAcademy\Application\Enrollment\EnrollmentService;
use WPAcademy\Application\Entitlement\EntitlementService;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Application\Purchase\PurchaseService;
use WPAcademy\Application\Quiz\QuizAttemptService;

class ReportsAdmin
{
    private const EXPORT_CHUNK_SIZE = 200;
    private const EXPORT_MAX_ROWS = 5000;

    private EnrollmentService $enrollmentService;
    private PurchaseService $purchaseService;
    private EntitlementService $entitlementService;
    private ProgressService $progressService;
    private QuizAttemptService $quizAttemptService;
    private CertificateService $certificateService;
    private CourseCompletionService $completionService;
    private ConfigurationService $configurationService;

    public function __construct(
        EnrollmentService $enrollmentService,
        PurchaseService $purchaseService,
        EntitlementService $entitlementService,
        ProgressService $progressService,
        QuizAttemptService $quizAttemptService,
        CertificateService $certificateService,
        CourseCompletionService $completionService,
        ConfigurationService $configurationService
    ) {
        $this->enrollmentService = $enrollmentService;
        $this->purchaseService = $purchaseService;
        $this->entitlementService = $entitlementService;
        $this->progressService = $progressService;
        $this->quizAttemptService = $quizAttemptService;
        $this->certificateService = $certificateService;
        $this->completionService = $completionService;
        $this->configurationService = $configurationService;
    }

    public function init(): void
    {
        add_action('admin_post_wpa_export_report', [$this, 'handleExportCsv']);
    }

    public function renderReportsPage(): void
    {
        if (!current_user_can('read_academy_reports')) {
            wp_die(esc_html__('You are not allowed to access this page.', 'wp-academy-core'));
        }

        if (function_exists('wp_enqueue_style')) {
            wp_enqueue_style(
                'wp-academy-admin-dashboard',
                plugin_dir_url(dirname(__DIR__, 2)) . 'assets/css/admin-dashboard.css',
                [],
                '2.0.0'
            );
        }

        $report = isset($_GET['report']) ? sanitize_key($_GET['report']) : 'overview';
        $page = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
        $search = isset($_GET['q']) ? trim(sanitize_text_field(wp_unslash($_GET['q']))) : '';
        $statusFilter = isset($_GET['status']) ? sanitize_key($_GET['status']) : '';

        $config = $this->configurationService->getConfiguration();
        $perPage = (int) $config->get('admin_items_per_page', 20);
        $perPage = max(5, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        echo '<div class="wrap wpa-admin-wrap">';
        if (class_exists(AdminLayout::class)) {
            AdminLayout::renderHeader('wp-academy-reports', __('Reports & Analytics', 'wp-academy-core'), __('Inspect enrollments, purchases, entitlements, progress, quiz attempts, certificates, and completions.', 'wp-academy-core'));
        } else {
            echo '<h1>' . esc_html__('Reports & Analytics', 'wp-academy-core') . '</h1>';
        }

        $this->renderNavigation($report);

        switch ($report) {
            case 'enrollments':
                $this->renderEnrollmentsReport($perPage, $offset, $page, $search, $statusFilter);
                break;
            case 'purchases':
                $this->renderPurchasesReport($perPage, $offset, $page, $search, $statusFilter);
                break;
            case 'entitlements':
                $this->renderEntitlementsReport($perPage, $offset, $page, $search, $statusFilter);
                break;
            case 'progress':
                $this->renderProgressReport($perPage, $offset, $page, $search);
                break;
            case 'quiz_attempts':
                $this->renderQuizAttemptsReport($perPage, $offset, $page, $search, $statusFilter);
                break;
            case 'certificates':
                $this->renderCertificatesReport($perPage, $offset, $page, $search);
                break;
            case 'completions':
                $this->renderCompletionsReport($perPage, $offset, $page, $search);
                break;
            case 'overview':
            default:
                $this->renderOverviewDashboard();
                break;
        }

        echo '</div>';
    }

    /**
     * Stream a sanitized CSV export for the requested report tab.
     */
    public function handleExportCsv(): void
    {
        if (!current_user_can('read_academy_reports')) {
            wp_die(esc_html__('You are not allowed to export reports.', 'wp-academy-core'), '', ['response' => 403]);
        }

        $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';
        $report = isset($_GET['report']) ? sanitize_key($_GET['report']) : '';
        if (!wp_verify_nonce($nonce, 'wpa_export_report_' . $report)) {
            wp_die(esc_html__('Security check failed.', 'wp-academy-core'), '', ['response' => 403]);
        }

        $allowedReports = ['enrollments', 'purchases', 'entitlements', 'progress', 'quiz_attempts', 'certificates', 'completions'];
        if (!in_array($report, $allowedReports, true)) {
            wp_die(esc_html__('Invalid report type.', 'wp-academy-core'), '', ['response' => 400]);
        }

        $search = isset($_GET['q']) ? trim(sanitize_text_field(wp_unslash($_GET['q']))) : '';
        $statusFilter = isset($_GET['status']) ? sanitize_key($_GET['status']) : '';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="wp-academy-' . $report . '-' . gmdate('Y-m-d') . '.csv"');
        header('Cache-Control: private, no-store, no-cache, must-revalidate');

        $out = fopen('php://output', 'w');
        if ($out === false) {
            exit;
        }

        $headers = $this->getCsvHeaders($report);
        fputcsv($out, $headers);

        $exported = 0;
        $offset = 0;

        while ($exported < self::EXPORT_MAX_ROWS) {
            $batch = $this->fetchReportBatch($report, self::EXPORT_CHUNK_SIZE, $offset);
            if (empty($batch)) {
                break;
            }
            $offset += count($batch);

            foreach ($batch as $record) {
                if (!$this->matchesFilters($report, $record, $search, $statusFilter)) {
                    continue;
                }
                $row = $this->formatCsvRow($report, $record);
                fputcsv($out, array_map([$this, 'sanitizeCsvCell'], $row));
                $exported++;
                if ($exported >= self::EXPORT_MAX_ROWS) {
                    break;
                }
            }

            if (count($batch) < self::EXPORT_CHUNK_SIZE) {
                break;
            }
        }

        fclose($out);
        exit;
    }

    private function renderNavigation(string $currentReport): void
    {
        $tabs = [
            'overview'      => 'Overview',
            'enrollments'   => 'Enrollments',
            'purchases'     => 'Purchases',
            'entitlements'  => 'Entitlements',
            'progress'      => 'Progress',
            'quiz_attempts' => 'Quiz Attempts',
            'certificates'  => 'Certificates',
            'completions'   => 'Completions',
        ];

        echo '<h2 class="nav-tab-wrapper">';
        foreach ($tabs as $key => $label) {
            $class = $currentReport === $key ? 'nav-tab nav-tab-active' : 'nav-tab';
            $url = admin_url('admin.php?page=wp-academy-reports&report=' . $key);
            echo '<a href="' . esc_url($url) . '" class="' . esc_attr($class) . '">' . esc_html($label) . '</a>';
        }
        echo '</h2>';
    }

    /**
     * Render search, optional status filter, and CSV export link.
     *
     * @param string[] $statuses
     */
    private function renderToolbar(string $reportKey, string $search, string $statusFilter, array $statuses = []): void
    {
        $exportUrl = add_query_arg([
            'action'   => 'wpa_export_report',
            'report'   => $reportKey,
            'q'        => $search,
            'status'   => $statusFilter,
            '_wpnonce' => wp_create_nonce('wpa_export_report_' . $reportKey),
        ], admin_url('admin-post.php'));

        echo '<form method="get" action="' . esc_url(admin_url('admin.php')) . '" class="wpa-filter-bar">';
        echo '<input type="hidden" name="page" value="wp-academy-reports">';
        echo '<input type="hidden" name="report" value="' . esc_attr($reportKey) . '">';
        echo '<label for="wpa-report-search" class="screen-reader-text">' . esc_html__('Search records', 'wp-academy-core') . '</label>';
        echo '<input type="search" id="wpa-report-search" name="q" value="' . esc_attr($search) . '" placeholder="' . esc_attr__('Search ID, user, ref, or UUID...', 'wp-academy-core') . '">';

        if (!empty($statuses)) {
            echo '<label for="wpa-report-status" class="screen-reader-text">' . esc_html__('Filter by status', 'wp-academy-core') . '</label>';
            echo '<select id="wpa-report-status" name="status">';
            echo '<option value="">' . esc_html__('All statuses', 'wp-academy-core') . '</option>';
            foreach ($statuses as $status) {
                $statusLabel = ucwords(str_replace('_', ' ', $status));
                echo '<option value="' . esc_attr($status) . '" ' . selected($statusFilter, $status, false) . '>' . esc_html($statusLabel) . '</option>';
            }
            echo '</select>';
        }

        echo '<button type="submit" class="button">' . esc_html__('Filter', 'wp-academy-core') . '</button>';
        if ($search !== '' || $statusFilter !== '') {
            echo '<a href="' . esc_url(admin_url('admin.php?page=wp-academy-reports&report=' . $reportKey)) . '" class="button">' . esc_html__('Reset', 'wp-academy-core') . '</a>';
        }
        echo '<a href="' . esc_url($exportUrl) . '" class="button button-secondary">' . esc_html__('Export CSV', 'wp-academy-core') . '</a>';
        echo '</form>';
    }

    private function renderPagination(int $total, int $perPage, int $currentPage, string $reportKey, string $search = '', string $statusFilter = ''): void
    {
        if ($total <= $perPage) {
            return;
        }

        $queryArgs = [
            'page'   => 'wp-academy-reports',
            'report' => $reportKey,
            'paged'  => '%#%',
        ];
        if ($search !== '') {
            $queryArgs['q'] = $search;
        }
        if ($statusFilter !== '') {
            $queryArgs['status'] = $statusFilter;
        }

        $totalPages = (int) ceil($total / $perPage);
        $pageLinks = paginate_links([
            'base'      => add_query_arg($queryArgs, admin_url('admin.php')),
            'format'    => '',
            'prev_text' => __('&laquo;'),
            'next_text' => __('&raquo;'),
            'total'     => $totalPages,
            'current'   => $currentPage,
        ]);

        if ($pageLinks) {
            echo '<div class="tablenav"><div class="tablenav-pages">' . $pageLinks . '</div></div>';
        }
    }

    private function renderOverviewDashboard(): void
    {
        $metrics = [
            'Total Enrollments'      => $this->enrollmentService->countAll(),
            'Total Purchases'        => $this->purchaseService->countAll(),
            'Total Entitlements'     => $this->entitlementService->countAll(),
            'Total Progress Records' => $this->progressService->countAll(),
            'Total Quiz Attempts'    => $this->quizAttemptService->countAll(),
            'Total Certificates'     => $this->certificateService->countAll(),
            'Total Completions'      => $this->completionService->countAll(),
        ];

        echo '<h2>' . esc_html__('Dashboard Overview', 'wp-academy-core') . '</h2>';
        echo '<div style="display: flex; flex-wrap: wrap; gap: 20px; margin-top: 20px;">';

        foreach ($metrics as $label => $value) {
            echo '<div style="background: #fff; border: 1px solid #e2e4e7; border-radius: 8px; padding: 20px; min-width: 200px; text-align: center;">';
            echo '<h3 style="margin: 0 0 10px 0; font-size: 13px; color: #646970;">' . esc_html($label) . '</h3>';
            echo '<div style="font-size: 32px; font-weight: 700; color: #550015;">' . esc_html((string) $value) . '</div>';
            echo '</div>';
        }

        echo '</div>';
    }

    private function renderEnrollmentsReport(int $limit, int $offset, int $page, string $search, string $statusFilter): void
    {
        echo '<h2>' . esc_html__('Enrollments Report', 'wp-academy-core') . '</h2>';
        $this->renderToolbar('enrollments', $search, $statusFilter, ['active', 'suspended', 'cancelled']);

        [$total, $records] = $this->loadReportRecords('enrollments', $limit, $offset, $search, $statusFilter);
        if (empty($records)) {
            echo '<p>' . esc_html__('No enrollments match the current view.', 'wp-academy-core') . '</p>';
            return;
        }

        echo '<div class="wpa-table-scroll"><table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr><th>ID</th><th>User</th><th>Course</th><th>Status</th><th>Enrolled At</th></tr></thead><tbody>';

        foreach ($records as $record) {
            echo '<tr>';
            echo '<td>' . esc_html((string) $record->getId()) . '</td>';
            echo '<td>' . $this->formatUserCell($record->getUserId()) . '</td>';
            echo '<td>' . $this->formatPostCell($record->getCourseId()) . '</td>';
            echo '<td>' . esc_html($record->getStatus()) . '</td>';
            echo '<td>' . esc_html($record->getEnrolledAt()->format('Y-m-d H:i:s')) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table></div>';
        $this->renderPagination($total, $limit, $page, 'enrollments', $search, $statusFilter);
    }

    private function renderPurchasesReport(int $limit, int $offset, int $page, string $search, string $statusFilter): void
    {
        echo '<h2>' . esc_html__('Purchase Report', 'wp-academy-core') . '</h2>';
        $this->renderToolbar('purchases', $search, $statusFilter, ['completed', 'pending', 'refunded', 'failed']);

        [$total, $records] = $this->loadReportRecords('purchases', $limit, $offset, $search, $statusFilter);
        if (empty($records)) {
            echo '<p>' . esc_html__('No purchases match the current view.', 'wp-academy-core') . '</p>';
            return;
        }

        echo '<div class="wpa-table-scroll"><table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr><th>ID</th><th>User</th><th>Product Type</th><th>Product</th><th>Amount</th><th>Currency</th><th>Status</th><th>Provider</th><th>Reference</th><th>Created At</th></tr></thead><tbody>';

        foreach ($records as $record) {
            echo '<tr>';
            echo '<td>' . esc_html((string) $record->getId()) . '</td>';
            echo '<td>' . $this->formatUserCell($record->getUserId()) . '</td>';
            echo '<td>' . esc_html($record->getProductType()) . '</td>';
            echo '<td>' . $this->formatPostCell($record->getProductId()) . '</td>';
            echo '<td>' . esc_html(number_format($record->getAmountMinorUnits() / 100, 2)) . '</td>';
            echo '<td>' . esc_html($record->getCurrency()) . '</td>';
            echo '<td>' . esc_html($record->getStatus()) . '</td>';
            echo '<td>' . esc_html($record->getProvider()) . '</td>';
            echo '<td>' . esc_html((string) ($record->getProviderReference() ?? '')) . '</td>';
            echo '<td>' . esc_html($record->getCreatedAt()->format('Y-m-d H:i:s')) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table></div>';
        $this->renderPagination($total, $limit, $page, 'purchases', $search, $statusFilter);
    }

    private function renderEntitlementsReport(int $limit, int $offset, int $page, string $search, string $statusFilter): void
    {
        echo '<h2>' . esc_html__('Entitlement Report', 'wp-academy-core') . '</h2>';
        $this->renderToolbar('entitlements', $search, $statusFilter, ['active', 'suspended', 'revoked']);

        [$total, $records] = $this->loadReportRecords('entitlements', $limit, $offset, $search, $statusFilter);
        if (empty($records)) {
            echo '<p>' . esc_html__('No entitlements match the current view.', 'wp-academy-core') . '</p>';
            return;
        }

        echo '<div class="wpa-table-scroll"><table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr><th>ID</th><th>User</th><th>Resource Type</th><th>Resource</th><th>Source</th><th>Purchase ID</th><th>Status</th><th>Created At</th></tr></thead><tbody>';

        foreach ($records as $record) {
            $purchaseId = $record->getPurchaseId() ? (string) $record->getPurchaseId() : 'N/A';
            echo '<tr>';
            echo '<td>' . esc_html((string) $record->getId()) . '</td>';
            echo '<td>' . $this->formatUserCell($record->getUserId()) . '</td>';
            echo '<td>' . esc_html($record->getResourceType()) . '</td>';
            echo '<td>' . $this->formatPostCell($record->getResourceId()) . '</td>';
            echo '<td>' . esc_html($record->getSource()) . '</td>';
            echo '<td>' . esc_html($purchaseId) . '</td>';
            echo '<td>' . esc_html($record->getStatus()) . '</td>';
            echo '<td>' . esc_html($record->getCreatedAt()->format('Y-m-d H:i:s')) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table></div>';
        $this->renderPagination($total, $limit, $page, 'entitlements', $search, $statusFilter);
    }

    private function renderProgressReport(int $limit, int $offset, int $page, string $search): void
    {
        echo '<h2>' . esc_html__('Progress Report', 'wp-academy-core') . '</h2>';
        $this->renderToolbar('progress', $search, '');

        [$total, $records] = $this->loadReportRecords('progress', $limit, $offset, $search, '');
        if (empty($records)) {
            echo '<p>' . esc_html__('No progress records match the current view.', 'wp-academy-core') . '</p>';
            return;
        }

        echo '<div class="wpa-table-scroll"><table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr><th>ID</th><th>User</th><th>Lesson</th><th>Percent</th><th>Updated At</th></tr></thead><tbody>';

        foreach ($records as $record) {
            echo '<tr>';
            echo '<td>' . esc_html((string) $record->getId()) . '</td>';
            echo '<td>' . $this->formatUserCell($record->getUserId()) . '</td>';
            echo '<td>' . $this->formatPostCell($record->getLessonId()) . '</td>';
            echo '<td>' . esc_html((string) $record->getProgressPercent()) . '%</td>';
            echo '<td>' . esc_html($record->getUpdatedAt()->format('Y-m-d H:i:s')) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table></div>';
        $this->renderPagination($total, $limit, $page, 'progress', $search);
    }

    private function renderQuizAttemptsReport(int $limit, int $offset, int $page, string $search, string $statusFilter): void
    {
        echo '<h2>' . esc_html__('Quiz Attempts Report', 'wp-academy-core') . '</h2>';
        $this->renderToolbar('quiz_attempts', $search, $statusFilter, ['in_progress', 'submitted']);

        [$total, $records] = $this->loadReportRecords('quiz_attempts', $limit, $offset, $search, $statusFilter);
        if (empty($records)) {
            echo '<p>' . esc_html__('No quiz attempts match the current view.', 'wp-academy-core') . '</p>';
            return;
        }

        echo '<div class="wpa-table-scroll"><table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr><th>ID</th><th>User</th><th>Quiz</th><th>Status</th><th>Score</th><th>Started At</th><th>Submitted At</th></tr></thead><tbody>';

        foreach ($records as $record) {
            $score = $record->getScorePercent() !== null ? $record->getScorePercent() . '%' : 'N/A';
            $submitted = $record->getSubmittedAt() ? $record->getSubmittedAt()->format('Y-m-d H:i:s') : 'N/A';
            echo '<tr>';
            echo '<td>' . esc_html((string) $record->getId()) . '</td>';
            echo '<td>' . $this->formatUserCell($record->getUserId()) . '</td>';
            echo '<td>' . $this->formatPostCell($record->getQuizId()) . '</td>';
            echo '<td>' . esc_html($record->getStatus()) . '</td>';
            echo '<td>' . esc_html($score) . '</td>';
            echo '<td>' . esc_html($record->getStartedAt()->format('Y-m-d H:i:s')) . '</td>';
            echo '<td>' . esc_html($submitted) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table></div>';
        $this->renderPagination($total, $limit, $page, 'quiz_attempts', $search, $statusFilter);
    }

    private function renderCertificatesReport(int $limit, int $offset, int $page, string $search): void
    {
        echo '<h2>' . esc_html__('Certificates Report', 'wp-academy-core') . '</h2>';
        $this->renderToolbar('certificates', $search, '');

        [$total, $records] = $this->loadReportRecords('certificates', $limit, $offset, $search, '');
        if (empty($records)) {
            echo '<p>' . esc_html__('No certificates match the current view.', 'wp-academy-core') . '</p>';
            return;
        }

        echo '<div class="wpa-table-scroll"><table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr><th>ID</th><th>User</th><th>Course</th><th>UUID</th><th>Issued At</th></tr></thead><tbody>';

        foreach ($records as $record) {
            $uuid = $record->getCertificateUuid();
            $uuidHtml = esc_html($uuid);
            if (function_exists('home_url')) {
                $verifyUrl = home_url('/certificate/verify/' . $uuid);
                $uuidHtml = '<a href="' . esc_url($verifyUrl) . '" target="_blank" rel="noopener noreferrer">' . esc_html($uuid) . '</a>';
            }

            echo '<tr>';
            echo '<td>' . esc_html((string) $record->getId()) . '</td>';
            echo '<td>' . $this->formatUserCell($record->getUserId()) . '</td>';
            echo '<td>' . $this->formatPostCell($record->getCourseId()) . '</td>';
            echo '<td>' . $uuidHtml . '</td>';
            echo '<td>' . esc_html($record->getIssuedAt()->format('Y-m-d H:i:s')) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table></div>';
        $this->renderPagination($total, $limit, $page, 'certificates', $search);
    }

    private function renderCompletionsReport(int $limit, int $offset, int $page, string $search): void
    {
        echo '<h2>' . esc_html__('Completions Report', 'wp-academy-core') . '</h2>';
        $this->renderToolbar('completions', $search, '');

        [$total, $records] = $this->loadReportRecords('completions', $limit, $offset, $search, '');
        if (empty($records)) {
            echo '<p>' . esc_html__('No completions match the current view.', 'wp-academy-core') . '</p>';
            return;
        }

        echo '<div class="wpa-table-scroll"><table class="wp-list-table widefat fixed striped">';
        echo '<thead><tr><th>ID</th><th>User</th><th>Course</th><th>Completed At</th><th>Certificate ID</th></tr></thead><tbody>';

        foreach ($records as $record) {
            $certId = $record->getCertificateId() ? (string) $record->getCertificateId() : 'N/A';
            echo '<tr>';
            echo '<td>' . esc_html((string) $record->getId()) . '</td>';
            echo '<td>' . $this->formatUserCell($record->getUserId()) . '</td>';
            echo '<td>' . $this->formatPostCell($record->getCourseId()) . '</td>';
            echo '<td>' . esc_html($record->getCompletedAt()->format('Y-m-d H:i:s')) . '</td>';
            echo '<td>' . esc_html($certId) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table></div>';
        $this->renderPagination($total, $limit, $page, 'completions', $search);
    }

    /**
     * Load either directly paginated rows (no filters) or filtered rows across bounded chunks.
     *
     * @return array{0: int, 1: array}
     */
    private function loadReportRecords(string $report, int $limit, int $offset, string $search, string $statusFilter): array
    {
        if ($search === '' && $statusFilter === '') {
            return [$this->countReport($report), $this->fetchReportBatch($report, $limit, $offset)];
        }

        $matched = [];
        $scanOffset = 0;
        while ($scanOffset < self::EXPORT_MAX_ROWS) {
            $batch = $this->fetchReportBatch($report, self::EXPORT_CHUNK_SIZE, $scanOffset);
            if (empty($batch)) {
                break;
            }
            $scanOffset += count($batch);
            foreach ($batch as $record) {
                if ($this->matchesFilters($report, $record, $search, $statusFilter)) {
                    $matched[] = $record;
                }
            }
            if (count($batch) < self::EXPORT_CHUNK_SIZE) {
                break;
            }
        }

        return [count($matched), array_slice($matched, $offset, $limit)];
    }

    private function countReport(string $report): int
    {
        return match ($report) {
            'enrollments'   => $this->enrollmentService->countAll(),
            'purchases'     => $this->purchaseService->countAll(),
            'entitlements'  => $this->entitlementService->countAll(),
            'progress'      => $this->progressService->countAll(),
            'quiz_attempts' => $this->quizAttemptService->countAll(),
            'certificates'  => $this->certificateService->countAll(),
            'completions'   => $this->completionService->countAll(),
            default         => 0,
        };
    }

    /**
     * @return array
     */
    private function fetchReportBatch(string $report, int $limit, int $offset): array
    {
        return match ($report) {
            'enrollments'   => $this->enrollmentService->findAll($limit, $offset),
            'purchases'     => $this->purchaseService->findAll($limit, $offset),
            'entitlements'  => $this->entitlementService->findAll($limit, $offset),
            'progress'      => $this->progressService->findAll($limit, $offset),
            'quiz_attempts' => $this->quizAttemptService->findAll($limit, $offset),
            'certificates'  => $this->certificateService->findAll($limit, $offset),
            'completions'   => $this->completionService->findAll($limit, $offset),
            default         => [],
        };
    }

    private function matchesFilters(string $report, object $record, string $search, string $statusFilter): bool
    {
        if ($statusFilter !== '' && method_exists($record, 'getStatus')) {
            if (strtolower((string) $record->getStatus()) !== $statusFilter) {
                return false;
            }
        }

        if ($search === '') {
            return true;
        }

        $needle = strtolower($search);
        $parts = [(string) $record->getId(), (string) $record->getUserId()];

        if (function_exists('get_userdata')) {
            $u = get_userdata($record->getUserId());
            if ($u) {
                $parts[] = (string) ($u->display_name ?? '');
                $parts[] = (string) ($u->user_email ?? '');
            }
        }

        if ($report === 'purchases') {
            $parts[] = (string) $record->getProductId();
            $parts[] = (string) $record->getProvider();
            $parts[] = (string) ($record->getProviderReference() ?? '');
        } elseif ($report === 'entitlements') {
            $parts[] = (string) $record->getResourceId();
            $parts[] = (string) $record->getSource();
        } elseif ($report === 'certificates') {
            $parts[] = (string) $record->getCourseId();
            $parts[] = (string) $record->getCertificateUuid();
        } elseif ($report === 'progress') {
            $parts[] = (string) $record->getLessonId();
        } elseif ($report === 'quiz_attempts') {
            $parts[] = (string) $record->getQuizId();
        } else {
            $parts[] = (string) $record->getCourseId();
        }

        $haystack = strtolower(implode(' ', $parts));
        return str_contains($haystack, $needle);
    }

    private function formatUserCell(int $userId): string
    {
        $label = (string) $userId;
        if (function_exists('get_userdata')) {
            $user = get_userdata($userId);
            if ($user && !empty($user->display_name)) {
                $label = $user->display_name . ' (#' . $userId . ')';
            }
        }

        if (current_user_can('manage_academy_students')) {
            $url = add_query_arg(['page' => 'wp-academy-student', 'user_id' => $userId], admin_url('admin.php'));
            return '<a href="' . esc_url($url) . '">' . esc_html($label) . '</a>';
        }

        return esc_html($label);
    }

    private function formatPostCell(int $postId): string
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

        return esc_html((string) $postId);
    }

    /**
     * @return string[]
     */
    private function getCsvHeaders(string $report): array
    {
        return match ($report) {
            'enrollments'   => ['ID', 'User ID', 'Course ID', 'Status', 'Enrolled At'],
            'purchases'     => ['ID', 'User ID', 'Product Type', 'Product ID', 'Amount', 'Currency', 'Status', 'Provider', 'Reference', 'Created At'],
            'entitlements'  => ['ID', 'User ID', 'Resource Type', 'Resource ID', 'Source', 'Purchase ID', 'Status', 'Created At'],
            'progress'      => ['ID', 'User ID', 'Lesson ID', 'Percent', 'Updated At'],
            'quiz_attempts' => ['ID', 'User ID', 'Quiz ID', 'Status', 'Score Percent', 'Started At', 'Submitted At'],
            'certificates'  => ['ID', 'User ID', 'Course ID', 'UUID', 'Issued At'],
            'completions'   => ['ID', 'User ID', 'Course ID', 'Completed At', 'Certificate ID'],
            default         => [],
        };
    }

    /**
     * @return array<int, string|int>
     */
    private function formatCsvRow(string $report, object $record): array
    {
        return match ($report) {
            'enrollments' => [
                (string) $record->getId(),
                $record->getUserId(),
                $record->getCourseId(),
                $record->getStatus(),
                $record->getEnrolledAt()->format('Y-m-d H:i:s'),
            ],
            'purchases' => [
                (string) $record->getId(),
                $record->getUserId(),
                $record->getProductType(),
                $record->getProductId(),
                number_format($record->getAmountMinorUnits() / 100, 2, '.', ''),
                $record->getCurrency(),
                $record->getStatus(),
                $record->getProvider(),
                (string) ($record->getProviderReference() ?? ''),
                $record->getCreatedAt()->format('Y-m-d H:i:s'),
            ],
            'entitlements' => [
                (string) $record->getId(),
                $record->getUserId(),
                $record->getResourceType(),
                $record->getResourceId(),
                $record->getSource(),
                (string) ($record->getPurchaseId() ?? ''),
                $record->getStatus(),
                $record->getCreatedAt()->format('Y-m-d H:i:s'),
            ],
            'progress' => [
                (string) $record->getId(),
                $record->getUserId(),
                $record->getLessonId(),
                $record->getProgressPercent(),
                $record->getUpdatedAt()->format('Y-m-d H:i:s'),
            ],
            'quiz_attempts' => [
                (string) $record->getId(),
                $record->getUserId(),
                $record->getQuizId(),
                $record->getStatus(),
                (string) ($record->getScorePercent() ?? ''),
                $record->getStartedAt()->format('Y-m-d H:i:s'),
                $record->getSubmittedAt() ? $record->getSubmittedAt()->format('Y-m-d H:i:s') : '',
            ],
            'certificates' => [
                (string) $record->getId(),
                $record->getUserId(),
                $record->getCourseId(),
                $record->getCertificateUuid(),
                $record->getIssuedAt()->format('Y-m-d H:i:s'),
            ],
            'completions' => [
                (string) $record->getId(),
                $record->getUserId(),
                $record->getCourseId(),
                $record->getCompletedAt()->format('Y-m-d H:i:s'),
                (string) ($record->getCertificateId() ?? ''),
            ],
            default => [],
        };
    }

    /**
     * Neutralize spreadsheet formula prefixes in exported CSV cells.
     *
     * @param string|int $value
     */
    private function sanitizeCsvCell($value): string
    {
        $str = (string) $value;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }
}
