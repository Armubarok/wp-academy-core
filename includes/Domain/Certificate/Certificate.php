<?php
/**
 * Certificate Entity.
 *
 * @package WPAcademy\Domain\Certificate
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Certificate;

class Certificate
{
    private ?int $id;
    private string $certificateUuid;
    private int $userId;
    private int $courseId;
    private int $completionId;
    private ?int $scorePercent;
    private \DateTimeImmutable $issuedAt;
    private \DateTimeImmutable $createdAt;
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        ?int $id,
        string $certificateUuid,
        int $userId,
        int $courseId,
        int $completionId,
        ?int $scorePercent,
        \DateTimeImmutable $issuedAt,
        ?\DateTimeImmutable $createdAt = null,
        ?\DateTimeImmutable $updatedAt = null
    ) {
        $this->id = $id;

        if (empty(trim($certificateUuid))) {
            throw new \InvalidArgumentException("Certificate UUID cannot be empty.");
        }
        // Basic UUID format validation (v4 typical)
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $certificateUuid)) {
            throw new \InvalidArgumentException("Invalid Certificate UUID format.");
        }
        $this->certificateUuid = $certificateUuid;

        if ($userId <= 0) {
            throw new \InvalidArgumentException("User ID must be positive.");
        }
        $this->userId = $userId;

        if ($courseId <= 0) {
            throw new \InvalidArgumentException("Course ID must be positive.");
        }
        $this->courseId = $courseId;

        if ($completionId <= 0) {
            throw new \InvalidArgumentException("Completion ID must be positive.");
        }
        $this->completionId = $completionId;

        if ($scorePercent !== null && ($scorePercent < 0 || $scorePercent > 100)) {
            throw new \InvalidArgumentException("Score percentage must be between 0 and 100.");
        }
        $this->scorePercent = $scorePercent;

        $this->issuedAt = $issuedAt;
        $this->createdAt = $createdAt ?? clone $issuedAt;
        $this->updatedAt = $updatedAt ?? clone $this->createdAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCertificateUuid(): string
    {
        return $this->certificateUuid;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getCourseId(): int
    {
        return $this->courseId;
    }

    public function getCompletionId(): int
    {
        return $this->completionId;
    }

    public function getScorePercent(): ?int
    {
        return $this->scorePercent;
    }

    public function getIssuedAt(): \DateTimeImmutable
    {
        return $this->issuedAt;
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
