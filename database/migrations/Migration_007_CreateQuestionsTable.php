<?php
/**
 * Migration 007: Create Questions table.
 *
 * @package WPAcademy\Database\Migrations
 */

declare(strict_types=1);

namespace WPAcademy\Database\Migrations;

use WPAcademy\Infrastructure\Migration\MigrationInterface;

class Migration_007_CreateQuestionsTable implements MigrationInterface
{
    public function getVersion(): string
    {
        return '007';
    }

    public function getDescription(): string
    {
        return 'Create Questions table';
    }

    public function up(): void
    {
        global $wpdb;

        $tableName = $wpdb->prefix . 'academy_questions';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$tableName} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            quiz_id BIGINT UNSIGNED NOT NULL,
            question_type VARCHAR(50) NOT NULL,
            question_text TEXT NOT NULL,
            points INT NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY quiz_id (quiz_id)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
