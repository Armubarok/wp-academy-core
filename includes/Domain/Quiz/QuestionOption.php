<?php
/**
 * Question Option Entity.
 *
 * @package WPAcademy\Domain\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Quiz;

class QuestionOption
{
    private int $id;
    private int $questionId;
    private string $optionText;
    private bool $isCorrect;
    private int $sortOrder;

    public function __construct(
        int $id,
        int $questionId,
        string $optionText,
        bool $isCorrect,
        int $sortOrder
    ) {
        $this->id = $id;
        $this->questionId = $questionId;
        $this->optionText = $optionText;
        $this->isCorrect = $isCorrect;
        $this->sortOrder = $sortOrder;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getQuestionId(): int
    {
        return $this->questionId;
    }

    public function getOptionText(): string
    {
        return $this->optionText;
    }

    public function isCorrect(): bool
    {
        return $this->isCorrect;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }
}
