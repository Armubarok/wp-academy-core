<?php
/**
 * Completion Repository Interface.
 *
 * @package WPAcademy\Domain\Completion
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Completion;

interface CompletionRepositoryInterface
{
    /**
     * Find completion by user and course.
     *
     * @param int $userId
     * @param int $courseId
     * @return Completion|null
     */
    public function findByUserAndCourse(int $userId, int $courseId): ?Completion;

    /**
     * Create completion record.
     *
     * @param Completion $completion
     * @return Completion
     */
    public function create(Completion $completion): Completion;

    /**
     * Find completion by ID.
     *
     * @param int $id
     * @return Completion|null
     */
    public function findById(int $id): ?Completion;

    /**
     * Associate a certificate with a completion.
     *
     * @param int $completionId
     * @param int $certificateId
     * @return void
     */
    public function associateCertificate(int $completionId, int $certificateId): void;

    /**
     * Find completions by user ID.
     *
     * @param int $userId
     * @return Completion[]
     */
    public function findByUserId(int $userId): array;

    /**
     * Find completions for a user by specific course IDs.
     *
     * @param int $userId
     * @param array $courseIds
     * @return Completion[]
     */
    public function findForUserAndCourses(int $userId, array $courseIds): array;

    /**
     * Find all completions with pagination.
     *
     * @param int $limit
     * @param int $offset
     * @return Completion[]
     */
    public function findAll(int $limit, int $offset): array;

    /**
     * Count all completions.
     *
     * @return int
     */
    public function countAll(): int;
}
