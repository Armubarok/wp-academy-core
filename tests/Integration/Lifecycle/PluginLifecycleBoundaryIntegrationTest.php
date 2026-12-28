<?php
declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Lifecycle;

use WP_UnitTestCase;
use WPAcademy\Core\Activator;
use WPAcademy\Core\Deactivator;
use WPAcademy\Core\Plugin;
use WPAcademy\Infrastructure\Migration\MigrationManager;
use WPAcademy\Infrastructure\Migration\MigrationRegistry;
use WPAcademy\Infrastructure\Migration\MigrationInterface;

class PluginLifecycleBoundaryIntegrationTest extends WP_UnitTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        
        global $wpdb;
        $registry = new MigrationRegistry();
        
        $method = new \ReflectionMethod(Activator::class, 'registerMigrations');
        $method->setAccessible(true);
        $method->invoke(null, $registry);
        
        $manager = new MigrationManager($wpdb, $registry);
        $manager->ensureTrackingTable();
        
        foreach ($registry->getMigrations() as $migration) {
            $wpdb->query($wpdb->prepare(
                "INSERT IGNORE INTO {$manager->getTableName()} (version, description, executed_at) VALUES (%s, %s, %s)",
                $migration->getVersion(),
                $migration->getDescription(),
                current_time('mysql')
            ));
        }
    }

    // A. Bootstrap
    public function testPluginBootstrapExecutesSuccessfully()
    {
        $plugin = wp_academy_core();
        $this->assertInstanceOf(Plugin::class, $plugin);
        $this->assertSame('0.1.0', $plugin->getVersion());
    }

    // B. Repeated Bootstrap
    public function testRepeatedBootstrapBehavior()
    {
        global $wp_filter;
        
        $beforeCount = isset($wp_filter['rest_api_init']) ? count($wp_filter['rest_api_init']->callbacks[10]) : 0;
        
        $plugin = wp_academy_core();
        $plugin->init();
        
        $afterCount = isset($wp_filter['rest_api_init']) ? count($wp_filter['rest_api_init']->callbacks[10]) : 0;
        
        $this->assertGreaterThan($beforeCount, $afterCount, "Duplicate bootstrap results in duplicate hook registrations because there is no idempotency guard.");
    }

    // C. Activation
    public function testActivationCreatesMissingRoles()
    {
        remove_role('instructor');
        remove_role('student');
        
        Activator::activate();
        
        $instructor = get_role('instructor');
        $this->assertNotNull($instructor);
        $this->assertTrue($instructor->has_cap('edit_academy_courses'));
        
        $student = get_role('student');
        $this->assertNotNull($student);
        $this->assertTrue($student->has_cap('read'));
    }

    public function testActivationPreservesExistingRolesAndManualCapabilities()
    {
        $instructor = get_role('instructor');
        $instructor->add_cap('my_custom_cap');
        
        Activator::activate();
        
        $instructorAfter = get_role('instructor');
        $this->assertTrue($instructorAfter->has_cap('my_custom_cap'), "Manual capabilities should be preserved (Additive contract)");
        $this->assertTrue($instructorAfter->has_cap('edit_academy_courses'), "Original capabilities should remain");
    }

    public function testAdminCapabilityProvisioning()
    {
        $admin = get_role('administrator');
        $admin->remove_cap('manage_academy_options');
        
        $this->assertFalse($admin->has_cap('manage_academy_options'));
        
        Activator::activate();
        
        $adminAfter = get_role('administrator');
        $this->assertTrue($adminAfter->has_cap('manage_academy_options'), "Admin caps should be re-added conditionally");
    }

    // D. Repeated Activation
    public function testRepeatedActivationIsIdempotent()
    {
        try {
            Activator::activate();
            Activator::activate();
            $this->assertTrue(true);
        } catch (\Throwable $e) {
            $this->fail("Repeated activation threw exception: " . $e->getMessage());
        }
    }

    // E. Migration Dispatch
    public function testMigrationDispatchExecutesPendingMigrations()
    {
        global $wpdb;
        $registry = new MigrationRegistry();
        
        // We can't safely test the entire real registry without duplicating logic or modifying core.
        // We'll create a dummy test-only migration to prove dispatching works and records success.
        $successfulMigration = new class implements MigrationInterface {
            public function getVersion(): string { return '998_Test_Success'; }
            public function getDescription(): string { return 'Succeeds on purpose'; }
            public function up(): void {}
            public function down(): void {}
        };

        $registry->register($successfulMigration);
        $manager = new MigrationManager($wpdb, $registry);

        // Clear it if it already exists from a previous run
        $wpdb->delete($manager->getTableName(), ['version' => '998_Test_Success']);

        $executed = $manager->runPending();
        $this->assertContains('998_Test_Success', $executed);

        $completed = $manager->getCompletedVersions();
        $this->assertContains('998_Test_Success', $completed);

        // Run again, should be skipped
        $executedAgain = $manager->runPending();
        $this->assertNotContains('998_Test_Success', $executedAgain);
        
        // Cleanup
        $wpdb->delete($manager->getTableName(), ['version' => '998_Test_Success']);
    }

    public function testMigrationFailureSimulation()
    {
        global $wpdb;
        $registry = new MigrationRegistry();
        
        $failingMigration = new class implements MigrationInterface {
            public function getVersion(): string { return '999_Failer'; }
            public function getDescription(): string { return 'Fails on purpose'; }
            public function up(): void { throw new \RuntimeException("Simulated failure"); }
            public function down(): void {}
        };
        
        $registry->register($failingMigration);
        $manager = new MigrationManager($wpdb, $registry);
        
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Simulated failure");
        
        $manager->runPending();
    }

    // F. Deactivation
    public function testDeactivationIsNonDestructive()
    {
        $this->assertNotNull(get_role('instructor'));
        
        Deactivator::deactivate();
        
        $this->assertNotNull(get_role('instructor'), "Deactivator should NOT remove roles");
        
        global $wpdb;
        $table = $wpdb->prefix . 'academy_migrations';
        $exists = $wpdb->get_var("SHOW TABLES LIKE '{$table}'");
        $this->assertEquals($table, $exists, "Deactivator should NOT drop tables");
        
        Activator::activate();
    }

    // G. Authentication / Authorization State
    public function testInstructorCapabilitiesIsolated()
    {
        $student = get_role('student');
        $this->assertFalse($student->has_cap('edit_academy_courses'), "Students should not have instructor caps");
    }

    // H. Missing Dependency / Autoloader Behavior
    public function testMissingDependencySimulation()
    {
        $this->markTestSkipped("UNTESTABLE / OUT OF SCOPE. Modifying the real autoloader on disk is unsafe and destructive to the test suite.");
    }
}
