<?php
/**
 * Migration Registry Test.
 *
 * Unit tests for the MigrationRegistry class.
 *
 * @package WPAcademy\Tests\Unit\Infrastructure\Migration
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Infrastructure\Migration;

use PHPUnit\Framework\TestCase;
use WPAcademy\Infrastructure\Migration\MigrationInterface;
use WPAcademy\Infrastructure\Migration\MigrationRegistry;

/**
 * Class MigrationRegistryTest
 *
 * Tests:
 * - Empty registry returns empty array.
 * - Empty registry count is zero.
 * - Migrations can be registered.
 * - Registered migrations are returned.
 * - Migrations are sorted by version.
 * - Duplicate version registration throws exception.
 */
class MigrationRegistryTest extends TestCase
{
    /**
     * Test that an empty registry returns an empty array.
     */
    public function testEmptyRegistryReturnsEmptyArray(): void
    {
        $registry = new MigrationRegistry();

        $this->assertSame([], $registry->getMigrations());
    }

    /**
     * Test that an empty registry count is zero.
     */
    public function testEmptyRegistryCountIsZero(): void
    {
        $registry = new MigrationRegistry();

        $this->assertSame(0, $registry->count());
    }

    /**
     * Test that a migration can be registered.
     */
    public function testMigrationCanBeRegistered(): void
    {
        $registry  = new MigrationRegistry();
        $migration = $this->createTestMigration('001', 'Test migration');

        $registry->register($migration);

        $this->assertSame(1, $registry->count());
    }

    /**
     * Test that registered migrations are returned via getMigrations().
     */
    public function testRegisteredMigrationsAreReturned(): void
    {
        $registry  = new MigrationRegistry();
        $migration = $this->createTestMigration('001', 'Test migration');

        $registry->register($migration);

        $migrations = $registry->getMigrations();
        $this->assertCount(1, $migrations);
        $this->assertSame($migration, $migrations[0]);
    }

    /**
     * Test that migrations are sorted by version using natural comparison.
     */
    public function testMigrationsAreSortedByVersion(): void
    {
        $registry = new MigrationRegistry();

        $m3 = $this->createTestMigration('003', 'Third');
        $m1 = $this->createTestMigration('001', 'First');
        $m2 = $this->createTestMigration('002', 'Second');

        // Register out of order.
        $registry->register($m3);
        $registry->register($m1);
        $registry->register($m2);

        $migrations = $registry->getMigrations();

        $this->assertSame('001', $migrations[0]->getVersion());
        $this->assertSame('002', $migrations[1]->getVersion());
        $this->assertSame('003', $migrations[2]->getVersion());
    }

    /**
     * Test that registering a duplicate version throws InvalidArgumentException.
     */
    public function testDuplicateVersionThrowsException(): void
    {
        $registry = new MigrationRegistry();

        $m1 = $this->createTestMigration('001', 'First');
        $m2 = $this->createTestMigration('001', 'Duplicate');

        $registry->register($m1);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('001');

        $registry->register($m2);
    }

    /**
     * Test that multiple migrations maintain correct count.
     */
    public function testCountReflectsRegisteredMigrations(): void
    {
        $registry = new MigrationRegistry();

        $registry->register($this->createTestMigration('001', 'First'));
        $registry->register($this->createTestMigration('002', 'Second'));
        $registry->register($this->createTestMigration('003', 'Third'));

        $this->assertSame(3, $registry->count());
    }

    /**
     * Create a test migration mock.
     *
     * @param string $version     Migration version.
     * @param string $description Migration description.
     * @return MigrationInterface
     */
    private function createTestMigration(string $version, string $description): MigrationInterface
    {
        $mock = $this->createMock(MigrationInterface::class);
        $mock->method('getVersion')->willReturn($version);
        $mock->method('getDescription')->willReturn($description);

        return $mock;
    }
}
