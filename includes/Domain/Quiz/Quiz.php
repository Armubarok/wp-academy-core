<?php
/**
 * Quiz Entity.
 *
 * @package WPAcademy\Domain\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Quiz;

class Quiz
{
    private int $id;
    private int $sectionId;
    private int $passPercentage;
    private ?int $attemptLimit;
    private int $sortOrder;

    public function __construct(
        int $id,
        int $sectionId,
        int $passPercentage,
        ?int $attemptLimit,
        int $sortOrder
    ) {
        $this->id = $id;
        $this->sectionId = $sectionId;
        
        if ($passPercentage < 0 || $passPercentage > 100) {
            throw new \InvalidArgumentException("Pass percentage must be between 0 and 100.");
        }
        $this->passPercentage = $passPercentage;
        
        if ($attemptLimit !== null && $attemptLimit < 0) {
            throw new \InvalidArgumentException("Attempt limit cannot be negative.");
        }
        $this->attemptLimit = $attemptLimit === 0 ? null : $attemptLimit;
        
        $this->sortOrder = $sortOrder;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getSectionId(): int
    {
        return $this->sectionId;
    }

    public function getPassPercentage(): int
    {
        return $this->passPercentage;
    }

    public function getAttemptLimit(): ?int
    {
        return $this->attemptLimit;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }
}
