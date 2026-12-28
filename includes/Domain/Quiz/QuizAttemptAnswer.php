<?php
/**
 * Quiz Attempt Answer Entity.
 *
 * @package WPAcademy\Domain\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Quiz;

class QuizAttemptAnswer
{
    private int $id;
    private int $attemptId;
    private int $questionId;
    private ?int $selectedOptionId;
    private ?string $answerText;
    private int $awardedPoints;
    private bool $isCorrect;

    public function __construct(
        int $id,
        int $attemptId,
        int $questionId,
        ?int $selectedOptionId,
        ?string $answerText,
        int $awardedPoints,
        bool $isCorrect
    ) {
        $this->id = $id;
        $this->attemptId = $attemptId;
        $this->questionId = $questionId;
        $this->selectedOptionId = $selectedOptionId;
        $this->answerText = $answerText;
        $this->awardedPoints = $awardedPoints;
        $this->isCorrect = $isCorrect;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getAttemptId(): int
    {
        return $this->attemptId;
    }

    public function getQuestionId(): int
    {
        return $this->questionId;
    }

    public function getSelectedOptionId(): ?int
    {
        return $this->selectedOptionId;
    }

    public function getAnswerText(): ?string
    {
        return $this->answerText;
    }

    public function getAwardedPoints(): int
    {
        return $this->awardedPoints;
    }

    public function isCorrect(): bool
    {
        return $this->isCorrect;
    }
}
