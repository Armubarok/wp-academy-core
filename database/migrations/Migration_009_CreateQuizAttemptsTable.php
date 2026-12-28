<?php
/**
 * Migration 009: Create Quiz Attempts table.
 *
 * @package WPAcademy\Database\Migrations
 */

declare(strict_types=1);

namespace WPAcademy\Database\Migrations;

use WPAcademy\Infrastructure\Migration\MigrationInterface;

class Migration_009_CreateQuizAttemptsTable implements MigrationInterface
{
    public function getVersion(): string
    {
        return '009';
    }

    public function getDescription(): string
    {
        return 'Create Quiz Attempts table';
    }

    public function up(): void
    {
        global $wpdb;

        $tableName = $wpdb->prefix . 'academy_quiz_attempts';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$tableName} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            quiz_id BIGINT UNSIGNED NOT NULL,
            status VARCHAR(50) NOT NULL,
            score_percent INT NULL,
            is_passed TINYINT NULL,
            started_at DATETIME NOT NULL,
            submitted_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY user_quiz (user_id, quiz_id)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
