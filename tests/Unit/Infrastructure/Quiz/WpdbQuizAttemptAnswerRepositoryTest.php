<?php
/**
 * Wpdb Quiz Attempt Answer Repository Test.
 *
 * @package WPAcademy\Tests\Unit\Infrastructure\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Infrastructure\Quiz;

use PHPUnit\Framework\TestCase;
use WPAcademy\Infrastructure\Quiz\WpdbQuizAttemptAnswerRepository;
use WPAcademy\Domain\Quiz\QuizAttemptAnswer;
use wpdb;

class WpdbQuizAttemptAnswerRepositoryTest extends TestCase
{
    private $wpdbMock;
    private $repository;

    protected function setUp(): void
    {
        $this->wpdbMock = $this->createMock(wpdb::class);
        $this->wpdbMock->prefix = 'wp_';
        $this->repository = new WpdbQuizAttemptAnswerRepository($this->wpdbMock);
    }

    public function testFindByAttemptIdReturnsAnswers()
    {
        $row1 = (object) [
            'id'                 => 1,
            'attempt_id'         => 10,
            'question_id'        => 5,
            'selected_option_id' => 20,
            'answer_text'        => null,
            'awarded_points'     => 10,
            'is_correct'         => 1
        ];

        $this->wpdbMock->expects($this->once())
            ->method('prepare')
            ->with("SELECT * FROM wp_academy_quiz_attempt_answers WHERE attempt_id = %d ORDER BY id ASC", 10)
            ->willReturn("SELECT * FROM wp_academy_quiz_attempt_answers WHERE attempt_id = 10 ORDER BY id ASC");

        $this->wpdbMock->expects($this->once())
            ->method('get_results')
            ->willReturn([$row1]);

        $answers = $this->repository->findByAttemptId(10);

        $this->assertCount(1, $answers);
        $this->assertEquals(1, $answers[0]->getId());
        $this->assertEquals(20, $answers[0]->getSelectedOptionId());
        $this->assertTrue($answers[0]->isCorrect());
    }

    public function testSaveInsertsNewAnswer()
    {
        $answer = new QuizAttemptAnswer(0, 10, 5, 20, null, 10, true);

        $this->wpdbMock->expects($this->once())
            ->method('insert')
            ->with(
                'wp_academy_quiz_attempt_answers',
                $this->anything(),
                ['%d', '%d', '%d', '%s', '%d', '%d', '%s', '%s']
            );

        $this->repository->save($answer);
    }

    public function testSaveUpdatesExistingAnswer()
    {
        $answer = new QuizAttemptAnswer(1, 10, 5, 20, null, 10, true);

        $this->wpdbMock->expects($this->once())
            ->method('update')
            ->with(
                'wp_academy_quiz_attempt_answers',
                $this->anything(),
                ['id' => 1],
                ['%d', '%d', '%d', '%s', '%d', '%d', '%s'],
                ['%d']
            );

        $this->repository->save($answer);
    }
}
