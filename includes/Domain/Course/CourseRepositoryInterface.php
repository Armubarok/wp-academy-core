<?php
/**
 * Course Repository Interface.
 *
 * @package WPAcademy\Domain\Course
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Course;

interface CourseRepositoryInterface
{
    /**
     * Find a Course by ID.
     *
     * @param int $id
     * @return Course|null
     */
    public function findById(int $id): ?Course;

    /**
     * Find Courses by their IDs.
     *
     * @param int[] $ids
     * @return Course[]
     */
    public function findByIds(array $ids): array;

    /**
     * Find published Courses with pagination.
     *
     * @param int $limit
     * @param int $offset
     * @return Course[]
     */
    public function findPublished(int $limit = 20, int $offset = 0): array;

    /**
     * Count published Courses.
     *
     * @return int
     */
    public function countPublished(): int;

    /**
     * Create a new Course.
     *
     * @param Course $course
     * @return Course
     */
    public function create(Course $course): Course;

    /**
     * Update an existing Course.
     *
     * @param Course $course
     * @return void
     */
    public function update(Course $course): void;
}
