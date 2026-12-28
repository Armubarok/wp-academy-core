<?php
/**
 * Schema Test.
 *
 * @package WPAcademy\Tests\Unit\Database\Migrations
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Database\Migrations;

use PHPUnit\Framework\TestCase;
use WPAcademy\Database\Migrations\Migration_002_CreateSectionsTable;
use WPAcademy\Database\Migrations\Migration_003_CreatePurchasesTable;
use WPAcademy\Database\Migrations\Migration_004_CreateEntitlementsTable;
use WPAcademy\Database\Migrations\Migration_005_CreateProgressTable;
use WPAcademy\Database\Migrations\Migration_006_CreateCompletionsTable;
use WPAcademy\Database\Migrations\Migration_014_AddSectionMediaAndMeetingFields;

class MigrationSchemaTest extends TestCase
{
    private function createMockWpdb(string &$capturedSql)
    {
        $mock = $this->getMockBuilder(\wpdb::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get_charset_collate', 'query', 'get_col', 'insert'])
            ->getMock();

        $mock->prefix = 'wp_';
        $mock->method('get_charset_collate')
            ->willReturn('DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        
        $mock->method('query')->willReturnCallback(function($sql) use (&$capturedSql) {
            $capturedSql = $sql;
            return true;
        });
        global $wpdb;
        $wpdb = $mock;
        
        return $mock;
    }

    public function testSectionsMigration()
    {
        global $capturedDbDeltaSql;
        $capturedDbDeltaSql = '';
        $this->createMockWpdb($capturedDbDeltaSql);
        
        $migration = new Migration_002_CreateSectionsTable();
        $this->assertSame('002', $migration->getVersion());
        $migration->up();

        $sql = $capturedDbDeltaSql;
        $this->assertStringContainsString('wp_academy_sections', $sql);
        $this->assertStringContainsString('id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT', $sql);
        $this->assertStringContainsString('course_id BIGINT UNSIGNED NOT NULL', $sql);
        $this->assertStringContainsString('PRIMARY KEY  (id)', $sql);
        $this->assertStringContainsString('KEY course_id (course_id)', $sql);
    }

    public function testPurchasesMigration()
    {
        global $capturedDbDeltaSql;
        $capturedDbDeltaSql = '';
        $this->createMockWpdb($capturedDbDeltaSql);
        
        $migration = new Migration_003_CreatePurchasesTable();
        $this->assertSame('003', $migration->getVersion());
        $migration->up();

        $sql = $capturedDbDeltaSql;
        $this->assertStringContainsString('wp_academy_purchases', $sql);
        $this->assertStringContainsString('amount_minor_units BIGINT UNSIGNED NOT NULL', $sql);
        $this->assertStringContainsString('currency VARCHAR(3) NOT NULL', $sql);
        $this->assertStringContainsString('provider_reference VARCHAR(255)', $sql);
        $this->assertStringContainsString('product_type', $sql);
        $this->assertStringContainsString('product_id', $sql);
    }

    public function testEntitlementsMigration()
    {
        global $capturedDbDeltaSql;
        $capturedDbDeltaSql = '';
        $this->createMockWpdb($capturedDbDeltaSql);
        
        $migration = new Migration_004_CreateEntitlementsTable();
        $this->assertSame('004', $migration->getVersion());
        $migration->up();

        $sql = $capturedDbDeltaSql;
        $this->assertStringContainsString('wp_academy_entitlements', $sql);
        $this->assertStringContainsString('purchase_id BIGINT UNSIGNED', $sql);
        $this->assertStringContainsString('UNIQUE KEY purchase_id (purchase_id)', $sql);
        $this->assertStringNotContainsString('UNIQUE KEY user_id', $sql); // ensure no global uniqueness
        $this->assertStringContainsString('expires_at', $sql);
        $this->assertStringContainsString('revoked_at', $sql);
    }

    public function testProgressMigration()
    {
        global $capturedDbDeltaSql;
        $capturedDbDeltaSql = '';
        $this->createMockWpdb($capturedDbDeltaSql);
        
        $migration = new Migration_005_CreateProgressTable();
        $this->assertSame('005', $migration->getVersion());
        $migration->up();

        $sql = $capturedDbDeltaSql;
        $this->assertStringContainsString('wp_academy_progress', $sql);
        $this->assertStringNotContainsString('course_id', $sql);
        $this->assertStringContainsString('UNIQUE KEY user_lesson (user_id, lesson_id)', $sql);
        $this->assertStringContainsString('progress_percent', $sql);
        $this->assertStringContainsString('started_at', $sql);
        $this->assertStringContainsString('last_accessed_at', $sql);
    }

    public function testCompletionsMigration()
    {
        global $capturedDbDeltaSql;
        $capturedDbDeltaSql = '';
        $this->createMockWpdb($capturedDbDeltaSql);
        
        $migration = new Migration_006_CreateCompletionsTable();
        $this->assertSame('006', $migration->getVersion());
        $migration->up();

        $sql = $capturedDbDeltaSql;
        $this->assertStringContainsString('wp_academy_completions', $sql);
        $this->assertStringContainsString('UNIQUE KEY user_course (user_id, course_id)', $sql);
        $this->assertStringContainsString('completed_at', $sql);
    }

    public function testSectionMediaAndMeetingMigrationAddsRequiredColumns()
    {
        global $capturedDbDeltaSql;
        $capturedDbDeltaSql = '';
        $this->createMockWpdb($capturedDbDeltaSql);

        $migration = new Migration_014_AddSectionMediaAndMeetingFields();
        $this->assertSame('014', $migration->getVersion());
        $migration->up();

        $this->assertStringContainsString('wp_academy_sections', $capturedDbDeltaSql);
        $this->assertStringContainsString('featured_image_id BIGINT UNSIGNED', $capturedDbDeltaSql);
        $this->assertStringContainsString('preview_video_provider VARCHAR(32)', $capturedDbDeltaSql);
        $this->assertStringContainsString('meeting_external_id VARCHAR(191)', $capturedDbDeltaSql);
        $this->assertStringContainsString('meeting_url VARCHAR(2048)', $capturedDbDeltaSql);
    }
}
