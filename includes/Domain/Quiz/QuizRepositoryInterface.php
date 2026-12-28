<?php
/**
 * Quiz Repository Interface.
 *
 * @package WPAcademy\Domain\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Quiz;

interface QuizRepositoryInterface
{
    /**
     * Find a Quiz by ID.
     *
     * @param int $id
     * @return Quiz|null
     */
    public function findById(int $id): ?Quiz;

    /**
     * Find all quizzes for a specific section.
     *
     * @param int $sectionId
     * @return Quiz[]
     */
    public function findBySectionId(int $sectionId): array;

    /**
     * Find all quizzes for multiple sections.
     *
     * @param int[] $sectionIds
     * @return Quiz[]
     */
    public function findBySectionIds(array $sectionIds): array;

    /**
     * Create a new Quiz.
     *
     * @param Quiz $quiz
     * @return Quiz
     */
    public function create(Quiz $quiz): Quiz;

    /**
     * Update an existing Quiz.
     *
     * @param Quiz $quiz
     * @return void
     */
    public function update(Quiz $quiz): void;
}
