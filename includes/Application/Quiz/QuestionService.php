<?php
/**
 * Question Service.
 *
 * @package WPAcademy\Application\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Application\Quiz;

use WPAcademy\Domain\Quiz\Question;
use WPAcademy\Domain\Quiz\QuestionRepositoryInterface;
use WPAcademy\Domain\Quiz\QuizAttemptAnswerRepositoryInterface;
use InvalidArgumentException;
use RuntimeException;

class QuestionService
{
    private QuestionRepositoryInterface $repository;
    private ?QuizAttemptAnswerRepositoryInterface $answerRepository;

    public function __construct(
        QuestionRepositoryInterface $repository,
        ?QuizAttemptAnswerRepositoryInterface $answerRepository = null
    ) {
        $this->repository = $repository;
        $this->answerRepository = $answerRepository;
    }

    /**
     * Retrieve a Question by ID.
     *
     * @param int $questionId
     * @return Question
     * @throws RuntimeException if not found.
     */
    public function getQuestion(int $questionId): Question
    {
        $question = $this->repository->findById($questionId);
        if (!$question) {
            throw new RuntimeException("Question not found.");
        }
        return $question;
    }

    /**
     * Retrieve all Questions belonging to a Quiz.
     *
     * @param int $quizId
     * @return Question[]
     */
    public function getQuestionsByQuiz(int $quizId): array
    {
        if ($quizId <= 0) {
            return [];
        }
        return $this->repository->findByQuizId($quizId);
    }

    /**
     * Create a new Question.
     *
     * @param int $quizId
     * @param string $questionType
     * @param string $questionText
     * @param int $points
     * @param int $sortOrder
     * @return Question
     */
    public function createQuestion(
        int $quizId,
        string $questionType,
        string $questionText,
        int $points,
        int $sortOrder
    ): Question {
        if ($quizId <= 0) {
            throw new InvalidArgumentException("Quiz ID must be positive.");
        }
        if (empty(trim($questionText))) {
            throw new InvalidArgumentException("Question text cannot be empty.");
        }

        $question = new Question(
            999999, // Temp ID
            $quizId,
            $questionType,
            $questionText,
            $points,
            $sortOrder
        );

        $id = $this->repository->create($question);
        
        return new Question(
            $id,
            $quizId,
            $questionType,
            $questionText,
            $points,
            $sortOrder
        );
    }

    /**
     * Update an existing Question.
     *
     * @param int $questionId
     * @param int $quizId
     * @param string $questionType
     * @param string $questionText
     * @param int $points
     * @param int $sortOrder
     * @return void
     */
    public function updateQuestion(
        int $questionId,
        int $quizId,
        string $questionType,
        string $questionText,
        int $points,
        int $sortOrder
    ): void {
        $question = $this->getQuestion($questionId);

        if ($quizId <= 0) {
            throw new InvalidArgumentException("Quiz ID must be positive.");
        }
        if (empty(trim($questionText))) {
            throw new InvalidArgumentException("Question text cannot be empty.");
        }

        $updatedQuestion = new Question(
            $question->getId(),
            $quizId,
            $questionType,
            $questionText,
            $points,
            $sortOrder
        );

        $this->repository->update($updatedQuestion);
    }

    /**
     * Delete an existing Question.
     *
     * @param int $questionId
     * @return void
     */
    public function deleteQuestion(int $questionId): void
    {
        $question = $this->getQuestion($questionId); // Ensure it exists
        
        if ($this->answerRepository && $this->answerRepository->existsForQuestion($question->getId())) {
            throw new RuntimeException("Cannot delete question because historical attempt data exists.");
        }

        $this->repository->delete($question->getId());
    }
}
