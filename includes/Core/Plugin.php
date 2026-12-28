<?php
/**
 * Plugin.
 *
 * Main plugin orchestrator.
 *
 * @package WPAcademy\Core
 */

declare(strict_types=1);

namespace WPAcademy\Core;

/**
 * Class Plugin
 *
 * Central plugin class responsible for initializing WordPress hooks
 * and providing access to plugin metadata.
 *
 * This is NOT a singleton. It is a normal class instantiated once
 * by the bootstrap file. Dependencies are passed via constructor.
 * There is no getInstance() method.
 */
class Plugin
{
    /**
     * Plugin version.
     *
     * @var string
     */
    private string $version;

    /**
     * Absolute path to the main plugin file.
     *
     * @var string
     */
    private string $pluginFile;

    /**
     * Create a new Plugin instance.
     *
     * @param string $version    The plugin version (e.g. "0.1.0").
     * @param string $pluginFile Absolute path to the main plugin file.
     */
    public function __construct(string $version, string $pluginFile)
    {
        $this->version    = $version;
        $this->pluginFile = $pluginFile;
    }

    /**
     * Initialize the plugin.
     *
     * Registers WordPress hooks for the plugin's runtime operation.
     * Called on the `plugins_loaded` action to ensure WordPress core
     * and other plugins are fully loaded first.
     *
     * @return void
     */
    public function init(): void
    {
        Activator::maybeUpgrade();

        // Keep instructor/admin capabilities synced on existing installations after plugin upgrades.
        Activator::ensureCapabilities();

        // Phase 3: Register Content Types
        $coursePostType = new \WPAcademy\Content\CoursePostType();
        $lessonPostType = new \WPAcademy\Content\LessonPostType();
        $quizPostType   = new \WPAcademy\Content\QuizPostType();
        $registrar = new \WPAcademy\Content\PostTypeRegistrar($coursePostType, $lessonPostType, $quizPostType);
        $registrar->init();

        // Phase 9I.1: Configuration
        $wpConfigurationRepository = new \WPAcademy\Infrastructure\Configuration\WpConfigurationRepository();
        $configurationService = new \WPAcademy\Application\Configuration\ConfigurationService($wpConfigurationRepository);

        // Phase 9G.3: Enrollment
        global $wpdb;
        $wpEnrollmentRepository = new \WPAcademy\Infrastructure\Enrollment\WpdbEnrollmentRepository($wpdb);
        $enrollmentService = new \WPAcademy\Application\Enrollment\EnrollmentService($wpEnrollmentRepository);
        $wpPurchaseRepository = new \WPAcademy\Infrastructure\Purchase\WpdbPurchaseRepository($wpdb);
        $purchaseService = new \WPAcademy\Application\Purchase\PurchaseService($wpPurchaseRepository);

        // Phase 9G.5 / 9G.6: Read-Only Lookups
        $wpEntitlementRepository = new \WPAcademy\Infrastructure\Entitlement\WpdbEntitlementRepository($wpdb);
        $entitlementService = new \WPAcademy\Application\Entitlement\EntitlementService($wpEntitlementRepository);
        
        $wpCompletionRepository  = new \WPAcademy\Infrastructure\Completion\WpdbCompletionRepository($wpdb);

        // Phase 9F: Gateways and Fulfillment
        $paymentFulfillmentService = new \WPAcademy\Application\Purchase\PaymentFulfillmentService($purchaseService, $entitlementService);
        
        $stripeGateway = new \WPAcademy\Infrastructure\Payment\Gateways\StripeGateway($configurationService, $paymentFulfillmentService);
        $airwallexGateway = new \WPAcademy\Infrastructure\Payment\Gateways\AirwallexGateway($configurationService, $paymentFulfillmentService);
        
        // WooCommerceAdapter handles order completion (processing/completed), refunds, cancellations, and product mapping UI.
        // Do not also register legacy WooCommerceCheckoutListener here to avoid duplicate order processing hooks.
        
        $wpProgressRepository = new \WPAcademy\Infrastructure\Progress\WpdbProgressRepository($wpdb);

        // Build real ContentStructureResolver and AccessManager
        $wpSectionRepository = new \WPAcademy\Infrastructure\Section\WpdbSectionRepository($wpdb);
        $contentStructureResolver = new \WPAcademy\Application\Content\ContentStructureResolver($wpSectionRepository);
        
        $accessManager = new \WPAcademy\Application\Access\AccessManager(
            $contentStructureResolver, 
            $wpEntitlementRepository,
            $wpEnrollmentRepository,
            $wpCompletionRepository
        );

        $progressService = new \WPAcademy\Application\Progress\ProgressService($wpProgressRepository, $accessManager);

        $wpQuizAttemptRepository = new \WPAcademy\Infrastructure\Quiz\WpdbQuizAttemptRepository($wpdb);
        $wpQuizAttemptAnswerRepository = new \WPAcademy\Infrastructure\Quiz\WpdbQuizAttemptAnswerRepository($wpdb);
        $wpQuestionOptionRepository = new \WPAcademy\Infrastructure\Quiz\WpdbQuestionOptionRepository($wpdb);
        $wpQuestionRepository = new \WPAcademy\Infrastructure\Quiz\WpdbQuestionRepository($wpdb);
        
        $quizScoringService = new \WPAcademy\Application\Quiz\QuizScoringService(
            $wpQuestionRepository,
            $wpQuestionOptionRepository
        );

        $quizAttemptService = new \WPAcademy\Application\Quiz\QuizAttemptService(
            $wpQuizAttemptRepository,
            $wpQuizAttemptAnswerRepository,
            $quizScoringService,
            $accessManager,
            $contentStructureResolver
        );

        $wpCertificateRepository = new \WPAcademy\Infrastructure\Certificate\WpdbCertificateRepository($wpdb);
        $certificateService = new \WPAcademy\Application\Certificate\CertificateService(
            $wpCompletionRepository,
            $wpCertificateRepository
        );

        $wpCertificateTemplateRepository = new \WPAcademy\Infrastructure\Certificate\WpdbCertificateTemplateRepository($wpdb);
        $certificateTemplateService = new \WPAcademy\Application\Certificate\CertificateTemplateService($wpCertificateTemplateRepository);
        
        $uploadDir = wp_upload_dir();
        $fpdiGenerator = new \WPAcademy\Infrastructure\Certificate\FpdiCertificateGenerator($uploadDir['basedir'] . '/wp-academy');
        $certificateGenerationService = new \WPAcademy\Application\Certificate\CertificateGenerationService(
            $certificateService,
            $certificateTemplateService,
            $fpdiGenerator
        );

        $completionService = new \WPAcademy\Application\Completion\CourseCompletionService(
            $contentStructureResolver,
            $progressService,
            $wpCompletionRepository,
            $certificateGenerationService
        );

        // Phase 9G.4 / 9G.6: Student Admin
        $studentAdmin = new \WPAcademy\Application\Admin\StudentAdmin(
            $enrollmentService,
            $wpPurchaseRepository,
            $entitlementService,
            $progressService,
            $quizAttemptService,
            $certificateService,
            $completionService,
            $configurationService,
            $purchaseService,
            $certificateGenerationService,
            $wpQuizAttemptAnswerRepository,
            $wpQuestionRepository,
            $wpQuestionOptionRepository
        );

        // Phase 9H.2: Reports Admin
        $reportsAdmin = new \WPAcademy\Application\Admin\ReportsAdmin(
            $enrollmentService,
            $purchaseService,
            $entitlementService,
            $progressService,
            $quizAttemptService,
            $certificateService,
            $completionService,
            $configurationService
        );
        $reportsAdmin->init();

        // Phase 9I.2: Configuration Admin
        $configurationAdmin = new \WPAcademy\Application\Admin\ConfigurationAdmin($configurationService);
        $configurationAdmin->init();

        // Phase 9Q: Admin Certificate Controller
        $adminCertificateController = new \WPAcademy\Application\Admin\AdminCertificateController($certificateTemplateService);
        $adminCertificateController->init();

        // Phase 9C: Admin Menu & Tutor-LMS-style Course Builder
        $sectionService = new \WPAcademy\Application\Section\SectionService($wpSectionRepository);
        $instructorAuth = new \WPAcademy\Application\Admin\InstructorAuthorization($wpSectionRepository);
        $wpQuizRepository = new \WPAcademy\Infrastructure\Quiz\WpQuizRepository();
        $quizService = new \WPAcademy\Application\Quiz\QuizService($wpQuizRepository);
        $questionService = new \WPAcademy\Application\Quiz\QuestionService($wpQuestionRepository);
        $questionOptionService = new \WPAcademy\Application\Quiz\QuestionOptionService($wpQuestionOptionRepository);
        $meetingProviderService = new \WPAcademy\Infrastructure\Meeting\MeetingProviderService();

        $courseBuilderAdmin = new \WPAcademy\Application\Admin\CourseBuilderAdmin(
            $instructorAuth,
            $sectionService,
            $quizService,
            $questionService,
            $questionOptionService,
            $certificateTemplateService,
            $enrollmentService,
            $meetingProviderService
        );
        $courseBuilderAdmin->init();

        $dashboardAdmin = new \WPAcademy\Application\Admin\DashboardAdmin(
            $enrollmentService,
            $purchaseService,
            $completionService
        );
        $adminMenuRegistrar = new \WPAcademy\Application\Admin\AdminMenuRegistrar($dashboardAdmin, $studentAdmin, $reportsAdmin, $configurationAdmin, $adminCertificateController, $courseBuilderAdmin);
        $adminMenuRegistrar->init();
        $meetingIntegrationsAdmin = new \WPAcademy\Application\Admin\MeetingIntegrationsAdmin($meetingProviderService);
        $meetingIntegrationsAdmin->init();

        // Phase 9D: Course Metaboxes (kept compatible when using WP native editor)
        $courseMetabox = new \WPAcademy\Application\Admin\CourseMetabox(
            $instructorAuth,
            $sectionService,
            $certificateTemplateService,
            $enrollmentService
        );
        $courseMetabox->init();

        // Phase 9E: Lesson Metaboxes
        $wpCourseRepository = new \WPAcademy\Infrastructure\Course\WpCourseRepository();
        $lessonMetabox = new \WPAcademy\Application\Admin\LessonMetabox($instructorAuth, $wpCourseRepository, $sectionService);
        $lessonMetabox->init();

        // Phase 9F: Quiz Metaboxes
        $quizMetabox = new \WPAcademy\Application\Admin\QuizMetabox(
            $instructorAuth,
            $quizService,
            $questionService,
            $wpQuestionRepository,
            $questionOptionService,
            $sectionService
        );
        $quizMetabox->init();

        // Phase 9L.3: Frontend Learning Pathway
        $courseService = new \WPAcademy\Application\Course\CourseService($wpCourseRepository);
        $wpLessonRepository = new \WPAcademy\Infrastructure\Lesson\WpLessonRepository($wpCourseRepository);
        $lessonService = new \WPAcademy\Application\Lesson\LessonService($wpLessonRepository, $courseService);

        $studentLearningPathway = new \WPAcademy\Application\Frontend\StudentLearningPathway(
            $enrollmentService,
            $courseService,
            $lessonService,
            $progressService,
            $accessManager,
            $contentStructureResolver,
            $completionService,
            $quizService,
            $quizAttemptService,
            $questionService,
            $questionOptionService,
            $certificateService
        );
        $studentLearningPathway->init();

        // Phase 9S: Student Dashboard
        $studentDashboard = new \WPAcademy\Application\Frontend\StudentDashboard(
            $enrollmentService,
            $courseService,
            $progressService,
            $completionService,
            $quizService,
            $quizAttemptService,
            $purchaseService,
            $entitlementService,
            $certificateService,
            $accessManager,
            $contentStructureResolver
        );
        $studentDashboard->init();

        $frontendPagesController = new \WPAcademy\Application\Frontend\FrontendPagesController(
            dirname($this->pluginFile),
            $configurationService,
            $contentStructureResolver,
            $accessManager,
            $enrollmentService,
            $entitlementService,
            $purchaseService,
            $quizService,
            $studentDashboard,
            $studentLearningPathway
        );
        $frontendPagesController->init();

        $studentProgressController = new \WPAcademy\Application\Frontend\StudentProgressController(
            $progressService,
            $accessManager,
            $completionService,
            $contentStructureResolver
        );
        $studentProgressController->init();

        $studentQuizController = new \WPAcademy\Application\Frontend\StudentQuizController(
            $quizService,
            $quizAttemptService,
            $questionService,
            $questionOptionService
        );
        $studentQuizController->init();

        // Phase 9Q Frontend Controllers
        $studentCertificateController = new \WPAcademy\Application\Frontend\StudentCertificateController($certificateService);
        $studentCertificateController->init();

        $publicVerificationController = new \WPAcademy\Application\Frontend\PublicCertificateVerificationController($wpCertificateRepository);
        $publicVerificationController->init();

        // Phase 9R: WooCommerce Commerce Adapter
        $wooCommerceAdapter = new \WPAcademy\Integrations\WooCommerce\WooCommerceAdapter(
            $purchaseService,
            $entitlementService,
            $wpPurchaseRepository
        );
        $wooCommerceAdapter->init();

        // Phase 9T: REST API
        add_action('rest_api_init', function() use (
            $courseService,
            $accessManager,
            $enrollmentService,
            $progressService,
            $completionService,
            $quizService,
            $quizAttemptService,
            $purchaseService,
            $entitlementService,
            $certificateService,
            $configurationService,
            $stripeGateway,
            $airwallexGateway,
            $wpPurchaseRepository
        ) {
            $courseRestController = new \WPAcademy\REST\CourseRestController($courseService, $accessManager);
            $courseRestController->register_routes();

            $studentRestController = new \WPAcademy\REST\StudentRestController(
                $enrollmentService,
                $courseService,
                $progressService,
                $completionService,
                $quizService,
                $quizAttemptService,
                $purchaseService,
                $entitlementService,
                $certificateService
            );
            $studentRestController->register_routes();

            $webhookRestController = new \WPAcademy\REST\WebhookRestController($stripeGateway, $airwallexGateway);
            $webhookRestController->register_routes();

            $checkoutRestController = new \WPAcademy\REST\CheckoutRestController(
                $configurationService,
                $stripeGateway,
                $airwallexGateway,
                $enrollmentService,
                $wpPurchaseRepository,
                $entitlementService
            );
            $checkoutRestController->register_routes();
        });

        // Future phases will register:
        // - Admin menu hooks
        // - REST API route registration
        // - Frontend rendering hooks
        // - Integration hooks (WooCommerce, etc.)
    }

    /**
     * Get the plugin version.
     *
     * @return string
     */
    public function getVersion(): string
    {
        return $this->version;
    }

    /**
     * Get the absolute path to the main plugin file.
     *
     * @return string
     */
    public function getPluginFile(): string
    {
        return $this->pluginFile;
    }

    /**
     * Get the absolute path to the plugin directory.
     *
     * @return string Path with trailing slash.
     */
    public function getPluginDir(): string
    {
        return plugin_dir_path($this->pluginFile);
    }

    /**
     * Get the URL to the plugin directory.
     *
     * @return string URL with trailing slash.
     */
    public function getPluginUrl(): string
    {
        return plugin_dir_url($this->pluginFile);
    }
}
