<?php
/**
 * Migration 004: Create Entitlements table.
 *
 * @package WPAcademy\Database\Migrations
 */

declare(strict_types=1);

namespace WPAcademy\Database\Migrations;

use WPAcademy\Infrastructure\Migration\MigrationInterface;

class Migration_004_CreateEntitlementsTable implements MigrationInterface
{
    /**
     * Get the migration version.
     *
     * @return string
     */
    public function getVersion(): string
    {
        return '004';
    }

    /**
     * Get the migration description.
     *
     * @return string
     */
    public function getDescription(): string
    {
        return 'Create Entitlements table';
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

        $tableName = $wpdb->prefix . 'academy_entitlements';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$tableName} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            resource_type VARCHAR(50) NOT NULL,
            resource_id BIGINT UNSIGNED NOT NULL,
            source VARCHAR(50) NOT NULL,
            purchase_id BIGINT UNSIGNED,
            status VARCHAR(50) NOT NULL,
            granted_at DATETIME NOT NULL,
            expires_at DATETIME,
            revoked_at DATETIME,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY purchase_id (purchase_id),
            KEY access_lookup (user_id, resource_type, resource_id, status)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
