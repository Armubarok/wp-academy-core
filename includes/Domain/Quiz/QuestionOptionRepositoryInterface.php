<?php
/**
 * Question Option Repository Interface.
 *
 * @package WPAcademy\Domain\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Quiz;

interface QuestionOptionRepositoryInterface
{
    /**
     * Find a QuestionOption by ID.
     *
     * @param int $id
     * @return QuestionOption|null
     */
    public function findById(int $id): ?QuestionOption;

    /**
     * Find all Options for a specific Question.
     *
     * @param int $questionId
     * @return QuestionOption[]
     */
    public function findByQuestionId(int $questionId): array;

    /**
     * Find all Options for multiple Questions.
     *
     * @param int[] $questionIds
     * @return QuestionOption[]
     */
    public function findByQuestionIds(array $questionIds): array;

    /**
     * Create a QuestionOption.
     *
     * @param QuestionOption $option
     * @return int The ID of the created Option.
     */
    public function create(QuestionOption $option): int;

    /**
     * Update a QuestionOption.
     *
     * @param QuestionOption $option
     * @return void
     */
    public function update(QuestionOption $option): void;

    /**
     * Delete a QuestionOption.
     *
     * @param int $id
     * @return void
     */
    public function delete(int $id): void;
}
