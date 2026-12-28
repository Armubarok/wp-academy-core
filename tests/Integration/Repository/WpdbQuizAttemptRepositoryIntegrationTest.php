<?php
/**
 * WpdbQuizAttemptRepository Integration Test.
 *
 * @package WPAcademy\Tests\Integration\Repository
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Repository;

use WP_UnitTestCase;
use WPAcademy\Infrastructure\Quiz\WpdbQuizAttemptRepository;
use WPAcademy\Domain\Quiz\QuizAttempt;

class WpdbQuizAttemptRepositoryIntegrationTest extends WP_UnitTestCase
{
    private WpdbQuizAttemptRepository $repository;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;
        $this->repository = new WpdbQuizAttemptRepository($wpdb);
    }

    public function testCreatePersistsToDatabase()
    {
        $attempt = new QuizAttempt(
            1, // Fake ID
            10, // User ID
            5, // Quiz ID
            QuizAttempt::STATUS_IN_PROGRESS,
            null,
            null,
            new \DateTimeImmutable(),
            null
        );

        $id = $this->repository->create($attempt);
        
        $this->assertGreaterThan(0, $id);

        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}academy_quiz_attempts WHERE id = %d", $id));
        $this->assertNotNull($row);
        $this->assertEquals(10, $row->user_id);
        $this->assertEquals(5, $row->quiz_id);
        $this->assertSame(QuizAttempt::STATUS_IN_PROGRESS, $row->status);
    }

    public function testFindByIdReturnsAttempt()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_quiz_attempts";
        
        $wpdb->insert($table, [
            'user_id' => 15,
            'quiz_id' => 20,
            'status' => QuizAttempt::STATUS_SUBMITTED,
            'score_percent' => 85,
            'is_passed' => 1,
            'started_at' => current_time('mysql'),
            'submitted_at' => current_time('mysql'),
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $attempt = $this->repository->findById($id);
        
        $this->assertNotNull($attempt);
        $this->assertSame($id, $attempt->getId());
        $this->assertSame(15, $attempt->getUserId());
        $this->assertSame(20, $attempt->getQuizId());
        $this->assertSame(QuizAttempt::STATUS_SUBMITTED, $attempt->getStatus());
        $this->assertSame(85, $attempt->getScorePercent());
        $this->assertTrue($attempt->isPassed());
    }

    public function testFindByUserAndQuizReturnsAttempts()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_quiz_attempts";
        
        $wpdb->insert($table, ['user_id' => 1, 'quiz_id' => 2, 'status' => QuizAttempt::STATUS_IN_PROGRESS, 'started_at' => current_time('mysql'), 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $id1 = $wpdb->insert_id;
        
        $wpdb->insert($table, ['user_id' => 1, 'quiz_id' => 2, 'status' => QuizAttempt::STATUS_SUBMITTED, 'started_at' => current_time('mysql'), 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $id2 = $wpdb->insert_id;
        
        $wpdb->insert($table, ['user_id' => 1, 'quiz_id' => 3, 'status' => QuizAttempt::STATUS_IN_PROGRESS, 'started_at' => current_time('mysql'), 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        
        $attempts = $this->repository->findByUserAndQuiz(1, 2);
        
        $this->assertCount(2, $attempts);
        $ids = array_map(fn($a) => $a->getId(), $attempts);
        $this->assertContains($id1, $ids);
        $this->assertContains($id2, $ids);
    }

    public function testCountValidAttemptsReturnsCount()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_quiz_attempts";
        
        $wpdb->insert($table, ['user_id' => 5, 'quiz_id' => 10, 'status' => QuizAttempt::STATUS_SUBMITTED, 'started_at' => current_time('mysql'), 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $wpdb->insert($table, ['user_id' => 5, 'quiz_id' => 10, 'status' => QuizAttempt::STATUS_SUBMITTED, 'started_at' => current_time('mysql'), 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $wpdb->insert($table, ['user_id' => 5, 'quiz_id' => 10, 'status' => QuizAttempt::STATUS_IN_PROGRESS, 'started_at' => current_time('mysql'), 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        
        $count = $this->repository->countValidAttempts(5, 10);
        
        $this->assertEquals(3, $count);
    }

    public function testUpdateSubmissionStateModifiesDatabase()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_quiz_attempts";
        
        $wpdb->insert($table, [
            'user_id' => 1,
            'quiz_id' => 1,
            'status' => QuizAttempt::STATUS_IN_PROGRESS,
            'started_at' => current_time('mysql'),
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $attempt = new QuizAttempt(
            $id,
            1,
            1,
            QuizAttempt::STATUS_SUBMITTED,
            90,
            true,
            new \DateTimeImmutable(),
            new \DateTimeImmutable()
        );
        
        $this->repository->updateSubmissionState($attempt);
        
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
        
        $this->assertSame(QuizAttempt::STATUS_SUBMITTED, $row->status);
        $this->assertEquals(90, $row->score_percent);
        $this->assertEquals(1, $row->is_passed);
        $this->assertNotNull($row->submitted_at);
    }
}
