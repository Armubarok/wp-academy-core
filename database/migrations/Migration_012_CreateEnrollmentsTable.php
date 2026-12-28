<?php
/**
 * Migration 012: Create Enrollments table.
 *
 * @package WPAcademy\Database\Migrations
 */

declare(strict_types=1);

namespace WPAcademy\Database\Migrations;

use WPAcademy\Infrastructure\Migration\MigrationInterface;

class Migration_012_CreateEnrollmentsTable implements MigrationInterface
{
    /**
     * Get the migration version.
     *
     * @return string
     */
    public function getVersion(): string
    {
        return '012';
    }

    /**
     * Get the migration description.
     *
     * @return string
     */
    public function getDescription(): string
    {
        return 'Create Enrollments table';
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

        $tableName = $wpdb->prefix . 'academy_enrollments';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$tableName} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            course_id BIGINT UNSIGNED NOT NULL,
            status VARCHAR(50) NOT NULL,
            enrolled_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY user_course (user_id, course_id),
            KEY status_lookup (status),
            KEY user_lookup (user_id),
            KEY course_lookup (course_id)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
