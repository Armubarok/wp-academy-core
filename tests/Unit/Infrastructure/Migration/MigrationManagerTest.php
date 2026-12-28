<?php
/**
 * Migration Manager Test.
 *
 * Unit tests for the MigrationManager class.
 *
 * @package WPAcademy\Tests\Unit\Infrastructure\Migration
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Infrastructure\Migration;

use PHPUnit\Framework\TestCase;
use WPAcademy\Infrastructure\Migration\MigrationInterface;
use WPAcademy\Infrastructure\Migration\MigrationManager;
use WPAcademy\Infrastructure\Migration\MigrationRegistry;

/**
 * Class MigrationManagerTest
 *
 * Tests:
 * 1.  Tracking table creation (ensureTrackingTable).
 * 2.  Tracking table uses CREATE TABLE IF NOT EXISTS.
 * 3.  Tracking table has UNIQUE constraint on version.
 * 4.  Table name includes WordPress prefix.
 * 5.  Pending migration detection.
 * 6.  Successful migration execution.
 * 7.  Migration recording after success.
 * 8.  Duplicate prevention (completed migrations skipped).
 * 9.  Only pending migrations are executed.
 * 10. Migrations execute sequentially in version order.
 * 11. Failed migration is not recorded.
 * 12. Failed migration stops subsequent migrations (fail-fast).
 * 13. Failed migration can be retried.
 * 14. No migrations returns empty array.
 */
class MigrationManagerTest extends TestCase
{
    // -----------------------------------------------------------------------
    // Test 1: Tracking table creation
    // -----------------------------------------------------------------------

    /**
     * Test that ensureTrackingTable() executes a CREATE TABLE query.
     */
    public function testEnsureTrackingTableCreatesTable(): void
    {
        $wpdb     = $this->createMockWpdb();
        $registry = new MigrationRegistry();

        $wpdb->expects($this->once())
            ->method('query')
            ->with($this->stringContains('CREATE TABLE IF NOT EXISTS wp_academy_migrations'));

        $manager = new MigrationManager($wpdb, $registry);
        $manager->ensureTrackingTable();
    }

    // -----------------------------------------------------------------------
    // Test 2: Tracking table has UNIQUE version constraint
    // -----------------------------------------------------------------------

    /**
     * Test that the tracking table SQL includes a UNIQUE KEY on version.
     */
    public function testTrackingTableHasUniqueVersionConstraint(): void
    {
        $wpdb     = $this->createMockWpdb();
        $registry = new MigrationRegistry();

        $wpdb->expects($this->once())
            ->method('query')
            ->with($this->logicalAnd(
                $this->stringContains('CREATE TABLE IF NOT EXISTS'),
                $this->stringContains('UNIQUE KEY version (version)')
            ));

        $manager = new MigrationManager($wpdb, $registry);
        $manager->ensureTrackingTable();
    }

    // -----------------------------------------------------------------------
    // Test 3: Table name includes WordPress prefix
    // -----------------------------------------------------------------------

    /**
     * Test that the table name correctly incorporates the WordPress prefix.
     */
    public function testTableNameIncludesPrefix(): void
    {
        $wpdb         = $this->createMockWpdb();
        $wpdb->prefix = 'custom_';
        $registry     = new MigrationRegistry();

        $manager = new MigrationManager($wpdb, $registry);

        $this->assertSame('custom_academy_migrations', $manager->getTableName());
    }

    /**
     * Test that the default prefix produces the expected table name.
     */
    public function testTableNameWithDefaultPrefix(): void
    {
        $wpdb     = $this->createMockWpdb();
        $registry = new MigrationRegistry();

        $manager = new MigrationManager($wpdb, $registry);

        $this->assertSame('wp_academy_migrations', $manager->getTableName());
    }

    // -----------------------------------------------------------------------
    // Test 4: Pending migration detection
    // -----------------------------------------------------------------------

    /**
     * Test that a registered migration with no completed versions is detected as pending.
     */
    public function testPendingMigrationIsDetected(): void
    {
        $wpdb = $this->createMockWpdb();
        $wpdb->method('query')->willReturn(true);
        $wpdb->method('get_col')->willReturn([]);
        $wpdb->method('insert')->willReturn(1);

        $migration = $this->createSuccessfulMigration('001', 'Test');

        $registry = new MigrationRegistry();
        $registry->register($migration);

        $manager  = new MigrationManager($wpdb, $registry);
        $executed = $manager->runPending();

        $this->assertSame(['001'], $executed);
    }

    // -----------------------------------------------------------------------
    // Test 5: Successful migration execution
    // -----------------------------------------------------------------------

    /**
     * Test that a migration's up() method is called during execution.
     */
    public function testMigrationUpMethodIsCalled(): void
    {
        $wpdb = $this->createMockWpdb();
        $wpdb->method('query')->willReturn(true);
        $wpdb->method('get_col')->willReturn([]);
        $wpdb->method('insert')->willReturn(1);

        $migration = $this->createMock(MigrationInterface::class);
        $migration->method('getVersion')->willReturn('001');
        $migration->method('getDescription')->willReturn('Test');
        $migration->expects($this->once())->method('up');

        $registry = new MigrationRegistry();
        $registry->register($migration);

        $manager = new MigrationManager($wpdb, $registry);
        $manager->runPending();
    }

    // -----------------------------------------------------------------------
    // Test 6: Migration recording after success
    // -----------------------------------------------------------------------

    /**
     * Test that a successful migration is recorded in the tracking table.
     */
    public function testSuccessfulMigrationIsRecorded(): void
    {
        $wpdb = $this->createMockWpdb();
        $wpdb->method('query')->willReturn(true);
        $wpdb->method('get_col')->willReturn([]);

        $wpdb->expects($this->once())
            ->method('insert')
            ->with(
                'wp_academy_migrations',
                $this->callback(function (array $data): bool {
                    return $data['version'] === '001'
                        && $data['description'] === 'Create test table'
                        && ! empty($data['executed_at']);
                }),
                ['%s', '%s', '%s']
            )
            ->willReturn(1);

        $migration = $this->createSuccessfulMigration('001', 'Create test table');

        $registry = new MigrationRegistry();
        $registry->register($migration);

        $manager = new MigrationManager($wpdb, $registry);
        $manager->runPending();
    }

    // -----------------------------------------------------------------------
    // Test 7: Duplicate prevention — already completed migrations are skipped
    // -----------------------------------------------------------------------

    /**
     * Test that an already-completed migration is not executed again.
     */
    public function testAlreadyCompletedMigrationIsSkipped(): void
    {
        $wpdb = $this->createMockWpdb();
        $wpdb->method('query')->willReturn(true);
        $wpdb->method('get_col')->willReturn(['001']);

        // insert() should never be called since migration is already completed.
        $wpdb->expects($this->never())->method('insert');

        $migration = $this->createMock(MigrationInterface::class);
        $migration->method('getVersion')->willReturn('001');
        $migration->method('getDescription')->willReturn('Test');
        // up() should never be called.
        $migration->expects($this->never())->method('up');

        $registry = new MigrationRegistry();
        $registry->register($migration);

        $manager  = new MigrationManager($wpdb, $registry);
        $executed = $manager->runPending();

        $this->assertSame([], $executed);
    }

    // -----------------------------------------------------------------------
    // Test 8: Only pending migrations are executed (mixed state)
    // -----------------------------------------------------------------------

    /**
     * Test that only pending migrations execute when some are already completed.
     */
    public function testOnlyPendingMigrationsAreExecuted(): void
    {
        $wpdb = $this->createMockWpdb();
        $wpdb->method('query')->willReturn(true);
        $wpdb->method('get_col')->willReturn(['001']); // 001 already completed.
        $wpdb->method('insert')->willReturn(1);

        $m1 = $this->createMock(MigrationInterface::class);
        $m1->method('getVersion')->willReturn('001');
        $m1->method('getDescription')->willReturn('First (completed)');
        $m1->expects($this->never())->method('up'); // Should not run.

        $m2 = $this->createMock(MigrationInterface::class);
        $m2->method('getVersion')->willReturn('002');
        $m2->method('getDescription')->willReturn('Second (pending)');
        $m2->expects($this->once())->method('up'); // Should run.

        $registry = new MigrationRegistry();
        $registry->register($m1);
        $registry->register($m2);

        $manager  = new MigrationManager($wpdb, $registry);
        $executed = $manager->runPending();

        $this->assertSame(['002'], $executed);
    }

    // -----------------------------------------------------------------------
    // Test 9: Migrations execute sequentially in version order
    // -----------------------------------------------------------------------

    /**
     * Test that migrations execute in version order regardless of registration order.
     */
    public function testMigrationsExecuteInVersionOrder(): void
    {
        $wpdb = $this->createMockWpdb();
        $wpdb->method('query')->willReturn(true);
        $wpdb->method('get_col')->willReturn([]);
        $wpdb->method('insert')->willReturn(1);

        $executionOrder = [];

        $m1 = $this->createCallbackMigration('001', 'First', function () use (&$executionOrder): void {
            $executionOrder[] = '001';
        });
        $m2 = $this->createCallbackMigration('002', 'Second', function () use (&$executionOrder): void {
            $executionOrder[] = '002';
        });
        $m3 = $this->createCallbackMigration('003', 'Third', function () use (&$executionOrder): void {
            $executionOrder[] = '003';
        });

        $registry = new MigrationRegistry();
        // Register out of version order.
        $registry->register($m3);
        $registry->register($m1);
        $registry->register($m2);

        $manager  = new MigrationManager($wpdb, $registry);
        $executed = $manager->runPending();

        $this->assertSame(['001', '002', '003'], $executionOrder);
        $this->assertSame(['001', '002', '003'], $executed);
    }

    // -----------------------------------------------------------------------
    // Test 10: Failed migration is not recorded
    // -----------------------------------------------------------------------

    /**
     * Test that a failed migration is NOT recorded in the tracking table.
     */
    public function testFailedMigrationIsNotRecorded(): void
    {
        $wpdb = $this->createMockWpdb();
        $wpdb->method('query')->willReturn(true);
        $wpdb->method('get_col')->willReturn([]);

        // insert() should never be called when migration fails.
        $wpdb->expects($this->never())->method('insert');

        $migration = $this->createFailingMigration('001', 'Failing migration');

        $registry = new MigrationRegistry();
        $registry->register($migration);

        $manager = new MigrationManager($wpdb, $registry);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Migration 001 failed');

        $manager->runPending();
    }

    // -----------------------------------------------------------------------
    // Test 11: Failed migration stops subsequent migrations (fail-fast)
    // -----------------------------------------------------------------------

    /**
     * Test that a failed migration prevents all subsequent migrations from executing.
     */
    public function testFailedMigrationStopsSubsequentMigrations(): void
    {
        $wpdb = $this->createMockWpdb();
        $wpdb->method('query')->willReturn(true);
        $wpdb->method('get_col')->willReturn([]);
        $wpdb->method('insert')->willReturn(1);

        $m2Executed = false;

        $m1 = $this->createFailingMigration('001', 'Failing');
        $m2 = $this->createCallbackMigration('002', 'Should not run', function () use (&$m2Executed): void {
            $m2Executed = true;
        });

        $registry = new MigrationRegistry();
        $registry->register($m1);
        $registry->register($m2);

        $manager = new MigrationManager($wpdb, $registry);

        try {
            $manager->runPending();
        } catch (\RuntimeException $e) {
            // Expected — fail-fast.
        }

        $this->assertFalse($m2Executed, 'Migration 002 should not have executed after 001 failed.');
    }

    // -----------------------------------------------------------------------
    // Test 12: Failed migration can be retried
    // -----------------------------------------------------------------------

    /**
     * Test that a failed migration can be retried on a subsequent runPending() call.
     */
    public function testFailedMigrationCanBeRetried(): void
    {
        $wpdb = $this->createMockWpdb();
        $wpdb->method('query')->willReturn(true);
        $wpdb->method('get_col')->willReturn([]); // No completed migrations.
        $wpdb->method('insert')->willReturn(1);

        $attempt = 0;

        $migration = $this->createCallbackMigration(
            '001',
            'Retry test',
            function () use (&$attempt): void {
                $attempt++;
                if ($attempt === 1) {
                    throw new \RuntimeException('First attempt fails');
                }
                // Second attempt succeeds.
            }
        );

        $registry = new MigrationRegistry();
        $registry->register($migration);

        $manager = new MigrationManager($wpdb, $registry);

        // First attempt should fail.
        try {
            $manager->runPending();
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (\RuntimeException $e) {
            $this->assertSame(1, $attempt);
        }

        // Second attempt should succeed because migration was not recorded.
        $executed = $manager->runPending();

        $this->assertSame(2, $attempt);
        $this->assertSame(['001'], $executed);
    }

    // -----------------------------------------------------------------------
    // Test 13: No migrations returns empty array
    // -----------------------------------------------------------------------

    /**
     * Test that runPending() with no registered migrations returns an empty array.
     */
    public function testNoMigrationsReturnsEmptyArray(): void
    {
        $wpdb = $this->createMockWpdb();
        $wpdb->method('query')->willReturn(true);
        $wpdb->method('get_col')->willReturn([]);

        $registry = new MigrationRegistry();
        $manager  = new MigrationManager($wpdb, $registry);
        $executed = $manager->runPending();

        $this->assertSame([], $executed);
    }

    // -----------------------------------------------------------------------
    // Test 14: runPending calls ensureTrackingTable
    // -----------------------------------------------------------------------

    /**
     * Test that runPending() always calls ensureTrackingTable() first.
     */
    public function testRunPendingCallsEnsureTrackingTable(): void
    {
        $wpdb = $this->createMockWpdb();

        // Verify query() is called with CREATE TABLE (from ensureTrackingTable).
        $wpdb->expects($this->once())
            ->method('query')
            ->with($this->stringContains('CREATE TABLE IF NOT EXISTS'));

        $wpdb->method('get_col')->willReturn([]);

        $registry = new MigrationRegistry();
        $manager  = new MigrationManager($wpdb, $registry);
        $manager->runPending();
    }

    // =======================================================================
    // Helper Methods
    // =======================================================================

    /**
     * Create a mock wpdb instance with default stubs.
     *
     * @return \wpdb&\PHPUnit\Framework\MockObject\MockObject
     */
    private function createMockWpdb()
    {
        $mock = $this->getMockBuilder(\wpdb::class)
            ->onlyMethods(['get_charset_collate', 'query', 'get_col', 'insert'])
            ->getMock();

        $mock->prefix = 'wp_';

        $mock->method('get_charset_collate')
            ->willReturn('DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

        return $mock;
    }

    /**
     * Create a migration mock that succeeds silently.
     *
     * @param string $version     Migration version.
     * @param string $description Migration description.
     * @return MigrationInterface&\PHPUnit\Framework\MockObject\MockObject
     */
    private function createSuccessfulMigration(string $version, string $description)
    {
        $mock = $this->createMock(MigrationInterface::class);
        $mock->method('getVersion')->willReturn($version);
        $mock->method('getDescription')->willReturn($description);
        // up() does nothing (success).

        return $mock;
    }

    /**
     * Create a migration mock that throws a RuntimeException from up().
     *
     * @param string $version     Migration version.
     * @param string $description Migration description.
     * @return MigrationInterface&\PHPUnit\Framework\MockObject\MockObject
     */
    private function createFailingMigration(string $version, string $description)
    {
        $mock = $this->createMock(MigrationInterface::class);
        $mock->method('getVersion')->willReturn($version);
        $mock->method('getDescription')->willReturn($description);
        $mock->method('up')->willThrowException(
            new \RuntimeException('Migration failed intentionally')
        );

        return $mock;
    }

    /**
     * Create a migration mock that invokes a callback from up().
     *
     * @param string   $version     Migration version.
     * @param string   $description Migration description.
     * @param callable $callback    Callback to invoke when up() is called.
     * @return MigrationInterface&\PHPUnit\Framework\MockObject\MockObject
     */
    private function createCallbackMigration(string $version, string $description, callable $callback)
    {
        $mock = $this->createMock(MigrationInterface::class);
        $mock->method('getVersion')->willReturn($version);
        $mock->method('getDescription')->willReturn($description);
        $mock->method('up')->willReturnCallback($callback);

        return $mock;
    }
}
