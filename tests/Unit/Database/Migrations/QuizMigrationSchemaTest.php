<?php
/**
 * Quiz Schema Test.
 *
 * @package WPAcademy\Tests\Unit\Database\Migrations
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Database\Migrations;

use PHPUnit\Framework\TestCase;
use WPAcademy\Database\Migrations\Migration_007_CreateQuestionsTable;
use WPAcademy\Database\Migrations\Migration_008_CreateQuestionOptionsTable;
use WPAcademy\Database\Migrations\Migration_009_CreateQuizAttemptsTable;
use WPAcademy\Database\Migrations\Migration_010_CreateQuizAttemptAnswersTable;

class QuizMigrationSchemaTest extends TestCase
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

    public function testQuestionsMigration()
    {
        global $capturedDbDeltaSql;
        $capturedDbDeltaSql = '';
        $this->createMockWpdb($capturedDbDeltaSql);
        
        $migration = new Migration_007_CreateQuestionsTable();
        $this->assertSame('007', $migration->getVersion());
        $migration->up();

        $sql = $capturedDbDeltaSql;
        $this->assertStringContainsString('wp_academy_questions', $sql);
        $this->assertStringContainsString('id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT', $sql);
        $this->assertStringContainsString('quiz_id BIGINT UNSIGNED NOT', $sql);
        $this->assertStringContainsString('KEY quiz_id (quiz_id)', $sql);
        $this->assertStringContainsString('question_type VARCHAR(50) NOT', $sql);
        $this->assertStringContainsString('question_text TEXT NOT', $sql);
        $this->assertStringContainsString('points INT NOT', $sql);
        $this->assertStringContainsString('sort_order INT NOT NULL DEFAULT 0', $sql);
        $this->assertStringContainsString('created_at DATETIME NOT', $sql);
        $this->assertStringNotContainsString('FOREIGN KEY', $sql);
        $this->assertStringNotContainsString('DROP', $sql);
    }

    public function testOptionsMigration()
    {
        global $capturedDbDeltaSql;
        $capturedDbDeltaSql = '';
        $this->createMockWpdb($capturedDbDeltaSql);
        
        $migration = new Migration_008_CreateQuestionOptionsTable();
        $this->assertSame('008', $migration->getVersion());
        $migration->up();

        $sql = $capturedDbDeltaSql;
        $this->assertStringContainsString('wp_academy_question_options', $sql);
        $this->assertStringContainsString('id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT', $sql);
        $this->assertStringContainsString('question_id BIGINT UNSIGNED NOT', $sql);
        $this->assertStringContainsString('KEY question_id (question_id)', $sql);
        $this->assertStringContainsString('option_text TEXT NOT', $sql);
        $this->assertStringContainsString('is_correct TINYINT NOT', $sql);
        $this->assertStringContainsString('sort_order INT NOT NULL DEFAULT 0', $sql);
        $this->assertStringContainsString('created_at DATETIME NOT', $sql);
        $this->assertStringNotContainsString('FOREIGN KEY', $sql);
    }

    public function testAttemptsMigration()
    {
        global $capturedDbDeltaSql;
        $capturedDbDeltaSql = '';
        $this->createMockWpdb($capturedDbDeltaSql);
        
        $migration = new Migration_009_CreateQuizAttemptsTable();
        $this->assertSame('009', $migration->getVersion());
        $migration->up();

        $sql = $capturedDbDeltaSql;
        $this->assertStringContainsString('wp_academy_quiz_attempts', $sql);
        $this->assertStringContainsString('id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT', $sql);
        $this->assertStringContainsString('user_id BIGINT UNSIGNED NOT', $sql);
        $this->assertStringContainsString('quiz_id BIGINT UNSIGNED NOT', $sql);
        $this->assertStringContainsString('KEY user_quiz (user_id, quiz_id)', $sql);
        $this->assertStringNotContainsString('UNIQUE KEY user_quiz', $sql);
        $this->assertStringContainsString('status VARCHAR(50) NOT', $sql);
        $this->assertStringContainsString('score_percent INT', $sql);
        $this->assertStringContainsString('is_passed TINYINT', $sql);
        $this->assertStringContainsString('submitted_at DATETIME', $sql);
        $this->assertStringContainsString('created_at DATETIME NOT', $sql);
        $this->assertStringNotContainsString('FOREIGN KEY', $sql);
    }

    public function testAttemptAnswersMigration()
    {
        global $capturedDbDeltaSql;
        $capturedDbDeltaSql = '';
        $this->createMockWpdb($capturedDbDeltaSql);
        
        $migration = new Migration_010_CreateQuizAttemptAnswersTable();
        $this->assertSame('010', $migration->getVersion());
        $migration->up();

        $sql = $capturedDbDeltaSql;
        $this->assertStringContainsString('wp_academy_quiz_attempt_answers', $sql);
        $this->assertStringContainsString('id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT', $sql);
        $this->assertStringContainsString('attempt_id BIGINT UNSIGNED NOT', $sql);
        $this->assertStringContainsString('question_id BIGINT UNSIGNED NOT', $sql);
        $this->assertStringContainsString('UNIQUE KEY attempt_question (attempt_id, question_id)', $sql);
        $this->assertStringContainsString('selected_option_id BIGINT UNSIGNED', $sql);
        $this->assertStringContainsString('answer_text TEXT', $sql);
        $this->assertStringContainsString('awarded_points INT NOT', $sql);
        $this->assertStringContainsString('is_correct TINYINT NOT', $sql);
        $this->assertStringContainsString('created_at DATETIME NOT', $sql);
        $this->assertStringNotContainsString('FOREIGN KEY', $sql);
    }
}
