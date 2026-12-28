<?php
/**
 * Progress Repository Interface.
 *
 * @package WPAcademy\Domain\Progress
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Progress;

interface ProgressRepositoryInterface
{
    /**
     * Find progress by user and lesson.
     *
     * @param int $userId
     * @param int $lessonId
     * @return Progress|null
     */
    public function findByUserAndLesson(int $userId, int $lessonId): ?Progress;

    /**
     * Find progress by user and an array of lesson IDs.
     *
     * @param int $userId
     * @param int[] $lessonIds
     * @return Progress[]
     */
    public function findByUserAndLessons(int $userId, array $lessonIds): array;

    /**
     * Save progress snapshot (insert or update).
     *
     * @param Progress $progress
     * @return Progress
     */
    public function save(Progress $progress): Progress;

    /**
     * Find all progress records for a user.
     *
     * @param int $userId
     * @return Progress[]
     */
    public function findByUserId(int $userId): array;

    /**
     * Find all progress records with pagination.
     *
     * @param int $limit
     * @param int $offset
     * @return Progress[]
     */
    public function findAll(int $limit, int $offset): array;

    /**
     * Count all progress records.
     *
     * @return int
     */
    public function countAll(): int;
}
