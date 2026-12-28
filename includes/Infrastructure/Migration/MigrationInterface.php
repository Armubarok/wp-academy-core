<?php
/**
 * Migration Interface.
 *
 * Contract for all database migrations.
 *
 * @package WPAcademy\Infrastructure\Migration
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Migration;

/**
 * Interface MigrationInterface
 *
 * All migrations must implement this interface.
 * Each migration represents a single, versioned database schema change.
 *
 * Design decisions:
 * - No down() method is required. Rollback is not mandatory.
 *   A separate ReversibleMigrationInterface may be introduced in a
 *   future phase if opt-in rollback is needed.
 * - Migrations should be written to be re-runnable (idempotent) where
 *   possible, using patterns like CREATE TABLE IF NOT EXISTS.
 * - DDL operations (CREATE TABLE, ALTER TABLE) cannot be rolled back
 *   via database transactions in MySQL.
 */
interface MigrationInterface
{
    /**
     * Get the unique version identifier for this migration.
     *
     * Versions determine execution order (sorted via natural string comparison)
     * and must be unique across all registered migrations.
     *
     * Convention: use zero-padded sequential numbers, e.g. "001", "002", "003".
     *
     * @return string The migration version identifier.
     */
    public function getVersion(): string;

    /**
     * Get a human-readable description of what this migration does.
     *
     * @return string The migration description.
     */
    public function getDescription(): string;

    /**
     * Execute the migration.
     *
     * Implementations should be designed to be re-runnable (idempotent)
     * where possible. Use patterns such as:
     * - CREATE TABLE IF NOT EXISTS
     * - Check column existence before ALTER TABLE ADD COLUMN
     *
     * @return void
     * @throws \RuntimeException If the migration cannot be completed.
     */
    public function up(): void;
}
