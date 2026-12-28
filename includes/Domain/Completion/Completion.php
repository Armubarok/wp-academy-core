<?php
/**
 * Completion Entity.
 *
 * @package WPAcademy\Domain\Completion
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Completion;

class Completion
{
    private ?int $id;
    private int $userId;
    private int $courseId;
    private \DateTimeImmutable $completedAt;
    private ?int $certificateId;
    private \DateTimeImmutable $createdAt;
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        int $userId,
        int $courseId,
        \DateTimeImmutable $completedAt,
        ?int $certificateId = null,
        ?\DateTimeImmutable $createdAt = null,
        ?\DateTimeImmutable $updatedAt = null,
        ?int $id = null
    ) {
        $this->userId = $userId;
        $this->courseId = $courseId;
        $this->completedAt = $completedAt;
        $this->certificateId = $certificateId;
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
        $this->updatedAt = $updatedAt ?? clone $this->createdAt;
        $this->id = $id;
    }

    public static function createNew(int $userId, int $courseId): self
    {
        $now = new \DateTimeImmutable();
        return new self($userId, $courseId, $now, null, $now, $now);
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

    public function getCompletedAt(): \DateTimeImmutable
    {
        return $this->completedAt;
    }

    public function getCertificateId(): ?int
    {
        return $this->certificateId;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
