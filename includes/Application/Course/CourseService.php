<?php
/**
 * Course Service.
 *
 * @package WPAcademy\Application\Course
 */

declare(strict_types=1);

namespace WPAcademy\Application\Course;

use WPAcademy\Domain\Course\Course;
use WPAcademy\Domain\Course\CourseRepositoryInterface;
use InvalidArgumentException;
use RuntimeException;

class CourseService
{
    private CourseRepositoryInterface $repository;

    public function __construct(CourseRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Get a course by ID.
     *
     * @param int $courseId
     * @return Course
     * @throws RuntimeException If course is not found.
     */
    public function getCourse(int $courseId): Course
    {
        $course = $this->repository->findById($courseId);
        if (!$course) {
            throw new RuntimeException("Course not found.");
        }
        return $course;
    }

    /**
     * Get courses by their IDs.
     *
     * @param int[] $courseIds
     * @return Course[]
     */
    public function getCoursesByIds(array $courseIds): array
    {
        return $this->repository->findByIds($courseIds);
    }

    /**
     * List published courses with bounded pagination.
     *
     * @param int $page
     * @param int $perPage
     * @return array{items: Course[], total: int, page: int, per_page: int}
     */
    public function listPublishedCourses(int $page = 1, int $perPage = 20): array
    {
        $safePage = max(1, $page);
        $safePerPage = max(1, min(100, $perPage));
        $offset = ($safePage - 1) * $safePerPage;

        return [
            'items'    => $this->repository->findPublished($safePerPage, $offset),
            'total'    => $this->repository->countPublished(),
            'page'     => $safePage,
            'per_page' => $safePerPage,
        ];
    }

    /**
     * Create a new course.
     *
     * @param string $title
     * @param string $content
     * @param int $instructorId
     * @param bool $certificateEnabled
     * @return Course
     */
    public function createCourse(
        string $title,
        string $content,
        int $instructorId,
        bool $certificateEnabled = false
    ): Course {
        if (empty(trim($title))) {
            throw new InvalidArgumentException("Course title cannot be empty.");
        }

        $course = new Course(
            999999, // Temporary ID, repository will ignore this for creation and assign the real one.
            $title,
            $content,
            $instructorId,
            $certificateEnabled
        );

        return $this->repository->create($course);
    }

    /**
     * Update an existing course.
     *
     * @param int $courseId
     * @param string $title
     * @param string $content
     * @param int $currentUserId The user requesting the update (for ownership validation if required by the app layer)
     * @param bool $certificateEnabled
     * @return void
     */
    public function updateCourse(
        int $courseId,
        string $title,
        string $content,
        int $currentUserId,
        bool $certificateEnabled
    ): void {
        $course = $this->getCourse($courseId);

        // App-level ownership check. Admin overrides are assumed to be handled by the Admin UI Controller 
        // passing the course's instructor ID as the current user, or similar. 
        // The prompt says "Instructor authorization must NOT be duplicated inside business services if an existing authorization boundary already exists."
        // We will trust the controller for ownership, but we preserve the existing instructor ID.
        
        $updatedCourse = new Course(
            $course->getId(),
            empty(trim($title)) ? $course->getTitle() : $title,
            $content,
            $course->getInstructorId(),
            $certificateEnabled
        );

        $this->repository->update($updatedCourse);
    }
}
