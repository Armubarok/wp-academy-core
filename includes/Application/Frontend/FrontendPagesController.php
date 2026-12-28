<?php
/**
 * Frontend Pages Controller.
 *
 * Registers clean routes and templates for Single Course, Checkout, Thank You,
 * Student Dashboard, and Learning Pathway without requiring manual page setup.
 *
 * @package WPAcademy\Application\Frontend
 */

declare(strict_types=1);

namespace WPAcademy\Application\Frontend;

use WPAcademy\Application\Access\AccessManager;
use WPAcademy\Application\Configuration\ConfigurationService;
use WPAcademy\Application\Content\ContentStructureResolver;
use WPAcademy\Application\Enrollment\EnrollmentService;
use WPAcademy\Application\Entitlement\EntitlementService;
use WPAcademy\Application\Media\VideoMediaRenderer;
use WPAcademy\Application\Purchase\PurchaseService;
use WPAcademy\Application\Quiz\QuizService;
use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;

class FrontendPagesController
{
    private const REWRITE_VERSION = '2';

    private string $pluginDir;
    private ConfigurationService $configurationService;
    private ContentStructureResolver $structureResolver;
    private AccessManager $accessManager;
    private EnrollmentService $enrollmentService;
    private EntitlementService $entitlementService;
    private PurchaseService $purchaseService;
    private QuizService $quizService;
    private StudentDashboard $studentDashboard;
    private StudentLearningPathway $learningPathway;

    public function __construct(
        string $pluginDir,
        ConfigurationService $configurationService,
        ContentStructureResolver $structureResolver,
        AccessManager $accessManager,
        EnrollmentService $enrollmentService,
        EntitlementService $entitlementService,
        PurchaseService $purchaseService,
        QuizService $quizService,
        StudentDashboard $studentDashboard,
        StudentLearningPathway $learningPathway
    ) {
        $this->pluginDir = trailingslashit($pluginDir);
        $this->configurationService = $configurationService;
        $this->structureResolver = $structureResolver;
        $this->accessManager = $accessManager;
        $this->enrollmentService = $enrollmentService;
        $this->entitlementService = $entitlementService;
        $this->purchaseService = $purchaseService;
        $this->quizService = $quizService;
        $this->studentDashboard = $studentDashboard;
        $this->learningPathway = $learningPathway;
    }

    public function init(): void
    {
        add_action('init', [$this, 'registerRoutes']);
        add_filter('query_vars', [$this, 'registerQueryVars']);
        add_filter('single_template', [$this, 'loadSingleCourseTemplate']);
        add_filter('template_include', [$this, 'loadVirtualRouteTemplate']);
        add_action('wp_enqueue_scripts', [$this, 'registerAssets']);
        add_shortcode('wp_academy_checkout', [$this, 'renderCheckoutShortcode']);
        add_shortcode('wp_academy_thank_you', [$this, 'renderThankYouShortcode']);
    }

    public function registerAssets(): void
    {
        wp_register_style(
            'wp-academy-frontend',
            plugins_url('assets/css/frontend.css', $this->pluginDir . 'wp-academy-core.php'),
            [],
            '2.0.2'
        );

        wp_register_script(
            'wp-academy-frontend-checkout',
            plugins_url('assets/js/frontend-checkout.js', $this->pluginDir . 'wp-academy-core.php'),
            [],
            '2.0.1',
            true
        );
    }

    public function registerRoutes(): void
    {
        add_rewrite_rule('^academy-checkout/?$', 'index.php?wpa_page=checkout', 'top');
        add_rewrite_rule('^academy-thank-you/?$', 'index.php?wpa_page=thank_you', 'top');
        add_rewrite_rule('^academy-dashboard/?$', 'index.php?wpa_page=dashboard', 'top');
        add_rewrite_rule('^academy-learn/?$', 'index.php?wpa_page=learn', 'top');

        if ((string) get_option('wp_academy_rewrite_version', '') !== self::REWRITE_VERSION) {
            flush_rewrite_rules(false);
            update_option('wp_academy_rewrite_version', self::REWRITE_VERSION, true);
        }
    }

    /**
     * @param string[] $vars
     * @return string[]
     */
    public function registerQueryVars(array $vars): array
    {
        $vars[] = 'wpa_page';
        return $vars;
    }

    public function loadSingleCourseTemplate(string $template): string
    {
        if (is_singular(CoursePostType::SLUG)) {
            $custom = $this->pluginDir . 'templates/single-course.php';
            if (is_file($custom)) {
                $this->enqueueFrontendContext();
                $GLOBALS['wpa_frontend_ctx'] = $this->buildSingleCourseContext((int) get_queried_object_id());
                return $custom;
            }
        }
        return $template;
    }

    public function loadVirtualRouteTemplate(string $template): string
    {
        $page = get_query_var('wpa_page');
        if (!is_string($page) || $page === '') {
            return $template;
        }

        $this->enqueueFrontendContext();

        if ($page === 'checkout') {
            $GLOBALS['wpa_frontend_ctx'] = $this->buildCheckoutContext();
            return $this->pluginDir . 'templates/checkout.php';
        }

        if ($page === 'thank_you') {
            $GLOBALS['wpa_frontend_ctx'] = $this->buildThankYouContext();
            return $this->pluginDir . 'templates/thank-you.php';
        }

        if ($page === 'dashboard') {
            $GLOBALS['wpa_frontend_ctx'] = [
                'title'   => __('Student Dashboard', 'wp-academy-core'),
                'content' => $this->studentDashboard->renderShortcode([]),
            ];
            return $this->pluginDir . 'templates/app-shell.php';
        }

        if ($page === 'learn') {
            $GLOBALS['wpa_frontend_ctx'] = [
                'title'   => __('Learning Pathway', 'wp-academy-core'),
                'content' => $this->learningPathway->renderShortcode([]),
            ];
            return $this->pluginDir . 'templates/app-shell.php';
        }

        return $template;
    }

    public function renderCheckoutShortcode(): string
    {
        $this->enqueueFrontendContext();
        $GLOBALS['wpa_frontend_ctx'] = $this->buildCheckoutContext();
        ob_start();
        $embedded = true;
        include $this->pluginDir . 'templates/checkout.php';
        return (string) ob_get_clean();
    }

    public function renderThankYouShortcode(): string
    {
        $this->enqueueFrontendContext();
        $GLOBALS['wpa_frontend_ctx'] = $this->buildThankYouContext();
        ob_start();
        $embedded = true;
        include $this->pluginDir . 'templates/thank-you.php';
        return (string) ob_get_clean();
    }

    public static function getCheckoutUrl(string $productType, int $productId): string
    {
        $pageId = (int) get_option('wp_academy_checkout_page_id', 0);
        $base = ($pageId > 0 ? get_permalink($pageId) : '') ?: home_url('/academy-checkout/');
        return add_query_arg([
            'product_type' => $productType,
            'product_id'   => $productId,
        ], $base);
    }

    public static function getDashboardUrl(): string
    {
        $pageId = (int) get_option('wp_academy_dashboard_page_id', 0);
        return ($pageId > 0 ? get_permalink($pageId) : '') ?: home_url('/academy-dashboard/');
    }

    public static function getLearnUrl(int $courseId = 0, int $lessonId = 0): string
    {
        $pageId = (int) get_option('wp_academy_pathway_page_id', 0);
        $base = ($pageId > 0 ? get_permalink($pageId) : '') ?: home_url('/academy-learn/');
        $args = [];
        if ($courseId > 0) {
            $args['course_id'] = $courseId;
        }
        if ($lessonId > 0) {
            $args['lesson_id'] = $lessonId;
        }
        return !empty($args) ? add_query_arg($args, $base) : $base;
    }

    private function enqueueFrontendContext(): void
    {
        wp_enqueue_style('wp-academy-frontend');
        wp_enqueue_script('wp-academy-frontend-checkout');
        wp_localize_script('wp-academy-frontend-checkout', 'wpaFrontend', [
            'rest_url'      => rest_url('academy/v1/'),
            'nonce'         => wp_create_nonce('wp_rest'),
            'is_logged_in'  => is_user_logged_in(),
            'login_url'     => wp_login_url(),
            'dashboard_url' => self::getDashboardUrl(),
            'learn_url'     => self::getLearnUrl(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSingleCourseContext(int $courseId): array
    {
        $post = get_post($courseId);
        $sections = $this->structureResolver->getSectionsForCourse($courseId);
        $userId = get_current_user_id();
        $hasAccess = $userId > 0 ? $this->accessManager->canAccessCourse($userId, $courseId) : false;
        $sectionIds = array_map(static fn ($s) => (int) $s->getId(), $sections);
        $lessonsBySection = !empty($sectionIds) ? $this->structureResolver->getLessonsForSections($sectionIds) : [];
        $quizzesBySection = !empty($sectionIds) ? $this->quizService->getQuizzesForSections($sectionIds) : [];

        $totalLessons = 0;
        $curriculum = [];
        foreach ($sections as $section) {
            $sId = (int) $section->getId();
            $lessonIds = $lessonsBySection[$sId] ?? [];
            $lessons = [];
            foreach ($lessonIds as $lId) {
                $totalLessons++;
                $lessons[] = [
                    'id'           => (int) $lId,
                    'title'        => get_the_title((int) $lId),
                    'pricing_mode' => get_post_meta((int) $lId, '_wp_academy_pricing_mode', true) ?: 'inherit',
                ];
            }
            $quiz = $quizzesBySection[$sId] ?? null;
            $curriculum[] = [
                'id'          => $sId,
                'title'       => $section->getTitle(),
                'description' => $section->getDescription(),
                'featured_image_url' => $section->getFeaturedImageId() > 0
                    ? (wp_get_attachment_image_url($section->getFeaturedImageId(), 'large') ?: '')
                    : '',
                'preview_video_html' => VideoMediaRenderer::render(
                    $section->getPreviewVideoProvider(),
                    $section->getPreviewVideoUrl(),
                    $section->getPreviewVideoAttachmentId()
                ),
                'meeting_url' => $hasAccess ? $section->getMeetingUrl() : '',
                'meeting_time' => $hasAccess
                    ? $this->formatMeetingTime($section->getMeetingStartAt(), $section->getMeetingTimezone())
                    : '',
                'meeting_timezone' => $hasAccess ? $section->getMeetingTimezone() : '',
                'lessons'     => $lessons,
                'quiz'        => $quiz ? [
                    'id'    => $quiz->getId(),
                    'title' => get_the_title($quiz->getId()) ?: __('Section Quiz', 'wp-academy-core'),
                ] : null,
            ];
        }

        $pricingMode = get_post_meta($courseId, '_wp_academy_pricing_mode', true) ?: 'paid';
        $price = (float) get_post_meta($courseId, '_wp_academy_price', true);
        $config = $this->configurationService->getConfiguration();
        $currency = strtoupper((string) $config->get('default_currency', 'USD'));
        $certEnabled = get_post_meta($courseId, '_wp_academy_certificate_enabled', true) === '1';
        $prereqEnabled = get_option('wp_academy_enable_prerequisites', false) && get_post_meta($courseId, '_wp_academy_prerequisite_enabled', true) === '1';
        $prereqCourseId = $prereqEnabled ? (int) get_post_meta($courseId, '_wp_academy_prerequisite_course_id', true) : 0;

        $isEnrolled = false;
        if ($userId > 0) {
            foreach ($this->enrollmentService->getEnrollmentsForStudent($userId) as $enr) {
                if ($enr->getCourseId() === $courseId && $enr->getStatus() === 'active') {
                    $isEnrolled = true;
                    break;
                }
            }
        }

        $author = $post ? get_userdata((int) $post->post_author) : false;
        $salePrice = (float) get_post_meta($courseId, '_wp_academy_sale_price', true);
        $difficulty = (string) get_post_meta($courseId, '_wp_academy_difficulty_level', true);
        $difficultyLabels = [
            'all'          => __('All Levels', 'wp-academy-core'),
            'beginner'     => __('Beginner', 'wp-academy-core'),
            'intermediate' => __('Intermediate', 'wp-academy-core'),
            'expert'       => __('Expert', 'wp-academy-core'),
        ];
        $lines = static function (string $metaKey) use ($courseId): array {
            $raw = (string) get_post_meta($courseId, $metaKey, true);
            if (trim($raw) === '') {
                return [];
            }
            return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw) ?: [])));
        };
        $categories = [];
        $tags = [];
        if (function_exists('wp_get_object_terms')) {
            $catTerms = wp_get_object_terms($courseId, \WPAcademy\Content\CoursePostType::TAXONOMY_CATEGORY, ['fields' => 'names']);
            if (is_array($catTerms)) {
                $categories = array_values(array_map('strval', $catTerms));
            }
            $tagTerms = wp_get_object_terms($courseId, \WPAcademy\Content\CoursePostType::TAXONOMY_TAG, ['fields' => 'names']);
            if (is_array($tagTerms)) {
                $tags = array_values(array_map('strval', $tagTerms));
            }
        }
        $courseAttachments = [];
        $rawAttachments = get_post_meta($courseId, '_wp_academy_course_attachments', true);
        if (is_array($rawAttachments) && $hasAccess) {
            foreach (array_unique(array_map('absint', $rawAttachments)) as $attId) {
                $attUrl = $attId > 0 && function_exists('wp_get_attachment_url') ? (wp_get_attachment_url($attId) ?: '') : '';
                if ($attUrl !== '') {
                    $courseAttachments[] = [
                        'title' => (string) get_the_title($attId),
                        'url'   => $attUrl,
                    ];
                }
            }
        }

        return [
            'course_id'      => $courseId,
            'title'          => $post ? $post->post_title : '',
            'content'        => $post ? apply_filters('the_content', $post->post_content) : '',
            'excerpt'        => $post ? $post->post_excerpt : '',
            'thumb_url'      => get_the_post_thumbnail_url($courseId, 'large') ?: '',
            'preview_video_html' => VideoMediaRenderer::render(
                (string) get_post_meta($courseId, '_wp_academy_preview_video_provider', true),
                (string) get_post_meta($courseId, '_wp_academy_preview_video_url', true),
                (int) get_post_meta($courseId, '_wp_academy_preview_video_attachment_id', true)
            ),
            'instructor'     => $author ? $author->display_name : '',
            'difficulty_label' => $difficultyLabels[$difficulty] ?? '',
            'duration_hours'   => max(0, (int) get_post_meta($courseId, '_wp_academy_duration_hours', true)),
            'duration_minutes' => max(0, min(59, (int) get_post_meta($courseId, '_wp_academy_duration_minutes', true))),
            'what_will_learn'  => $lines('_wp_academy_what_will_learn'),
            'target_audience'  => $lines('_wp_academy_target_audience'),
            'materials_included' => $lines('_wp_academy_materials_included'),
            'requirements'     => $lines('_wp_academy_requirements'),
            'categories'       => $categories,
            'tags'             => $tags,
            'attachments'      => $courseAttachments,
            'curriculum'     => $curriculum,
            'section_count'  => count($sections),
            'lesson_count'   => $totalLessons,
            'quiz_count'     => count($quizzesBySection),
            'pricing_mode'   => $pricingMode,
            'price'          => $price,
            'sale_price'     => $salePrice,
            'currency'       => $currency,
            'cert_enabled'   => $certEnabled,
            'prereq_id'      => $prereqCourseId,
            'prereq_title'   => $prereqCourseId > 0 ? get_the_title($prereqCourseId) : '',
            'has_access'     => $hasAccess,
            'is_enrolled'    => $isEnrolled,
            'checkout_url'   => self::getCheckoutUrl('course', $courseId),
            'learn_url'      => self::getLearnUrl($courseId),
            'dashboard_url'  => self::getDashboardUrl(),
            'login_url'      => wp_login_url(get_permalink($courseId) ?: home_url('/')),
        ];
    }

    private function formatMeetingTime(string $startAt, string $timezone): string
    {
        if ($startAt === '' || $timezone === '') {
            return '';
        }

        try {
            $date = new \DateTimeImmutable($startAt, new \DateTimeZone($timezone));
        } catch (\Exception $e) {
            return '';
        }

        $format = trim((string) get_option('date_format', 'F j, Y') . ' ' . (string) get_option('time_format', 'g:i a'));
        return wp_date($format, $date->getTimestamp(), new \DateTimeZone($timezone));
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCheckoutContext(): array
    {
        $productType = isset($_GET['product_type']) ? sanitize_key((string) $_GET['product_type']) : '';
        $productId = isset($_GET['product_id']) ? absint($_GET['product_id']) : 0;

        // Backward-friendly query aliases
        if ($productId <= 0 && isset($_GET['course_id'])) {
            $productType = 'course';
            $productId = absint($_GET['course_id']);
        } elseif ($productId <= 0 && isset($_GET['lesson_id'])) {
            $productType = 'lesson';
            $productId = absint($_GET['lesson_id']);
        }

        if (!in_array($productType, ['course', 'lesson'], true)) {
            $productType = 'course';
        }

        $expectedPostType = $productType === 'course' ? CoursePostType::SLUG : LessonPostType::SLUG;
        $post = $productId > 0 ? get_post($productId) : null;
        $validProduct = $post && $post->post_type === $expectedPostType && $post->post_status === 'publish';

        $config = $this->configurationService->getConfiguration();
        $currency = strtoupper((string) $config->get('default_currency', 'USD'));
        $gateways = [];
        if ((string) $config->get('stripe_secret_key', '') !== '') {
            $gateways[] = [
                'id'    => 'stripe',
                'label' => __('Credit / Debit Card (Stripe)', 'wp-academy-core'),
                'desc'  => __('Pay on Stripe hosted checkout. Access activates after payment confirmation.', 'wp-academy-core'),
            ];
        }
        if ((string) $config->get('airwallex_api_key', '') !== '' && (string) $config->get('airwallex_client_id', '') !== '') {
            $gateways[] = [
                'id'    => 'airwallex',
                'label' => __('Airwallex Payment', 'wp-academy-core'),
                'desc'  => __('Pay through Airwallex hosted checkout.', 'wp-academy-core'),
            ];
        }

        $pricingMode = $validProduct ? (get_post_meta($productId, '_wp_academy_pricing_mode', true) ?: 'paid') : 'paid';
        $price = $validProduct ? (float) get_post_meta($productId, '_wp_academy_price', true) : 0.0;
        $user = is_user_logged_in() ? wp_get_current_user() : null;
        $alreadyHasAccess = ($validProduct && is_user_logged_in())
            ? ($productType === 'course'
                ? $this->accessManager->canAccessCourse(get_current_user_id(), $productId)
                : $this->accessManager->canAccessLesson(get_current_user_id(), $productId))
            : false;

        $currentUrl = self::getCheckoutUrl($productType, $productId);

        return [
            'valid'              => $validProduct,
            'product_type'       => $productType,
            'product_id'         => $productId,
            'product_title'      => $validProduct ? $post->post_title : '',
            'product_url'        => $validProduct ? (get_permalink($productId) ?: '') : '',
            'thumb_url'          => $validProduct ? (get_the_post_thumbnail_url($productId, 'medium') ?: '') : '',
            'pricing_mode'       => $pricingMode,
            'price'              => $price,
            'currency'           => $currency,
            'gateways'           => $gateways,
            'is_logged_in'       => is_user_logged_in(),
            'user_name'          => $user ? $user->display_name : '',
            'user_email'         => $user ? $user->user_email : '',
            'login_url'          => wp_login_url($currentUrl),
            'register_url'       => wp_registration_url(),
            'already_has_access' => $alreadyHasAccess,
            'learn_url'          => $productType === 'course' ? self::getLearnUrl($productId) : self::getDashboardUrl(),
            'dashboard_url'      => self::getDashboardUrl(),
            'cancelled'          => isset($_GET['cancel']) && $_GET['cancel'] === '1',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildThankYouContext(): array
    {
        $enrolledFree = isset($_GET['enrolled']) && $_GET['enrolled'] === '1';
        $cancelled = isset($_GET['cancel']) && $_GET['cancel'] === '1';
        $productType = isset($_GET['product_type']) ? sanitize_key((string) $_GET['product_type']) : 'course';
        $productId = isset($_GET['product_id']) ? absint($_GET['product_id']) : (isset($_GET['course_id']) ? absint($_GET['course_id']) : 0);
        $sessionId = isset($_GET['session_id']) ? sanitize_text_field(wp_unslash((string) $_GET['session_id'])) : '';

        $verified = false;
        $orderInfo = null;
        $userId = get_current_user_id();

        if ($userId > 0 && $enrolledFree && $productId > 0) {
            foreach ($this->enrollmentService->getEnrollmentsForStudent($userId) as $enr) {
                if ($enr->getCourseId() === $productId && $enr->getStatus() === 'active') {
                    $verified = true;
                    break;
                }
            }
        }

        if ($userId > 0 && !$cancelled && $productId > 0 && in_array($productType, ['course', 'lesson'], true)) {
            $activeEnts = $this->entitlementService->findActiveForResource($userId, $productType, $productId);
            if (!empty($activeEnts)) {
                $verified = true;
                $purchaseId = $activeEnts[0]->getPurchaseId();
                if ($purchaseId !== null) {
                    foreach ($this->purchaseService->findByUserId($userId) as $p) {
                        if ((int) $p->getId() === $purchaseId) {
                            $orderInfo = [
                                'purchase_id' => $p->getId(),
                                'amount'      => number_format($p->getAmountMinorUnits() / 100, 2),
                                'currency'    => $p->getCurrency(),
                                'provider'    => $p->getProvider(),
                                'reference'   => $p->getProviderReference(),
                                'created_at'  => $p->getCreatedAt()->format('Y-m-d H:i'),
                            ];
                            break;
                        }
                    }
                }
            }
        }

        return [
            'is_logged_in'  => is_user_logged_in(),
            'login_url'     => wp_login_url(),
            'enrolled_free' => $enrolledFree,
            'cancelled'     => $cancelled,
            'verified'      => $verified,
            'product_type'  => $productType,
            'product_id'    => $productId,
            'product_title' => $productId > 0 ? get_the_title($productId) : '',
            'session_id'    => $sessionId,
            'order'         => $orderInfo,
            'retry_url'     => $productId > 0 ? self::getCheckoutUrl($productType, $productId) : self::getDashboardUrl(),
            'learn_url'     => $productType === 'course' && $productId > 0 ? self::getLearnUrl($productId) : self::getDashboardUrl(),
            'dashboard_url' => self::getDashboardUrl(),
        ];
    }
}
