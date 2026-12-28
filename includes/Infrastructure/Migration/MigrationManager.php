<?php
/**
 * Migration Manager.
 *
 * Orchestrates the execution of database migrations.
 *
 * @package WPAcademy\Infrastructure\Migration
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Migration;

/**
 * Class MigrationManager
 *
 * Responsible for:
 * - Creating and maintaining the migration tracking table (infrastructure).
 * - Determining which migrations are pending.
 * - Executing pending migrations sequentially by version.
 * - Recording successful migrations.
 * - Stopping immediately on failure (fail-fast).
 *
 * The migration tracking table is infrastructure, NOT a migration.
 * It is created by ensureTrackingTable() using CREATE TABLE IF NOT EXISTS
 * before any migration is evaluated.
 *
 * Execution error handling:
 * - DDL operations cannot be rolled back via MySQL transactions.
 *   Therefore, migrations are NOT wrapped in database transactions.
 * - Each migration's up() is wrapped in try/catch for error handling.
 * - Failed migrations are NOT recorded, allowing retry on next activation.
 * - Subsequent migrations are NOT executed after a failure (fail-fast).
 */
class MigrationManager
{
    /**
     * WordPress database instance.
     *
     * @var \wpdb
     */
    private $wpdb;

    /**
     * Migration registry.
     *
     * @var MigrationRegistry
     */
    private MigrationRegistry $registry;

    /**
     * Full table name for migration tracking (including WP prefix).
     *
     * @var string
     */
    private string $tableName;

    /**
     * Create a new MigrationManager instance.
     *
     * Dependencies are injected via constructor. No singleton, no globals.
     *
     * @param \wpdb             $wpdb     WordPress database instance.
     * @param MigrationRegistry $registry The migration registry containing all available migrations.
     */
    public function __construct($wpdb, MigrationRegistry $registry)
    {
        $this->wpdb      = $wpdb;
        $this->registry  = $registry;
        $this->tableName = $wpdb->prefix . 'academy_migrations';
    }

    /**
     * Ensure the migration tracking table exists.
     *
     * This is infrastructure bootstrapping, not a migration.
     * Uses CREATE TABLE IF NOT EXISTS for idempotency.
     *
     * The tracking table stores:
     * - version:     Unique migration version identifier.
     * - description: Human-readable description of the migration.
     * - executed_at: Timestamp when the migration was executed.
     *
     * The UNIQUE KEY on version prevents duplicate migration records
     * even under concurrent execution.
     *
     * @return void
     */
    public function ensureTrackingTable(): void
    {
        $charsetCollate = $this->wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$this->tableName} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            version VARCHAR(191) NOT NULL,
            description VARCHAR(500) NOT NULL DEFAULT '',
            executed_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY version (version)
        ) {$charsetCollate};";

        $this->wpdb->query($sql);
    }

    /**
     * Run all pending migrations.
     *
     * Execution sequence:
     * 1. Ensure the tracking table exists.
     * 2. Load completed migration versions from the tracking table.
     * 3. Get all registered migrations sorted by version.
     * 4. Skip already-completed migrations.
     * 5. Execute each pending migration's up() method.
     * 6. Record the migration on success.
     * 7. Stop immediately on failure (fail-fast).
     *
     * @return string[] Array of successfully executed migration versions.
     * @throws \RuntimeException If any migration fails. The exception wraps
     *                           the original error for diagnostic purposes.
     */
    public function runPending(): array
    {
        $this->ensureTrackingTable();

        $completedVersions = $this->getCompletedVersions();
        $migrations        = $this->registry->getMigrations();
        $executed          = [];

        foreach ($migrations as $migration) {
            $version = $migration->getVersion();

            // Skip already-completed migrations.
            if (in_array($version, $completedVersions, true)) {
                continue;
            }

            try {
                $migration->up();
                $this->recordMigration($migration);
                $executed[] = $version;
            } catch (\Throwable $e) {
                // Log the failure details for administrator diagnosis.
                error_log(
                    sprintf(
                        'WP Academy Core: Migration %s (%s) failed: %s in %s:%d',
                        $version,
                        $migration->getDescription(),
                        $e->getMessage(),
                        $e->getFile(),
                        $e->getLine()
                    )
                );

                // Fail-fast: do not execute subsequent migrations.
                // The failed migration is NOT recorded, so it will be
                // retried on the next activation/migration run.
                throw new \RuntimeException(
                    sprintf(
                        'Migration %s failed: %s',
                        $version,
                        $e->getMessage()
                    ),
                    0,
                    $e
                );
            }
        }

        return $executed;
    }

    /**
     * Get all completed migration versions from the tracking table.
     *
     * @return string[] Array of version strings, sorted ascending.
     */
    public function getCompletedVersions(): array
    {
        $results = $this->wpdb->get_col(
            "SELECT version FROM {$this->tableName} ORDER BY version ASC"
        );

        return is_array($results) ? $results : [];
    }

    /**
     * Get the full migration tracking table name (including WP prefix).
     *
     * @return string
     */
    public function getTableName(): string
    {
        return $this->tableName;
    }

    /**
     * Record a successfully completed migration in the tracking table.
     *
     * This method is called only after a migration's up() succeeds.
     * The UNIQUE KEY on version provides database-level protection
     * against duplicate records.
     *
     * @param MigrationInterface $migration The completed migration.
     * @return void
     */
    private function recordMigration(MigrationInterface $migration): void
    {
        $this->wpdb->insert(
            $this->tableName,
            [
                'version'     => $migration->getVersion(),
                'description' => $migration->getDescription(),
                'executed_at' => current_time('mysql'),
            ],
            ['%s', '%s', '%s']
        );
    }
}
