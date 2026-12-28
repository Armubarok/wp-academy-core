<?php
/**
 * Quiz Service Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Quiz;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Quiz\QuizService;
use WPAcademy\Domain\Quiz\Quiz;
use WPAcademy\Domain\Quiz\QuizRepositoryInterface;

class QuizServiceTest extends TestCase
{
    private $repositoryMock;
    private $quizService;

    protected function setUp(): void
    {
        $this->repositoryMock = $this->createMock(QuizRepositoryInterface::class);
        $this->quizService = new QuizService($this->repositoryMock);
    }

    public function testGetQuizSuccess()
    {
        $quiz = new Quiz(1, 10, 80, 3, 1);
        $this->repositoryMock->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($quiz);

        $result = $this->quizService->getQuiz(1);
        $this->assertSame($quiz, $result);
    }

    public function testGetQuizNotFoundThrowsException()
    {
        $this->repositoryMock->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn(null);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Quiz not found.");
        $this->quizService->getQuiz(1);
    }

    public function testCreateQuizSuccess()
    {
        $this->repositoryMock->expects($this->once())
            ->method('create')
            ->willReturnArgument(0);

        $result = $this->quizService->createQuiz(10, 80, 3, 1);
        
        $this->assertEquals(10, $result->getSectionId());
        $this->assertEquals(80, $result->getPassPercentage());
        $this->assertEquals(3, $result->getAttemptLimit());
        $this->assertEquals(1, $result->getSortOrder());
    }

    public function testCreateQuizInvalidSectionThrowsException()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->quizService->createQuiz(0, 80, 3, 1);
    }

    public function testUpdateQuizSuccess()
    {
        $quiz = new Quiz(1, 10, 80, 3, 1);
        
        $this->repositoryMock->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($quiz);

        $this->repositoryMock->expects($this->once())
            ->method('update')
            ->willReturnCallback(function($updatedQuiz) {
                $this->assertEquals(1, $updatedQuiz->getId());
                $this->assertEquals(90, $updatedQuiz->getPassPercentage());
            });

        $this->quizService->updateQuiz(1, 10, 90, null, 2);
    }
}
