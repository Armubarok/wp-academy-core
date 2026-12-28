<?php
/**
 * Course Entity.
 *
 * @package WPAcademy\Domain\Course
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Course;

class Course
{
    private int $id;
    private string $title;
    private string $content;
    private int $instructorId;
    private bool $certificateEnabled;

    public function __construct(
        int $id,
        string $title,
        string $content,
        int $instructorId,
        bool $certificateEnabled
    ) {
        if ($id <= 0) {
            throw new \InvalidArgumentException("Course ID must be strictly positive.");
        }
        if ($instructorId <= 0) {
            throw new \InvalidArgumentException("Instructor ID must be strictly positive.");
        }

        $this->id = $id;
        $this->title = $title;
        $this->content = $content;
        $this->instructorId = $instructorId;
        $this->certificateEnabled = $certificateEnabled;
    }

    public function getId(): int
    {
        return $this->id;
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

    public function isCertificateEnabled(): bool
    {
        return $this->certificateEnabled;
    }
}
