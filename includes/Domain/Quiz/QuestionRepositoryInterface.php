<?php
/**
 * Question Repository Interface.
 *
 * @package WPAcademy\Domain\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Quiz;

interface QuestionRepositoryInterface
{
    /**
     * Find a Question by ID.
     *
     * @param int $id
     * @return Question|null
     */
    public function findById(int $id): ?Question;

    /**
     * Find all Questions for a specific Quiz.
     *
     * @param int $quizId
     * @return Question[]
     */
    public function findByQuizId(int $quizId): array;

    /**
     * Create a Question.
     *
     * @param Question $question
     * @return int The ID of the created Question.
     */
    public function create(Question $question): int;

    /**
     * Update an existing Question.
     *
     * @param Question $question
     * @return void
     */
    public function update(Question $question): void;

    /**
     * Delete a Question.
     *
     * @param int $id
     * @return void
     */
    public function delete(int $id): void;
}
