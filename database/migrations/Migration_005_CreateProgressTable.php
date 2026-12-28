<?php
/**
 * Migration 005: Create Progress table.
 *
 * @package WPAcademy\Database\Migrations
 */

declare(strict_types=1);

namespace WPAcademy\Database\Migrations;

use WPAcademy\Infrastructure\Migration\MigrationInterface;

class Migration_005_CreateProgressTable implements MigrationInterface
{
    /**
     * Get the migration version.
     *
     * @return string
     */
    public function getVersion(): string
    {
        return '005';
    }

    /**
     * Get the migration description.
     *
     * @return string
     */
    public function getDescription(): string
    {
        return 'Create Progress table';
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

        $tableName = $wpdb->prefix . 'academy_progress';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$tableName} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            lesson_id BIGINT UNSIGNED NOT NULL,
            progress_percent INT NOT NULL DEFAULT 0,
            started_at DATETIME NOT NULL,
            last_accessed_at DATETIME NOT NULL,
            completed_at DATETIME,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY user_lesson (user_id, lesson_id)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
