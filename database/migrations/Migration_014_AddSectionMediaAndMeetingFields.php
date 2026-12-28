<?php
/**
 * Migration 014: Add media and meeting fields to sections.
 *
 * @package WPAcademy\Database\Migrations
 */

declare(strict_types=1);

namespace WPAcademy\Database\Migrations;

use WPAcademy\Infrastructure\Migration\MigrationInterface;

class Migration_014_AddSectionMediaAndMeetingFields implements MigrationInterface
{
    public function getVersion(): string
    {
        return '014';
    }

    public function getDescription(): string
    {
        return 'Add media and meeting fields to course sections';
    }

    public function up(): void
    {
        global $wpdb;

        $tableName = $wpdb->prefix . 'academy_sections';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$tableName} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            course_id BIGINT UNSIGNED NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            sort_order INT NOT NULL DEFAULT 0,
            featured_image_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            preview_video_provider VARCHAR(32) NOT NULL DEFAULT '',
            preview_video_url VARCHAR(2048) NOT NULL DEFAULT '',
            preview_video_attachment_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            meeting_provider VARCHAR(32) NOT NULL DEFAULT '',
            meeting_external_id VARCHAR(191) NOT NULL DEFAULT '',
            meeting_url VARCHAR(2048) NOT NULL DEFAULT '',
            meeting_start_at VARCHAR(32) NOT NULL DEFAULT '',
            meeting_duration SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            meeting_timezone VARCHAR(64) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY course_id (course_id)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
