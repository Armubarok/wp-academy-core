<?php
/**
 * Wpdb Question Repository Test.
 *
 * @package WPAcademy\Tests\Unit\Infrastructure\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Infrastructure\Quiz;

use PHPUnit\Framework\TestCase;
use WPAcademy\Infrastructure\Quiz\WpdbQuestionRepository;
use WPAcademy\Domain\Quiz\Question;
use wpdb;

class WpdbQuestionRepositoryTest extends TestCase
{
    private $wpdbMock;
    private $repository;

    protected function setUp(): void
    {
        $this->wpdbMock = $this->createMock(wpdb::class);
        $this->wpdbMock->prefix = 'wp_';
        $this->repository = new WpdbQuestionRepository($this->wpdbMock);

        if (!function_exists('gmdate')) {
            eval('function gmdate($format) { return "2026-08-12 12:00:00"; }');
        }
    }

    public function testFindByIdReturnsQuestion()
    {
        $row = (object) [
            'id'            => 1,
            'quiz_id'       => 10,
            'question_type' => 'multiple_choice',
            'question_text' => 'Test Question',
            'points'        => 5,
            'sort_order'    => 1
        ];

        $this->wpdbMock->expects($this->once())
            ->method('prepare')
            ->with("SELECT * FROM wp_academy_questions WHERE id = %d", 1)
            ->willReturn("SELECT * FROM wp_academy_questions WHERE id = 1");

        $this->wpdbMock->expects($this->once())
            ->method('get_row')
            ->willReturn($row);

        $question = $this->repository->findById(1);

        $this->assertNotNull($question);
        $this->assertEquals(1, $question->getId());
        $this->assertEquals(10, $question->getQuizId());
        $this->assertEquals('multiple_choice', $question->getQuestionType());
    }

    public function testFindByQuizIdReturnsQuestions()
    {
        $row1 = (object) [
            'id'            => 1,
            'quiz_id'       => 10,
            'question_type' => 'multiple_choice',
            'question_text' => 'Test Question 1',
            'points'        => 5,
            'sort_order'    => 1
        ];

        $row2 = (object) [
            'id'            => 2,
            'quiz_id'       => 10,
            'question_type' => 'true_false',
            'question_text' => 'Test Question 2',
            'points'        => 2,
            'sort_order'    => 2
        ];

        $this->wpdbMock->expects($this->once())
            ->method('prepare')
            ->with("SELECT * FROM wp_academy_questions WHERE quiz_id = %d ORDER BY sort_order ASC", 10)
            ->willReturn("SELECT * FROM wp_academy_questions WHERE quiz_id = 10 ORDER BY sort_order ASC");

        $this->wpdbMock->expects($this->once())
            ->method('get_results')
            ->willReturn([$row1, $row2]);

        $questions = $this->repository->findByQuizId(10);

        $this->assertCount(2, $questions);
        $this->assertEquals(1, $questions[0]->getId());
        $this->assertEquals(2, $questions[1]->getId());
    }

    public function testCreateSavesQuestion()
    {
        $question = new Question(0, 10, 'essay', 'Test Text', 10, 3);

        $this->wpdbMock->expects($this->once())
            ->method('insert')
            ->with(
                'wp_academy_questions',
                $this->anything(), // Array of data
                ['%d', '%s', '%s', '%d', '%d', '%s', '%s']
            );

        $this->wpdbMock->insert_id = 5;

        $id = $this->repository->create($question);
        $this->assertEquals(5, $id);
    }

    public function testUpdateSavesQuestion()
    {
        $question = new Question(5, 10, 'essay', 'Updated Text', 15, 3);

        $this->wpdbMock->expects($this->once())
            ->method('update')
            ->with(
                'wp_academy_questions',
                $this->anything(), // Array of data
                ['id' => 5],
                ['%d', '%s', '%s', '%d', '%d', '%s'],
                ['%d']
            );

        $this->repository->update($question);
    }
}
