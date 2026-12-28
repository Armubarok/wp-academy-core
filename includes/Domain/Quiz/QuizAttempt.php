<?php
/**
 * Quiz Attempt Entity.
 *
 * @package WPAcademy\Domain\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Quiz;

class QuizAttempt
{
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_SUBMITTED = 'submitted';

    private int $id;
    private int $userId;
    private int $quizId;
    private string $status;
    private ?int $scorePercent;
    private ?bool $isPassed;
    private \DateTimeImmutable $startedAt;
    private ?\DateTimeImmutable $submittedAt;

    public function __construct(
        int $id,
        int $userId,
        int $quizId,
        string $status,
        ?int $scorePercent,
        ?bool $isPassed,
        \DateTimeImmutable $startedAt,
        ?\DateTimeImmutable $submittedAt
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->quizId = $quizId;
        
        if (!in_array($status, [self::STATUS_IN_PROGRESS, self::STATUS_SUBMITTED], true)) {
            throw new \InvalidArgumentException("Invalid attempt status.");
        }
        $this->status = $status;
        
        if ($scorePercent !== null && ($scorePercent < 0 || $scorePercent > 100)) {
            throw new \InvalidArgumentException("Score percentage must be between 0 and 100.");
        }
        $this->scorePercent = $scorePercent;
        
        $this->isPassed = $isPassed;
        $this->startedAt = $startedAt;
        $this->submittedAt = $submittedAt;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getQuizId(): int
    {
        return $this->quizId;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getScorePercent(): ?int
    {
        return $this->scorePercent;
    }

    public function isPassed(): ?bool
    {
        return $this->isPassed;
    }

    public function getStartedAt(): \DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function getSubmittedAt(): ?\DateTimeImmutable
    {
        return $this->submittedAt;
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function isSubmitted(): bool
    {
        return $this->status === self::STATUS_SUBMITTED;
    }

    /**
     * Submit the attempt.
     * 
     * Once submitted, an attempt is immutable and cannot be resubmitted.
     *
     * @param int $scorePercent
     * @param bool $isPassed
     * @param \DateTimeImmutable $submittedAt
     * @return void
     * @throws \DomainException If already submitted.
     */
    public function submit(int $scorePercent, bool $isPassed, \DateTimeImmutable $submittedAt): void
    {
        if ($this->isSubmitted()) {
            throw new \DomainException("Attempt has already been submitted and is immutable.");
        }

        if ($scorePercent < 0 || $scorePercent > 100) {
            throw new \InvalidArgumentException("Score percentage must be between 0 and 100.");
        }

        $this->status = self::STATUS_SUBMITTED;
        $this->scorePercent = $scorePercent;
        $this->isPassed = $isPassed;
        $this->submittedAt = $submittedAt;
    }
}
