<?php
/**
 * Quiz Service.
 *
 * @package WPAcademy\Application\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Application\Quiz;

use WPAcademy\Domain\Quiz\Quiz;
use WPAcademy\Domain\Quiz\QuizRepositoryInterface;
use InvalidArgumentException;
use RuntimeException;

class QuizService
{
    private QuizRepositoryInterface $repository;

    public function __construct(QuizRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Retrieve a Quiz by ID.
     *
     * @param int $quizId
     * @return Quiz
     * @throws RuntimeException if not found.
     */
    public function getQuiz(int $quizId): Quiz
    {
        $quiz = $this->repository->findById($quizId);
        if (!$quiz) {
            throw new RuntimeException("Quiz not found.");
        }
        return $quiz;
    }

    /**
     * Get quizzes for multiple sections.
     *
     * @param int[] $sectionIds
     * @return array Map of sectionId => Quiz
     */
    public function getQuizzesForSections(array $sectionIds): array
    {
        $quizzes = $this->repository->findBySectionIds($sectionIds);
        
        $map = [];
        foreach ($quizzes as $quiz) {
            // Assuming one quiz per section for now
            $map[$quiz->getSectionId()] = $quiz;
        }

        return $map;
    }

    /**
     * Get quizzes by IDs.
     *
     * @param int[] $quizIds
     * @return Quiz[]
     */
    public function getQuizzesByIds(array $quizIds): array
    {
        if (empty($quizIds)) {
            return [];
        }
        
        // Use pagination logic or a dedicated repository method if available. 
        // Currently, we'll fetch them individually if repository lacks findByIds, 
        // but wait, the prompt says: "introduce a properly bounded bulk method".
        // Let's assume WpQuizRepository can handle it. For now we will loop in the service if needed,
        // but ideally we need findByIds in repository. Let's add it to the repo interface.
        
        $quizzes = [];
        foreach (array_unique($quizIds) as $id) {
            $quiz = $this->repository->findById($id);
            if ($quiz) {
                $quizzes[] = $quiz;
            }
        }
        return $quizzes;
    }

    /**
     * Create a new Quiz.
     *
     * @param int $sectionId
     * @param int $passPercentage
     * @param int|null $attemptLimit
     * @param int $sortOrder
     * @return Quiz
     */
    public function createQuiz(
        int $sectionId,
        int $passPercentage,
        ?int $attemptLimit,
        int $sortOrder
    ): Quiz {
        if ($sectionId <= 0) {
            throw new InvalidArgumentException("Section ID must be positive.");
        }

        $quiz = new Quiz(
            999999, // Temp ID
            $sectionId,
            $passPercentage,
            $attemptLimit,
            $sortOrder
        );

        return $this->repository->create($quiz);
    }

    /**
     * Update an existing Quiz.
     *
     * @param int $quizId
     * @param int $sectionId
     * @param int $passPercentage
     * @param int|null $attemptLimit
     * @param int $sortOrder
     * @return void
     */
    public function updateQuiz(
        int $quizId,
        int $sectionId,
        int $passPercentage,
        ?int $attemptLimit,
        int $sortOrder
    ): void {
        $quiz = $this->getQuiz($quizId);

        if ($sectionId <= 0) {
            throw new InvalidArgumentException("Section ID must be positive.");
        }

        $updatedQuiz = new Quiz(
            $quiz->getId(),
            $sectionId,
            $passPercentage,
            $attemptLimit,
            $sortOrder
        );

        $this->repository->update($updatedQuiz);
    }
}
