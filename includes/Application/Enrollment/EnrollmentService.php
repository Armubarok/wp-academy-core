<?php
/**
 * Enrollment Service.
 *
 * @package WPAcademy\Application\Enrollment
 */

declare(strict_types=1);

namespace WPAcademy\Application\Enrollment;

use WPAcademy\Domain\Enrollment\Enrollment;
use WPAcademy\Domain\Enrollment\EnrollmentRepositoryInterface;
use InvalidArgumentException;
use RuntimeException;

class EnrollmentService
{
    private EnrollmentRepositoryInterface $repository;

    public function __construct(EnrollmentRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Enroll a student in a course.
     *
     * @param int $userId
     * @param int $courseId
     * @param string $status
     * @return Enrollment
     */
    public function enroll(int $userId, int $courseId, string $status = 'active'): Enrollment
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException("User ID must be positive.");
        }
        if ($courseId <= 0) {
            throw new InvalidArgumentException("Course ID must be positive.");
        }

        // Verify WordPress user exists
        $user = get_userdata($userId);
        if (!$user) {
            throw new RuntimeException("WordPress user not found.");
        }

        // Verify Course exists
        $course = get_post($courseId);
        if (!$course || $course->post_type !== 'wp_academy_course') {
            throw new RuntimeException("Course not found.");
        }

        // Prevent duplicate enrollment
        $existing = $this->repository->findByStudentAndCourse($userId, $courseId);
        if ($existing) {
            throw new RuntimeException("Student is already enrolled in this course.");
        }

        $enrollment = new Enrollment(
            $userId,
            $courseId,
            $status,
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            null
        );

        $id = $this->repository->create($enrollment);

        return new Enrollment(
            $userId,
            $courseId,
            $status,
            $enrollment->getEnrolledAt(),
            $enrollment->getCreatedAt(),
            $enrollment->getUpdatedAt(),
            $id
        );
    }

    /**
     * Get a specific enrollment.
     *
     * @param int $id
     * @return Enrollment
     */
    public function getEnrollment(int $id): Enrollment
    {
        $enrollment = $this->repository->findById($id);
        if (!$enrollment) {
            throw new RuntimeException("Enrollment not found.");
        }
        return $enrollment;
    }

    /**
     * Get enrollments for a student.
     *
     * @param int $userId
     * @return Enrollment[]
     */
    public function getEnrollmentsForStudent(int $userId): array
    {
        return $this->repository->findByStudentId($userId);
    }

    /**
     * Get paginated enrollments.
     *
     * @param int $limit
     * @param int $offset
     * @return \WPAcademy\Domain\Enrollment\Enrollment[]
     */
    public function findAll(int $limit = 20, int $offset = 0): array
    {
        return $this->repository->findAll($limit, $offset);
    }

    /**
     * Count all enrollments.
     *
     * @return int
     */
    public function countAll(): int
    {
        return $this->repository->countAll();
    }

    /**
     * Get enrollments for a course.
     *
     * @param int $courseId
     * @return Enrollment[]
     */
    public function getEnrollmentsForCourse(int $courseId): array
    {
        return $this->repository->findByCourseId($courseId);
    }

    /**
     * Update only the enrollment status.
     *
     * @param int $id
     * @param string $status
     * @return void
     */
    public function updateStatus(int $id, string $status): void
    {
        $enrollment = $this->getEnrollment($id);
        $enrollment->setStatus($status);
        $this->repository->update($enrollment);
    }

    /**
     * Get bulk enrollment counts for a list of users.
     *
     * @param int[] $userIds
     * @return array<int, int>
     */
    public function getEnrollmentCounts(array $userIds): array
    {
        return $this->repository->getEnrollmentCounts($userIds);
    }
}
