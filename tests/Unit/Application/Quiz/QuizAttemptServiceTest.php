<?php
/**
 * Quiz Attempt Service Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Quiz;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Quiz\QuizAttemptService;
use WPAcademy\Application\Quiz\QuestionOptionService;
use WPAcademy\Application\Quiz\QuestionService;
use WPAcademy\Application\Quiz\QuizScoringService;
use WPAcademy\Domain\Quiz\QuizAttemptRepositoryInterface;
use WPAcademy\Domain\Quiz\QuizAttemptAnswerRepositoryInterface;
use WPAcademy\Application\Access\AccessManager;
use WPAcademy\Domain\Quiz\Quiz;
use WPAcademy\Domain\Quiz\QuizAttempt;
use WPAcademy\Domain\Quiz\QuizAttemptAnswer;
use WPAcademy\Domain\Quiz\Question;
use WPAcademy\Domain\Quiz\QuestionOption;


class QuizAttemptServiceTest extends TestCase
{
    private $attemptRepo;
    private $answerRepo;
    private $scoringService;
    private $accessManager;
    private $contentStructureResolver;
    private $service;

    protected function setUp(): void
    {
        $this->attemptRepo = $this->createMock(QuizAttemptRepositoryInterface::class);
        $this->answerRepo = $this->createMock(QuizAttemptAnswerRepositoryInterface::class);
        $this->scoringService = $this->createMock(QuizScoringService::class);
        $this->accessManager = $this->createMock(AccessManager::class);
        $this->contentStructureResolver = $this->createMock(\WPAcademy\Application\Content\ContentStructureResolver::class);

        $this->service = new QuizAttemptService(
            $this->attemptRepo,
            $this->answerRepo,
            $this->scoringService,
            $this->accessManager,
            $this->contentStructureResolver
        );
    }

    public function testGuestCreationRejected()
    {
        $quiz = new Quiz(1, 10, 80, 0, 0);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage("Guests cannot create quiz attempts.");

        $this->service->createAttempt(0, $quiz, 100);
    }

    public function testDeniedAccessBlocksCreation()
    {
        $quiz = new Quiz(1, 10, 80, 0, 0);
        $this->accessManager->method('canAccessCourse')->willReturn(false);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage("Access denied to the parent course.");

        $this->service->createAttempt(1, $quiz, 100);
    }

    public function testAttemptLimitEnforced()
    {
        $quiz = new Quiz(1, 10, 80, 2, 0);
        $this->accessManager->method('canAccessCourse')->willReturn(true);
        
        $this->attemptRepo->method('countValidAttempts')->willReturn(2);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage("Maximum attempt limit reached.");

        $this->service->createAttempt(1, $quiz, 100);
    }

    public function testValidAttemptCreation()
    {
        $quiz = new Quiz(1, 10, 80, 2, 0);
        $this->accessManager->method('canAccessCourse')->willReturn(true);
        
        $this->attemptRepo->method('countValidAttempts')->willReturn(1); // One previous attempt

        $this->attemptRepo->method('create')->willReturn(99);
        
        $createdAttempt = new QuizAttempt(99, 1, 1, QuizAttempt::STATUS_IN_PROGRESS, null, null, new \DateTimeImmutable(), null);
        $this->attemptRepo->method('findById')->with(99)->willReturn($createdAttempt);

        $attempt = $this->service->createAttempt(1, $quiz, 100);

        $this->assertEquals(99, $attempt->getId());
    }

    public function testOwnershipEnforcedOnSubmission()
    {
        $quiz = new Quiz(1, 10, 80, 0, 0);
        $attempt = new QuizAttempt(99, 2, 1, QuizAttempt::STATUS_IN_PROGRESS, null, null, new \DateTimeImmutable(), null);
        
        $this->attemptRepo->method('findById')->willReturn($attempt);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage("Attempt does not belong to the user.");

        // User 1 tries to submit User 2's attempt
        $this->service->submitAttempt(1, 99, $quiz);
    }

    public function testQuizOwnershipEnforcedOnSubmission()
    {
        $quiz = new Quiz(2, 10, 80, 0, 0); // Requesting quiz 2
        $attempt = new QuizAttempt(99, 1, 1, QuizAttempt::STATUS_IN_PROGRESS, null, null, new \DateTimeImmutable(), null); // Attempt is for quiz 1
        
        $this->attemptRepo->method('findById')->willReturn($attempt);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage("Attempt does not match the quiz.");

        $this->service->submitAttempt(1, 99, $quiz);
    }

    public function testAlreadySubmittedThrows()
    {
        $quiz = new Quiz(1, 10, 80, 0, 0);
        $attempt = new QuizAttempt(99, 1, 1, QuizAttempt::STATUS_SUBMITTED, 100, true, new \DateTimeImmutable(), new \DateTimeImmutable());
        
        $this->attemptRepo->method('findById')->willReturn($attempt);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage("Attempt is already submitted.");

        $this->service->submitAttempt(1, 99, $quiz);
    }

    public function testSuccessfulSubmission()
    {
        $quiz = new Quiz(1, 10, 80, 0, 0);
        $attempt = new QuizAttempt(99, 1, 1, QuizAttempt::STATUS_IN_PROGRESS, null, null, new \DateTimeImmutable(), null);
        
        $this->attemptRepo->method('findById')->willReturn($attempt);
        $this->answerRepo->method('findByAttemptId')->willReturn([]);
        
        $this->scoringService->method('calculateScore')->willReturn([
            'score_percent' => 85,
            'earned_points' => 85,
            'maximum_points' => 100
        ]);

        $this->attemptRepo->expects($this->once())->method('updateSubmissionState');

        $this->service->submitAttempt(1, 99, $quiz);
        
        $this->assertTrue($attempt->isSubmitted());
        $this->assertEquals(85, $attempt->getScorePercent());
        $this->assertTrue($attempt->isPassed());
    }

    public function testAttemptAnswersAreGradedUsingServerSideQuestionOptions()
    {
        $quiz = new Quiz(1, 10, 80, 0, 0);
        $attempt = new QuizAttempt(99, 1, 1, QuizAttempt::STATUS_IN_PROGRESS, null, null, new \DateTimeImmutable(), null);
        $this->attemptRepo->method('findById')->with(99)->willReturn($attempt);

        $questionOne = new Question(101, 1, 'single_choice', 'Correct answer?', 2, 1);
        $questionTwo = new Question(102, 1, 'single_choice', 'Incorrect answer?', 3, 2);
        $questionService = $this->createMock(QuestionService::class);
        $questionService->expects($this->once())
            ->method('getQuestionsByQuiz')
            ->with(1)
            ->willReturn([$questionOne, $questionTwo]);

        $correctOption = new QuestionOption(201, 101, 'Correct', true, 1);
        $incorrectOption = new QuestionOption(202, 101, 'Incorrect', false, 2);
        $otherCorrectOption = new QuestionOption(203, 102, 'Correct', true, 1);
        $otherIncorrectOption = new QuestionOption(204, 102, 'Incorrect', false, 2);
        $questionOptionService = $this->createMock(QuestionOptionService::class);
        $questionOptionService->expects($this->once())
            ->method('getOptionsForQuestions')
            ->with([101, 102])
            ->willReturn([
                101 => [$correctOption, $incorrectOption],
                102 => [$otherCorrectOption, $otherIncorrectOption],
            ]);

        $answers = [
            new QuizAttemptAnswer(0, 99, 101, 201, null, 0, false),
            new QuizAttemptAnswer(0, 99, 102, 204, null, 999, true),
        ];
        $savedAnswers = [];
        $this->answerRepo->expects($this->exactly(2))
            ->method('save')
            ->willReturnCallback(static function (QuizAttemptAnswer $answer) use (&$savedAnswers): void {
                $savedAnswers[] = $answer;
            });

        $this->service->saveAttemptAnswers(
            1,
            99,
            $quiz,
            $answers,
            $questionService,
            $questionOptionService
        );

        $this->assertTrue($savedAnswers[0]->isCorrect());
        $this->assertSame(2, $savedAnswers[0]->getAwardedPoints());
        $this->assertFalse($savedAnswers[1]->isCorrect());
        $this->assertSame(0, $savedAnswers[1]->getAwardedPoints());
    }
}
