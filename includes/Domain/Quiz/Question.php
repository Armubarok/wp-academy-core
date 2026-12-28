<?php
/**
 * Question Entity.
 *
 * @package WPAcademy\Domain\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Quiz;

class Question
{
    private int $id;
    private int $quizId;
    private string $questionType;
    private string $questionText;
    private int $points;
    private int $sortOrder;

    public function __construct(
        int $id,
        int $quizId,
        string $questionType,
        string $questionText,
        int $points,
        int $sortOrder
    ) {
        $this->id = $id;
        $this->quizId = $quizId;
        $this->questionType = $questionType;
        $this->questionText = $questionText;
        
        if ($points < 0) {
            throw new \InvalidArgumentException("Question points cannot be negative.");
        }
        $this->points = $points;
        $this->sortOrder = $sortOrder;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getQuizId(): int
    {
        return $this->quizId;
    }

    public function getQuestionType(): string
    {
        return $this->questionType;
    }

    public function getQuestionText(): string
    {
        return $this->questionText;
    }

    public function getPoints(): int
    {
        return $this->points;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }
}
