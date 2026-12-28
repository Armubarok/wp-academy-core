<?php
/**
 * Migration Registry.
 *
 * Central registry of all available migration classes.
 *
 * @package WPAcademy\Infrastructure\Migration
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Migration;

/**
 * Class MigrationRegistry
 *
 * Maintains an ordered collection of migrations.
 * Migrations are sorted by version (natural string comparison) for
 * deterministic sequential execution.
 */
class MigrationRegistry
{
    /**
     * Registered migrations indexed by version.
     *
     * @var array<string, MigrationInterface>
     */
    private array $migrations = [];

    /**
     * Register a migration.
     *
     * Each migration version must be unique. Attempting to register a
     * duplicate version throws an exception to catch developer errors early.
     *
     * @param MigrationInterface $migration The migration to register.
     * @return void
     * @throws \InvalidArgumentException If a migration with the same version is already registered.
     */
    public function register(MigrationInterface $migration): void
    {
        $version = $migration->getVersion();

        if (isset($this->migrations[$version])) {
            throw new \InvalidArgumentException(
                sprintf('Migration version "%s" is already registered.', $version)
            );
        }

        $this->migrations[$version] = $migration;
    }

    /**
     * Get all registered migrations sorted by version.
     *
     * Uses natural string comparison (strnatcmp) to sort versions,
     * ensuring "2" comes before "10" and "001" before "002".
     *
     * @return MigrationInterface[] Numerically-indexed array of migrations sorted by version.
     */
    public function getMigrations(): array
    {
        $migrations = $this->migrations;
        uksort($migrations, 'strnatcmp');

        return array_values($migrations);
    }

    /**
     * Get the number of registered migrations.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->migrations);
    }
}
