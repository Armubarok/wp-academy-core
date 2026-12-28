<?php
/**
 * Activator.
 *
 * Handles plugin activation.
 *
 * @package WPAcademy\Core
 */

declare(strict_types=1);

namespace WPAcademy\Core;

use WPAcademy\Infrastructure\Migration\MigrationManager;
use WPAcademy\Infrastructure\Migration\MigrationRegistry;

/**
 * Class Activator
 *
 * Performs activation tasks:
 * 1. Bootstraps the migration infrastructure (tracking table).
 * 2. Registers all available migrations.
 * 3. Executes pending migrations.
 * 4. Stores initial plugin options.
 *
 * The static activate() method is the entry point for
 * register_activation_hook(). It creates its own dependencies
 * internally — this is acceptable for an activation callback
 * that WordPress invokes with no parameters.
 */
class Activator
{
    /**
     * Handle plugin activation.
     *
     * Called by WordPress via register_activation_hook().
     * If a migration fails, this method throws, which causes WordPress
     * to prevent activation and display an error to the administrator.
     *
     * @return void
     * @throws \RuntimeException If any migration fails.
     */
    public static function activate(): void
    {
        global $wpdb;

        $registry = new MigrationRegistry();

        // Register all available migrations.
        // Phase 0/1: No migrations to register yet.
        // Future phases will add LMS schema migrations here.
        static::registerMigrations($registry);

        $manager = new MigrationManager($wpdb, $registry);
        $manager->runPending();

        // Register roles and capabilities
        static::registerRolesAndCapabilities();

        // Store the plugin version for future upgrade detection.
        update_option('wp_academy_core_version', WP_ACADEMY_CORE_VERSION);

        // Flush rewrite rules for custom endpoints
        flush_rewrite_rules();
    }

    /**
     * Run migrations when an existing installation is upgraded.
     *
     * @return void
     */
    public static function maybeUpgrade(): void
    {
        $installedVersion = (string) get_option('wp_academy_core_version', '');
        if ($installedVersion === '' || version_compare($installedVersion, WP_ACADEMY_CORE_VERSION, '>=')) {
            return;
        }

        global $wpdb;

        $registry = new MigrationRegistry();
        static::registerMigrations($registry);
        $manager = new MigrationManager($wpdb, $registry);
        $manager->runPending();

        update_option('wp_academy_core_version', WP_ACADEMY_CORE_VERSION);
    }

    /**
     * Capabilities granted to instructors for managing their own academy content.
     *
     * @var string[]
     */
    public const INSTRUCTOR_CAPS = [
        'read',
        'edit_academy_courses',
        'edit_published_academy_courses',
        'publish_academy_courses',
        'delete_academy_courses',
        'delete_published_academy_courses',
        'read_academy_reports',
    ];

    /**
     * Additional capabilities granted exclusively to administrators.
     *
     * @var string[]
     */
    public const ADMIN_ONLY_CAPS = [
        'manage_academy_options',
        'edit_others_academy_courses',
        'delete_others_academy_courses',
        'edit_private_academy_courses',
        'delete_private_academy_courses',
        'read_private_academy_courses',
        'manage_academy_students',
    ];

    /**
     * Register Academy roles and capabilities.
     *
     * @return void
     */
    protected static function registerRolesAndCapabilities(): void
    {
        $instructorCaps = array_fill_keys(self::INSTRUCTOR_CAPS, true);

        // 1. Create Instructor Role
        add_role('instructor', 'Instructor', $instructorCaps);

        // 2. Create Student Role
        add_role('student', 'Student', [
            'read' => true,
        ]);

        // 3. Ensure existing roles have all required capabilities
        static::ensureCapabilities();
    }

    /**
     * Idempotently sync academy capabilities onto existing instructor and administrator roles.
     *
     * @return void
     */
    public static function ensureCapabilities(): void
    {
        $instructorRole = get_role('instructor');
        if ($instructorRole) {
            foreach (self::INSTRUCTOR_CAPS as $cap) {
                if (method_exists($instructorRole, 'has_cap') ? !$instructorRole->has_cap($cap) : true) {
                    $instructorRole->add_cap($cap);
                }
            }
        }

        $adminRole = get_role('administrator');
        if ($adminRole) {
            foreach (array_merge(self::INSTRUCTOR_CAPS, self::ADMIN_ONLY_CAPS) as $cap) {
                if ($cap === 'read') {
                    continue;
                }
                if (method_exists($adminRole, 'has_cap') ? !$adminRole->has_cap($cap) : true) {
                    $adminRole->add_cap($cap);
                }
            }
        }
    }

    /**
     * Register all available migrations.
     *
     * Separated into its own method for clarity and future extensibility.
     * Each phase will add new migration registrations here.
     *
     * @param MigrationRegistry $registry The migration registry.
     * @return void
     */
    protected static function registerMigrations(MigrationRegistry $registry): void
    {
        // Phase 2C: LMS Schema Migrations
        $registry->register(new \WPAcademy\Database\Migrations\Migration_002_CreateSectionsTable());
        $registry->register(new \WPAcademy\Database\Migrations\Migration_003_CreatePurchasesTable());
        $registry->register(new \WPAcademy\Database\Migrations\Migration_004_CreateEntitlementsTable());
        $registry->register(new \WPAcademy\Database\Migrations\Migration_005_CreateProgressTable());
        $registry->register(new \WPAcademy\Database\Migrations\Migration_006_CreateCompletionsTable());

        // Phase 7C: Quiz Database Migrations
        $registry->register(new \WPAcademy\Database\Migrations\Migration_007_CreateQuestionsTable());
        $registry->register(new \WPAcademy\Database\Migrations\Migration_008_CreateQuestionOptionsTable());
        $registry->register(new \WPAcademy\Database\Migrations\Migration_009_CreateQuizAttemptsTable());
        $registry->register(new \WPAcademy\Database\Migrations\Migration_010_CreateQuizAttemptAnswersTable());

        // Phase 8C: Certificate Database Migration
        $registry->register(new \WPAcademy\Database\Migrations\Migration_011_CreateCertificatesTable());

        // Phase 9G.2: Enrollment Schema Migration
        $registry->register(new \WPAcademy\Database\Migrations\Migration_012_CreateEnrollmentsTable());

        // Phase 9Q.1: Certificate Templates Schema Migration
        $registry->register(new \WPAcademy\Database\Migrations\Migration_013_CreateCertificateTemplatesTable());

        // Course media and live-session schema.
        $registry->register(new \WPAcademy\Database\Migrations\Migration_014_AddSectionMediaAndMeetingFields());
    }
}
