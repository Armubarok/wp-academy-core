<?php
/**
 * Lesson Service.
 *
 * @package WPAcademy\Application\Lesson
 */

declare(strict_types=1);

namespace WPAcademy\Application\Lesson;

use WPAcademy\Domain\Lesson\Lesson;
use WPAcademy\Domain\Lesson\LessonRepositoryInterface;
use WPAcademy\Application\Course\CourseService;
use InvalidArgumentException;
use RuntimeException;

class LessonService
{
    private LessonRepositoryInterface $repository;
    private CourseService $courseService;

    public function __construct(LessonRepositoryInterface $repository, CourseService $courseService)
    {
        $this->repository = $repository;
        $this->courseService = $courseService;
    }

    /**
     * Get a lesson by ID.
     *
     * @param int $lessonId
     * @return Lesson
     * @throws RuntimeException If lesson is not found.
     */
    public function getLesson(int $lessonId): Lesson
    {
        $lesson = $this->repository->findById($lessonId);
        if (!$lesson) {
            throw new RuntimeException("Lesson not found.");
        }
        return $lesson;
    }

    /**
     * Get lessons by their IDs.
     *
     * @param int[] $lessonIds
     * @return Lesson[]
     */
    public function getLessonsByIds(array $lessonIds): array
    {
        return $this->repository->findByIds($lessonIds);
    }

    /**
     * Create a new lesson associated with a course.
     *
     * @param int $courseId
     * @param string $title
     * @param string $content
     * @return Lesson
     */
    public function createLesson(
        int $courseId,
        string $title,
        string $content
    ): Lesson {
        if (empty(trim($title))) {
            throw new InvalidArgumentException("Lesson title cannot be empty.");
        }

        // Validate course exists and get its instructor for ownership inheritance
        $course = $this->courseService->getCourse($courseId);

        $lesson = new Lesson(
            999999, // Temporary ID, repository will ignore this for creation.
            $courseId,
            $title,
            $content,
            $course->getInstructorId()
        );

        return $this->repository->create($lesson);
    }

    /**
     * Update an existing lesson.
     *
     * @param int $lessonId
     * @param string $title
     * @param string $content
     * @return void
     */
    public function updateLesson(
        int $lessonId,
        string $title,
        string $content
    ): void {
        $lesson = $this->getLesson($lessonId);

        // Fetch course to ensure ownership consistency is maintained.
        $course = $this->courseService->getCourse($lesson->getCourseId());

        $updatedLesson = new Lesson(
            $lesson->getId(),
            $lesson->getCourseId(),
            empty(trim($title)) ? $lesson->getTitle() : $title,
            $content,
            $course->getInstructorId()
        );

        $this->repository->update($updatedLesson);
    }
}
