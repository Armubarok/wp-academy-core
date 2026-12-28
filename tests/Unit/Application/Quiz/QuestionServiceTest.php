<?php
/**
 * Question Service Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Quiz;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Quiz\QuestionService;
use WPAcademy\Domain\Quiz\Question;
use WPAcademy\Domain\Quiz\QuestionRepositoryInterface;

class QuestionServiceTest extends TestCase
{
    private $repositoryMock;
    private $questionService;

    protected function setUp(): void
    {
        $this->repositoryMock = $this->createMock(QuestionRepositoryInterface::class);
        $this->questionService = new QuestionService($this->repositoryMock);
    }

    public function testGetQuestionSuccess()
    {
        $question = new Question(1, 10, 'multiple_choice', 'What is PHP?', 5, 1);
        $this->repositoryMock->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($question);

        $result = $this->questionService->getQuestion(1);
        $this->assertSame($question, $result);
    }

    public function testGetQuestionNotFoundThrowsException()
    {
        $this->repositoryMock->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn(null);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Question not found.");
        $this->questionService->getQuestion(1);
    }

    public function testCreateQuestionSuccess()
    {
        $this->repositoryMock->expects($this->once())
            ->method('create')
            ->willReturn(42);

        $result = $this->questionService->createQuestion(10, 'multiple_choice', 'What is PHP?', 5, 1);
        
        $this->assertEquals(42, $result->getId());
        $this->assertEquals(10, $result->getQuizId());
        $this->assertEquals('multiple_choice', $result->getQuestionType());
        $this->assertEquals('What is PHP?', $result->getQuestionText());
        $this->assertEquals(5, $result->getPoints());
    }

    public function testCreateQuestionInvalidQuizIdThrowsException()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->questionService->createQuestion(0, 'multiple_choice', 'What is PHP?', 5, 1);
    }

    public function testUpdateQuestionSuccess()
    {
        $question = new Question(1, 10, 'multiple_choice', 'What is PHP?', 5, 1);
        
        $this->repositoryMock->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($question);

        $this->repositoryMock->expects($this->once())
            ->method('update')
            ->willReturnCallback(function($updatedQuestion) {
                $this->assertEquals(1, $updatedQuestion->getId());
                $this->assertEquals('What is WordPress?', $updatedQuestion->getQuestionText());
            });

        $this->questionService->updateQuestion(1, 10, 'multiple_choice', 'What is WordPress?', 5, 1);
    }

    public function testDeleteQuestionSuccessWithoutHistoricalAttempts()
    {
        $answerRepoMock = $this->createMock(\WPAcademy\Domain\Quiz\QuizAttemptAnswerRepositoryInterface::class);
        $this->questionService = new QuestionService($this->repositoryMock, $answerRepoMock);

        $question = new Question(1, 10, 'multiple_choice', 'What is PHP?', 5, 1);
        
        $this->repositoryMock->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($question);

        $answerRepoMock->expects($this->once())
            ->method('existsForQuestion')
            ->with(1)
            ->willReturn(false);

        $this->repositoryMock->expects($this->once())
            ->method('delete')
            ->with(1);

        $this->questionService->deleteQuestion(1);
    }

    public function testDeleteQuestionFailsWhenHistoricalAttemptExists()
    {
        $answerRepoMock = $this->createMock(\WPAcademy\Domain\Quiz\QuizAttemptAnswerRepositoryInterface::class);
        $this->questionService = new QuestionService($this->repositoryMock, $answerRepoMock);

        $question = new Question(1, 10, 'multiple_choice', 'What is PHP?', 5, 1);
        
        $this->repositoryMock->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($question);

        $answerRepoMock->expects($this->once())
            ->method('existsForQuestion')
            ->with(1)
            ->willReturn(true);

        $this->repositoryMock->expects($this->never())
            ->method('delete');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Cannot delete question because historical attempt data exists.");
        $this->questionService->deleteQuestion(1);
    }
}
