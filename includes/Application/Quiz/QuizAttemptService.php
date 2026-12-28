<?php
/**
 * Quiz Attempt Service.
 *
 * @package WPAcademy\Application\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Application\Quiz;

use WPAcademy\Domain\Quiz\QuizAttempt;
use WPAcademy\Domain\Quiz\QuizAttemptRepositoryInterface;
use WPAcademy\Domain\Quiz\QuizAttemptAnswerRepositoryInterface;
use WPAcademy\Domain\Quiz\Quiz;
use WPAcademy\Domain\Quiz\QuizAttemptAnswer;
use WPAcademy\Application\Access\AccessManager;

class QuizAttemptService
{
    private QuizAttemptRepositoryInterface $attemptRepository;
    private QuizAttemptAnswerRepositoryInterface $answerRepository;
    private QuizScoringService $scoringService;
    private AccessManager $accessManager;
    private \WPAcademy\Application\Content\ContentStructureResolver $contentStructureResolver;

    public function __construct(
        QuizAttemptRepositoryInterface $attemptRepository,
        QuizAttemptAnswerRepositoryInterface $answerRepository,
        QuizScoringService $scoringService,
        AccessManager $accessManager,
        \WPAcademy\Application\Content\ContentStructureResolver $contentStructureResolver
    ) {
        $this->attemptRepository = $attemptRepository;
        $this->answerRepository = $answerRepository;
        $this->scoringService = $scoringService;
        $this->accessManager = $accessManager;
        $this->contentStructureResolver = $contentStructureResolver;
    }

    /**
     * Create an attempt.
     *
     * @param int $userId
     * @param Quiz $quiz
     * @return QuizAttempt
     * @throws \DomainException If user is guest, denied access, or limit reached.
     */
    public function createAttempt(int $userId, Quiz $quiz): QuizAttempt
    {
        if ($userId <= 0) {
            throw new \DomainException("Guests cannot create quiz attempts.");
        }

        $canonicalCourseId = $this->contentStructureResolver->resolveCourseForSection($quiz->getSectionId());

        $canAccess = $this->accessManager->canAccessCourse($userId, $canonicalCourseId);
        if (!$canAccess) {
            throw new \DomainException("Access denied to the parent course.");
        }

        $limit = $quiz->getAttemptLimit();
        if ($limit !== null) {
            $count = $this->attemptRepository->countValidAttempts($userId, $quiz->getId());
            if ($count >= $limit) {
                throw new \DomainException("Maximum attempt limit reached.");
            }
        }

        $attempt = new QuizAttempt(
            0,
            $userId,
            $quiz->getId(),
            QuizAttempt::STATUS_IN_PROGRESS,
            null,
            null,
            new \DateTimeImmutable(),
            null
        );

        $id = $this->attemptRepository->create($attempt);
        
        return $this->attemptRepository->findById($id);
    }

    /**
     * Submit an attempt.
     *
     * @param int $userId
     * @param int $attemptId
     * @param Quiz $quiz
     * @return void
     * @throws \DomainException If attempt is not found, not owned by user, or already submitted.
     */
    public function submitAttempt(int $userId, int $attemptId, Quiz $quiz): void
    {
        $attempt = $this->attemptRepository->findById($attemptId);
        if (!$attempt) {
            throw new \DomainException("Attempt not found.");
        }

        if ($attempt->getUserId() !== $userId) {
            throw new \DomainException("Attempt does not belong to the user.");
        }

        if ($attempt->getQuizId() !== $quiz->getId()) {
            throw new \DomainException("Attempt does not match the quiz.");
        }

        if ($attempt->isSubmitted()) {
            throw new \DomainException("Attempt is already submitted.");
        }

        $answers = $this->answerRepository->findByAttemptId($attemptId);
        $scoreResult = $this->scoringService->calculateScore($quiz->getId(), $answers);
        
        $scorePercent = $scoreResult['score_percent'];
        $isPassed = $scorePercent >= $quiz->getPassPercentage();

        $attempt->submit($scorePercent, $isPassed, new \DateTimeImmutable());
        $this->attemptRepository->updateSubmissionState($attempt);
    }

    /**
     * Save answers for an attempt before submission.
     *
     * @param int $userId
     * @param int $attemptId
     * @param Quiz $quiz
     * @param \WPAcademy\Domain\Quiz\QuizAttemptAnswer[] $answers
     * @param QuestionService $questionService
     * @param QuestionOptionService $questionOptionService
     * @return void
     * @throws \DomainException If attempt is not found, not owned by user, or already submitted, or structure invalid.
     */
    public function saveAttemptAnswers(
        int $userId, 
        int $attemptId, 
        Quiz $quiz, 
        array $answers, 
        QuestionService $questionService,
        QuestionOptionService $questionOptionService
    ): void {
        $attempt = $this->attemptRepository->findById($attemptId);
        if (!$attempt) {
            throw new \DomainException("Attempt not found.");
        }

        if ($attempt->getUserId() !== $userId) {
            throw new \DomainException("Attempt does not belong to the user.");
        }

        if ($attempt->getQuizId() !== $quiz->getId()) {
            throw new \DomainException("Attempt does not match the provided quiz.");
        }

        if ($attempt->isSubmitted()) {
            throw new \DomainException("Attempt is already submitted. Cannot update answers.");
        }

        // Bulk load all questions for the quiz
        $questions = $questionService->getQuestionsByQuiz($quiz->getId());
        $validQuestionIds = [];
        $questionsById = [];
        foreach ($questions as $q) {
            $validQuestionIds[] = $q->getId();
            $questionsById[$q->getId()] = $q;
        }

        // Bulk load all options for those questions
        $optionsMap = $questionOptionService->getOptionsForQuestions($validQuestionIds);

        // Validation Loop
        foreach ($answers as $answer) {
            if ($answer->getAttemptId() !== $attemptId) {
                throw new \DomainException("Answer does not belong to the given attempt.");
            }

            $qId = $answer->getQuestionId();
            if (!in_array($qId, $validQuestionIds, true)) {
                throw new \DomainException("Structural violation: Question ID {$qId} does not belong to the Quiz.");
            }

            $optId = $answer->getSelectedOptionId();
            if ($optId !== null) {
                $qOpts = isset($optionsMap[$qId]) ? $optionsMap[$qId] : [];
                $validOpt = false;
                foreach ($qOpts as $o) {
                    if ($o->getId() === $optId) {
                        $validOpt = true;
                        break;
                    }
                }
                if (!$validOpt) {
                    throw new \DomainException("Structural violation: Option ID {$optId} does not belong to Question ID {$qId}.");
                }
            }
        }

        // Persist answer grades derived from trusted question and option data.
        foreach ($answers as $answer) {
            $questionId = $answer->getQuestionId();
            $selectedOptionId = $answer->getSelectedOptionId();
            $isCorrect = false;
            $awardedPoints = 0;

            if ($selectedOptionId !== null) {
                foreach ($optionsMap[$questionId] ?? [] as $option) {
                    if ($option->getId() === $selectedOptionId) {
                        $isCorrect = $option->isCorrect();
                        $awardedPoints = $isCorrect ? $questionsById[$questionId]->getPoints() : 0;
                        break;
                    }
                }
            }

            $gradedAnswer = new QuizAttemptAnswer(
                $answer->getId(),
                $answer->getAttemptId(),
                $questionId,
                $selectedOptionId,
                $answer->getAnswerText(),
                $awardedPoints,
                $isCorrect
            );

            $this->answerRepository->save($gradedAnswer);
        }
    }

    /**
     * Find all quiz attempts for a user.
     *
     * @param int $userId
     * @return QuizAttempt[]
     */
    public function findByUserId(int $userId): array
    {
        return $this->attemptRepository->findByUserId($userId);
    }

    /**
     * Find all attempts with pagination.
     *
     * @param int $limit
     * @param int $offset
     * @return QuizAttempt[]
     */
    public function findAll(int $limit = 20, int $offset = 0): array
    {
        return $this->attemptRepository->findAll($limit, $offset);
    }

    /**
     * Count all attempts.
     *
     * @return int
     */
    public function countAll(): int
    {
        return $this->attemptRepository->countAll();
    }
}
