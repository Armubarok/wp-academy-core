<?php
/**
 * Migration 006: Create Completions table.
 *
 * @package WPAcademy\Database\Migrations
 */

declare(strict_types=1);

namespace WPAcademy\Database\Migrations;

use WPAcademy\Infrastructure\Migration\MigrationInterface;

class Migration_006_CreateCompletionsTable implements MigrationInterface
{
    /**
     * Get the migration version.
     *
     * @return string
     */
    public function getVersion(): string
    {
        return '006';
    }

    /**
     * Get the migration description.
     *
     * @return string
     */
    public function getDescription(): string
    {
        return 'Create Completions table';
    }

    /**
     * Execute the migration.
     *
     * @return void
     * @throws \RuntimeException If the table creation fails.
     */
    public function up(): void
    {
        global $wpdb;

        $tableName = $wpdb->prefix . 'academy_completions';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$tableName} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            course_id BIGINT UNSIGNED NOT NULL,
            completed_at DATETIME NOT NULL,
            certificate_id VARCHAR(255) NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY user_course (user_id, course_id)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
