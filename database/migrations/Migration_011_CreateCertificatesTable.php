<?php
/**
 * Create Certificates Table Migration.
 *
 * @package WPAcademy\Database\Migrations
 */

declare(strict_types=1);

namespace WPAcademy\Database\Migrations;

use WPAcademy\Infrastructure\Migration\MigrationInterface;

class Migration_011_CreateCertificatesTable implements MigrationInterface
{
    public function getVersion(): string
    {
        return '011';
    }

    public function getDescription(): string
    {
        return 'Create certificates table';
    }

    public function up(): void
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'academy_certificates';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table_name} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            certificate_uuid VARCHAR(36) NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            course_id BIGINT UNSIGNED NOT NULL,
            completion_id BIGINT UNSIGNED NOT NULL,
            score_percent INT NULL,
            issued_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY certificate_uuid (certificate_uuid),
            UNIQUE KEY completion_id (completion_id),
            KEY user_course (user_id, course_id)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
