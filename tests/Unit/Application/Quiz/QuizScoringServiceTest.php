<?php
/**
 * Quiz Scoring Service Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Quiz;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Quiz\QuizScoringService;
use WPAcademy\Domain\Quiz\Question;
use WPAcademy\Domain\Quiz\QuestionOption;
use WPAcademy\Domain\Quiz\QuizAttemptAnswer;
use WPAcademy\Domain\Quiz\QuestionRepositoryInterface;
use WPAcademy\Domain\Quiz\QuestionOptionRepositoryInterface;

class QuizScoringServiceTest extends TestCase
{
    private $questionRepo;
    private $optionRepo;
    private $service;

    protected function setUp(): void
    {
        $this->questionRepo = $this->createMock(QuestionRepositoryInterface::class);
        $this->optionRepo = $this->createMock(QuestionOptionRepositoryInterface::class);
        $this->service = new QuizScoringService($this->questionRepo, $this->optionRepo);
    }

    public function testCalculateScoreWithValidAnswers()
    {
        $quizId = 1;

        $question1 = new Question(10, $quizId, 'single_choice', 'Q1', 5, 0);
        $question2 = new Question(20, $quizId, 'single_choice', 'Q2', 5, 1);

        $this->questionRepo->method('findByQuizId')->with($quizId)->willReturn([$question1, $question2]);

        $option1 = new QuestionOption(100, 10, 'A1', true, 0);
        $option2 = new QuestionOption(200, 20, 'A2', false, 0);

        $this->optionRepo->method('findById')->willReturnMap([
            [100, $option1],
            [200, $option2],
        ]);

        $answer1 = new QuizAttemptAnswer(1, 1, 10, 100, null, 5, true); // Correct
        $answer2 = new QuizAttemptAnswer(2, 1, 20, 200, null, 0, false); // Incorrect

        $result = $this->service->calculateScore($quizId, [$answer1, $answer2]);

        $this->assertEquals(5, $result['earned_points']);
        $this->assertEquals(10, $result['maximum_points']);
        $this->assertEquals(50, $result['score_percent']);
    }

    public function testZeroMaximumPointsSafelyHandlesDivisionByZero()
    {
        $quizId = 1;
        
        $question = new Question(10, $quizId, 'text', 'Q1', 0, 0);
        $this->questionRepo->method('findByQuizId')->willReturn([$question]);

        $answer = new QuizAttemptAnswer(1, 1, 10, null, 'text', 0, true);

        $result = $this->service->calculateScore($quizId, [$answer]);

        $this->assertEquals(0, $result['maximum_points']);
        $this->assertEquals(0, $result['earned_points']);
        $this->assertEquals(0, $result['score_percent']);
    }

    public function testRejectsCrossQuizQuestionReference()
    {
        $quizId = 1;
        
        $question1 = new Question(10, $quizId, 'text', 'Q1', 5, 0);
        $this->questionRepo->method('findByQuizId')->willReturn([$question1]);

        // Answer references question 99 which does not belong to quiz 1
        $answer = new QuizAttemptAnswer(1, 1, 99, null, 'text', 5, true);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage("Answer references a Question not belonging to this Quiz.");

        $this->service->calculateScore($quizId, [$answer]);
    }

    public function testRejectsCrossQuestionOptionReference()
    {
        $quizId = 1;
        
        $question1 = new Question(10, $quizId, 'single_choice', 'Q1', 5, 0);
        $this->questionRepo->method('findByQuizId')->willReturn([$question1]);

        // Option belongs to question 99, not 10
        $option = new QuestionOption(100, 99, 'A1', true, 0);
        $this->optionRepo->method('findById')->willReturn($option);

        // Answer for question 10, but selecting option 100 (which belongs to question 99)
        $answer = new QuizAttemptAnswer(1, 1, 10, 100, null, 5, true);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage("Answer references an Option not belonging to the Question.");

        $this->service->calculateScore($quizId, [$answer]);
    }

    public function testRejectsNonExistentOptionReference()
    {
        $quizId = 1;
        
        $question1 = new Question(10, $quizId, 'single_choice', 'Q1', 5, 0);
        $this->questionRepo->method('findByQuizId')->willReturn([$question1]);

        $this->optionRepo->method('findById')->willReturn(null);

        // Answer selects option 100 which does not exist
        $answer = new QuizAttemptAnswer(1, 1, 10, 100, null, 5, true);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage("Answer references a non-existent Option.");

        $this->service->calculateScore($quizId, [$answer]);
    }
}
