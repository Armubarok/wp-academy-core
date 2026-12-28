<?php
/**
 * Lesson Entity.
 *
 * @package WPAcademy\Domain\Lesson
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Lesson;

class Lesson
{
    private int $id;
    private int $courseId;
    private string $title;
    private string $content;
    private int $instructorId; // Derived/copied from parent Course for ownership integrity

    public function __construct(
        int $id,
        int $courseId,
        string $title,
        string $content,
        int $instructorId
    ) {
        if ($id <= 0) {
            throw new \InvalidArgumentException("Lesson ID must be strictly positive.");
        }
        if ($courseId <= 0) {
            throw new \InvalidArgumentException("Course ID must be strictly positive.");
        }
        if ($instructorId <= 0) {
            throw new \InvalidArgumentException("Instructor ID must be strictly positive.");
        }

        $this->id = $id;
        $this->courseId = $courseId;
        $this->title = $title;
        $this->content = $content;
        $this->instructorId = $instructorId;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getCourseId(): int
    {
        return $this->courseId;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function getInstructorId(): int
    {
        return $this->instructorId;
    }
}
