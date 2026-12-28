<?php
/**
 * Certificate Migration Schema Test.
 *
 * @package WPAcademy\Tests\Unit\Database\Migrations
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Database\Migrations;

use PHPUnit\Framework\TestCase;
use WPAcademy\Database\Migrations\Migration_011_CreateCertificatesTable;

class CertificateMigrationSchemaTest extends TestCase
{
    private $wpdb;
    private $migration;

    protected function setUp(): void
    {
        $this->wpdb = $this->createMock(\wpdb::class);
        $this->wpdb->prefix = 'wp_';
        
        $this->migration = new Migration_011_CreateCertificatesTable();
    }

    public function testMigrationSchemaIsCorrect()
    {
        $this->wpdb->method('get_charset_collate')->willReturn('DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        
        $this->wpdb->method('query')->willReturnCallback(function($sql) {
            $GLOBALS['capturedDbDeltaSql'] = $sql;
            return true;
        });
        
        $GLOBALS['capturedDbDeltaSql'] = '';
        
        global $wpdb;
        $wpdb = $this->wpdb;
        
        $this->migration->up();
        $sql = $GLOBALS['capturedDbDeltaSql'];

        // 1. Correct table name using prefix
        $this->assertStringContainsString('CREATE TABLE wp_academy_certificates', $sql);
        
        // 2. Correct charset/collate
        $this->assertStringContainsString('DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci', $sql);

        // 3. Expected Columns
        $this->assertStringContainsString('id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT', $sql);
        $this->assertStringContainsString('certificate_uuid VARCHAR(36) NOT NULL', $sql);
        $this->assertStringContainsString('user_id BIGINT UNSIGNED NOT NULL', $sql);
        $this->assertStringContainsString('course_id BIGINT UNSIGNED NOT NULL', $sql);
        $this->assertStringContainsString('completion_id BIGINT UNSIGNED NOT NULL', $sql);
        $this->assertStringContainsString('score_percent INT', $sql);
        $this->assertStringContainsString('issued_at DATETIME NOT NULL', $sql);
        $this->assertStringContainsString('created_at DATETIME NOT NULL', $sql);
        $this->assertStringContainsString('updated_at DATETIME NOT NULL', $sql);

        // 4. Expected Keys
        $this->assertStringContainsString('PRIMARY KEY  (id)', $sql);

        // 5. Unique Constraints
        $this->assertStringContainsString('UNIQUE KEY certificate_uuid (certificate_uuid)', $sql);
        $this->assertStringContainsString('UNIQUE KEY completion_id (completion_id)', $sql);

        // 6. Indexes
        $this->assertStringContainsString('KEY user_course (user_id, course_id)', $sql);

        // 7. Forbidden Schema checks
        $this->assertStringNotContainsString('FOREIGN KEY', $sql);
        $this->assertStringNotContainsString('status', $sql);
        $this->assertStringNotContainsString('revoked_at', $sql);
        $this->assertStringNotContainsString('expires_at', $sql);
        $this->assertStringNotContainsString('purchase_id', $sql);
        $this->assertStringNotContainsString('entitlement_id', $sql);
        $this->assertStringNotContainsString('quiz_id', $sql);
        $this->assertStringNotContainsString('attempt_id', $sql);
        $this->assertStringNotContainsString('progress_id', $sql);
        $this->assertStringNotContainsString('student_name', $sql);
        $this->assertStringNotContainsString('course_title', $sql);

        // 8. Destructive SQL checks
        $this->assertStringNotContainsString('DROP', $sql);
        $this->assertStringNotContainsString('TRUNCATE', $sql);
        $this->assertStringNotContainsString('DELETE', $sql);
        $this->assertStringNotContainsString('UPDATE', $sql);
        $this->assertStringNotContainsString('INSERT', $sql);
    }
}
