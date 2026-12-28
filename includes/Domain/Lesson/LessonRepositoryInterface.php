<?php
/**
 * Lesson Repository Interface.
 *
 * @package WPAcademy\Domain\Lesson
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Lesson;

interface LessonRepositoryInterface
{
    /**
     * Find a Lesson by ID.
     *
     * @param int $id
     * @return Lesson|null
     */
    public function findById(int $id): ?Lesson;

    /**
     * Find Lessons by their IDs.
     *
     * @param int[] $ids
     * @return Lesson[]
     */
    public function findByIds(array $ids): array;

    /**
     * Find all lessons for a specific course.
     *
     * @param int $courseId
     * @return Lesson[]
     */
    public function findByCourseId(int $courseId): array;

    /**
     * Create a new Lesson.
     *
     * @param Lesson $lesson
     * @return Lesson
     */
    public function create(Lesson $lesson): Lesson;

    /**
     * Update an existing Lesson.
     *
     * @param Lesson $lesson
     * @return void
     */
    public function update(Lesson $lesson): void;
}
