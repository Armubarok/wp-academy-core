<?php
/**
 * Quiz Attempt Answer Repository Interface.
 *
 * @package WPAcademy\Domain\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Quiz;

interface QuizAttemptAnswerRepositoryInterface
{
    /**
     * Find all answers for a specific attempt.
     *
     * @param int $attemptId
     * @return QuizAttemptAnswer[]
     */
    public function findByAttemptId(int $attemptId): array;

    /**
     * Find an answer for a specific attempt and question.
     *
     * @param int $attemptId
     * @param int $questionId
     * @return QuizAttemptAnswer|null
     */
    public function findByAttemptAndQuestion(int $attemptId, int $questionId): ?QuizAttemptAnswer;

    /**
     * Create an attempt answer.
     *
     * @param QuizAttemptAnswer $answer
     * @return int The ID of the created answer.
     */
    public function create(QuizAttemptAnswer $answer): int;

    /**
     * Update an attempt answer if the attempt is mutable.
     *
     * @param QuizAttemptAnswer $answer
     * @return void
     */
    public function update(QuizAttemptAnswer $answer): void;

    /**
     * Persist an attempt answer (create or update based on ID).
     *
     * @param QuizAttemptAnswer $answer
     * @return void
     */
    public function save(QuizAttemptAnswer $answer): void;

    /**
     * Check if any answers exist for a specific question.
     *
     * @param int $questionId
     * @return bool
     */
    public function existsForQuestion(int $questionId): bool;
}
