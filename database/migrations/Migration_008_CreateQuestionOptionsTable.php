<?php
/**
 * Migration 008: Create Question Options table.
 *
 * @package WPAcademy\Database\Migrations
 */

declare(strict_types=1);

namespace WPAcademy\Database\Migrations;

use WPAcademy\Infrastructure\Migration\MigrationInterface;

class Migration_008_CreateQuestionOptionsTable implements MigrationInterface
{
    public function getVersion(): string
    {
        return '008';
    }

    public function getDescription(): string
    {
        return 'Create Question Options table';
    }

    public function up(): void
    {
        global $wpdb;

        $tableName = $wpdb->prefix . 'academy_question_options';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$tableName} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            question_id BIGINT UNSIGNED NOT NULL,
            option_text TEXT NOT NULL,
            is_correct TINYINT NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY question_id (question_id)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
