<?php
/**
 * Migration 010: Create Quiz Attempt Answers table.
 *
 * @package WPAcademy\Database\Migrations
 */

declare(strict_types=1);

namespace WPAcademy\Database\Migrations;

use WPAcademy\Infrastructure\Migration\MigrationInterface;

class Migration_010_CreateQuizAttemptAnswersTable implements MigrationInterface
{
    public function getVersion(): string
    {
        return '010';
    }

    public function getDescription(): string
    {
        return 'Create Quiz Attempt Answers table';
    }

    public function up(): void
    {
        global $wpdb;

        $tableName = $wpdb->prefix . 'academy_quiz_attempt_answers';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$tableName} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            attempt_id BIGINT UNSIGNED NOT NULL,
            question_id BIGINT UNSIGNED NOT NULL,
            selected_option_id BIGINT UNSIGNED NULL,
            answer_text TEXT NULL,
            awarded_points INT NOT NULL,
            is_correct TINYINT NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY attempt_question (attempt_id, question_id)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
