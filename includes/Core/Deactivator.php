<?php
/**
 * Deactivator.
 *
 * Handles plugin deactivation.
 *
 * @package WPAcademy\Core
 */

declare(strict_types=1);

namespace WPAcademy\Core;

/**
 * Class Deactivator
 *
 * Performs minimal cleanup when the plugin is deactivated.
 *
 * Per AGENT_RULES.md and PRD.md, deactivation must NOT:
 * - Delete database tables
 * - Delete learning data
 * - Delete purchase data
 * - Delete entitlements
 * - Delete user progress
 * - Delete certificates
 *
 * No destructive cleanup occurs on deactivation.
 * Data removal is handled only by the uninstall process.
 */
class Deactivator
{
    /**
     * Handle plugin deactivation.
     *
     * Called by WordPress via register_deactivation_hook().
     * Only performs safe, non-destructive cleanup.
     *
     * @return void
     */
    public static function deactivate(): void
    {
        // Clear plugin-specific transients.
        delete_transient('wp_academy_core_activated');

        // Future phases may add:
        // - Unscheduling cron events.
        // - Clearing object caches.
        // No data deletion occurs here.
    }
}
