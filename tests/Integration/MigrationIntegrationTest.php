<?php
/**
 * Migration Integration Test.
 *
 * @package WPAcademy\Tests\Integration
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration;

use WP_UnitTestCase;
use WPAcademy\Core\Activator;

class MigrationIntegrationTest extends WP_UnitTestCase
{
    public function testFinalSchemaExists()
    {
        global $wpdb;
        $tables = [
            $wpdb->prefix . 'academy_sections',
            $wpdb->prefix . 'academy_purchases',
            $wpdb->prefix . 'academy_entitlements',
            $wpdb->prefix . 'academy_progress',
            $wpdb->prefix . 'academy_completions',

            $wpdb->prefix . 'academy_questions',
            $wpdb->prefix . 'academy_question_options',
            $wpdb->prefix . 'academy_quiz_attempts',
            $wpdb->prefix . 'academy_quiz_attempt_answers',
            $wpdb->prefix . 'academy_enrollments',
            $wpdb->prefix . 'academy_certificates',
            $wpdb->prefix . 'academy_certificate_templates',
            $wpdb->prefix . 'academy_migrations'
        ];

        foreach ($tables as $table) {
            $result = $wpdb->get_var("SHOW TABLES LIKE '{$table}'");
            $this->assertEquals($table, $result, "Table {$table} should exist in the database");
        }
    }

    public function testIdempotencyOfActivator()
    {
        // Activator::activate() has already run during bootstrap (setup_test_db.php).
        // Running it again should be safe and not cause duplicate columns, table errors, or crashes.
        try {
            Activator::activate();
            $this->assertTrue(true, "Activator::activate() ran successfully a second time");
        } catch (\Exception $e) {
            $this->fail("Idempotency failed: Activator::activate() threw exception on subsequent run: " . $e->getMessage());
        }
    }

    public function testCriticalColumns()
    {
        global $wpdb;
        
        // Verify a critical column from migrations
        $table = $wpdb->prefix . 'academy_certificates';
        $columns = $wpdb->get_results("DESCRIBE {$table}");
        $this->assertNotEmpty($columns);

        $columnNames = array_map(function($col) { return $col->Field; }, $columns);
        $this->assertContains('certificate_uuid', $columnNames, "Certificate table must have certificate_uuid column");
        $this->assertContains('user_id', $columnNames, "Certificate table must have user_id column");
        
        // Check unique index on certificate_uuid
        $indexes = $wpdb->get_results("SHOW INDEX FROM {$table}");
        $hasUniqueUuid = false;
        foreach ($indexes as $index) {
            if ($index->Column_name === 'certificate_uuid' && $index->Non_unique === "0") {
                $hasUniqueUuid = true;
                break;
            }
        }
        $this->assertTrue($hasUniqueUuid, "Certificate table must have a unique index on certificate_uuid");
    }
}
