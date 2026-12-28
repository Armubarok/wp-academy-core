<?php
/**
 * Enrollment Entity.
 *
 * @package WPAcademy\Domain\Enrollment
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Enrollment;

use InvalidArgumentException;

class Enrollment
{
    private ?int $id;
    private int $userId;
    private int $courseId;
    private string $status;
    private \DateTimeImmutable $enrolledAt;
    private \DateTimeImmutable $createdAt;
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        int $userId,
        int $courseId,
        string $status,
        ?\DateTimeImmutable $enrolledAt = null,
        ?\DateTimeImmutable $createdAt = null,
        ?\DateTimeImmutable $updatedAt = null,
        ?int $id = null
    ) {
        if ($userId <= 0) {
            throw new InvalidArgumentException("User ID must be positive.");
        }
        if ($courseId <= 0) {
            throw new InvalidArgumentException("Course ID must be positive.");
        }

        $this->userId = $userId;
        $this->courseId = $courseId;
        $this->status = empty($status) ? 'active' : $status;
        $this->enrolledAt = $enrolledAt ?? new \DateTimeImmutable();
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
        $this->updatedAt = $updatedAt ?? clone $this->createdAt;
        $this->id = $id;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getCourseId(): int
    {
        return $this->courseId;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getEnrolledAt(): \DateTimeImmutable
    {
        return $this->enrolledAt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setStatus(string $status): void
    {
        if (empty(trim($status))) {
            throw new InvalidArgumentException("Status cannot be empty.");
        }
        $this->status = $status;
        $this->markUpdated();
    }

    private function markUpdated(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
