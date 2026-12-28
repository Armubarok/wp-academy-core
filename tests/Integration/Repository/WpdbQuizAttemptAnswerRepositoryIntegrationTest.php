<?php
/**
 * WpdbQuizAttemptAnswerRepository Integration Test.
 *
 * @package WPAcademy\Tests\Integration\Repository
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Repository;

use WP_UnitTestCase;
use WPAcademy\Infrastructure\Quiz\WpdbQuizAttemptAnswerRepository;
use WPAcademy\Domain\Quiz\QuizAttemptAnswer;

class WpdbQuizAttemptAnswerRepositoryIntegrationTest extends WP_UnitTestCase
{
    private WpdbQuizAttemptAnswerRepository $repository;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;
        $this->repository = new WpdbQuizAttemptAnswerRepository($wpdb);
    }

    public function testCreatePersistsToDatabase()
    {
        $answer = new QuizAttemptAnswer(
            1, // Fake ID
            1, // attemptId
            2, // questionId
            3, // selectedOptionId
            null, // answerText
            10, // awardedPoints
            true // isCorrect
        );

        // This will fail because it uses wp_wp_academy_quiz_answers which doesn't exist
        $id = $this->repository->create($answer);
        
        $this->assertGreaterThan(0, $id);

        global $wpdb;
        // The table it writes to is supposed to be wp_academy_quiz_attempt_answers
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}academy_quiz_attempt_answers WHERE id = %d", $id));
        $this->assertNotNull($row);
    }
}
