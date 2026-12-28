<?php
/**
 * Quiz Attempt Repository Interface.
 *
 * @package WPAcademy\Domain\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Quiz;

interface QuizAttemptRepositoryInterface
{
    /**
     * Find a QuizAttempt by ID.
     *
     * @param int $id
     * @return QuizAttempt|null
     */
    public function findById(int $id): ?QuizAttempt;

    /**
     * Find all attempts for a specific User and Quiz.
     *
     * @param int $userId
     * @param int $quizId
     * @return QuizAttempt[]
     */
    public function findByUserAndQuiz(int $userId, int $quizId): array;

    /**
     * Count valid attempts for a specific User and Quiz.
     *
     * @param int $userId
     * @param int $quizId
     * @return int
     */
    public function countValidAttempts(int $userId, int $quizId): int;

    /**
     * Create a new QuizAttempt.
     *
     * @param QuizAttempt $attempt
     * @return int The ID of the created attempt.
     */
    public function create(QuizAttempt $attempt): int;

    /**
     * Update the submission state of an existing attempt.
     *
     * @param QuizAttempt $attempt
     * @return void
     */
    public function updateSubmissionState(QuizAttempt $attempt): void;

    /**
     * Find all attempts for a specific User.
     *
     * @param int $userId
     * @return QuizAttempt[]
     */
    public function findByUserId(int $userId): array;

    /**
     * Find all attempts with pagination.
     *
     * @param int $limit
     * @param int $offset
     * @return QuizAttempt[]
     */
    public function findAll(int $limit, int $offset): array;

    /**
     * Count all attempts.
     *
     * @return int
     */
    public function countAll(): int;
}
