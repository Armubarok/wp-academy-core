<?php
/**
 * Enrollment Repository Interface.
 *
 * @package WPAcademy\Domain\Enrollment
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Enrollment;

interface EnrollmentRepositoryInterface
{
    /**
     * Find an enrollment by ID.
     *
     * @param int $id
     * @return Enrollment|null
     */
    public function findById(int $id): ?Enrollment;

    /**
     * Find enrollments by student ID.
     *
     * @param int $userId
     * @return Enrollment[]
     */
    public function findByStudentId(int $userId): array;

    /**
     * Find enrollments by course ID.
     *
     * @param int $courseId
     * @return Enrollment[]
     */
    public function findByCourseId(int $courseId): array;

    /**
     * Find enrollment by student and course.
     *
     * @param int $userId
     * @param int $courseId
     * @return Enrollment|null
     */
    public function findByStudentAndCourse(int $userId, int $courseId): ?Enrollment;

    /**
     * Create an enrollment.
     *
     * @param Enrollment $enrollment
     * @return int
     */
    public function create(Enrollment $enrollment): int;

    /**
     * Update an enrollment.
     *
     * @param Enrollment $enrollment
     * @return void
     */
    public function update(Enrollment $enrollment): void;

    /**
     * Get bulk enrollment counts for a list of users.
     *
     * @param int[] $userIds
     * @return array<int, int> Map of userId => count
     */
    public function getEnrollmentCounts(array $userIds): array;

    /**
     * Find all enrollments with pagination.
     *
     * @param int $limit
     * @param int $offset
     * @return Enrollment[]
     */
    public function findAll(int $limit, int $offset): array;

    /**
     * Count all enrollments.
     *
     * @return int
     */
    public function countAll(): int;
}
