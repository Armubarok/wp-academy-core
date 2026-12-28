<?php
/**
 * Progress Entity.
 *
 * @package WPAcademy\Domain\Progress
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Progress;

class Progress
{
    private ?int $id;
    private int $userId;
    private int $lessonId;
    private int $progressPercent;
    private \DateTimeImmutable $startedAt;
    private \DateTimeImmutable $lastAccessedAt;
    private ?\DateTimeImmutable $completedAt;
    private \DateTimeImmutable $createdAt;
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        int $userId,
        int $lessonId,
        int $progressPercent,
        \DateTimeImmutable $startedAt,
        \DateTimeImmutable $lastAccessedAt,
        ?\DateTimeImmutable $completedAt,
        ?\DateTimeImmutable $createdAt = null,
        ?\DateTimeImmutable $updatedAt = null,
        ?int $id = null
    ) {
        if ($progressPercent < 0 || $progressPercent > 100) {
            throw new \InvalidArgumentException("Progress percent must be between 0 and 100.");
        }

        $this->userId = $userId;
        $this->lessonId = $lessonId;
        $this->progressPercent = $progressPercent;
        $this->startedAt = $startedAt;
        $this->lastAccessedAt = $lastAccessedAt;
        
        // Canonical completion rule
        if ($this->progressPercent === 100 && $completedAt === null) {
            $completedAt = new \DateTimeImmutable();
        }
        $this->completedAt = $completedAt;
        
        $this->createdAt = $createdAt ?? clone $this->startedAt;
        $this->updatedAt = $updatedAt ?? clone $this->startedAt;
        $this->id = $id;
    }

    public static function createNew(int $userId, int $lessonId): self
    {
        $now = new \DateTimeImmutable();
        return new self($userId, $lessonId, 0, $now, $now, null, $now, $now);
    }

    public function updateProgress(int $percent): void
    {
        if ($percent < 0 || $percent > 100) {
            throw new \InvalidArgumentException("Progress percent must be between 0 and 100.");
        }

        $this->progressPercent = $percent;
        $this->lastAccessedAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();

        if ($this->progressPercent === 100 && $this->completedAt === null) {
            $this->completedAt = new \DateTimeImmutable();
        }
    }

    public function complete(): void
    {
        $this->updateProgress(100);
    }

    public function isCompleted(): bool
    {
        return $this->progressPercent === 100 && $this->completedAt !== null;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getLessonId(): int
    {
        return $this->lessonId;
    }

    public function getProgressPercent(): int
    {
        return $this->progressPercent;
    }

    public function getStartedAt(): \DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function getLastAccessedAt(): \DateTimeImmutable
    {
        return $this->lastAccessedAt;
    }

    public function getCompletedAt(): ?\DateTimeImmutable
    {
        return $this->completedAt;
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
