<?php
/**
 * Migration 003: Create Purchases table.
 *
 * @package WPAcademy\Database\Migrations
 */

declare(strict_types=1);

namespace WPAcademy\Database\Migrations;

use WPAcademy\Infrastructure\Migration\MigrationInterface;

class Migration_003_CreatePurchasesTable implements MigrationInterface
{
    /**
     * Get the migration version.
     *
     * @return string
     */
    public function getVersion(): string
    {
        return '003';
    }

    /**
     * Get the migration description.
     *
     * @return string
     */
    public function getDescription(): string
    {
        return 'Create Purchases table';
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

        $tableName = $wpdb->prefix . 'academy_purchases';
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$tableName} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            product_type VARCHAR(50) NOT NULL,
            product_id BIGINT UNSIGNED NOT NULL,
            amount_minor_units BIGINT UNSIGNED NOT NULL,
            currency VARCHAR(3) NOT NULL,
            status VARCHAR(50) NOT NULL,
            provider VARCHAR(100) NOT NULL,
            provider_reference VARCHAR(255),
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY provider_ref (provider, provider_reference)
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
