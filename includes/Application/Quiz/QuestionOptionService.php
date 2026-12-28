<?php
/**
 * Question Option Service.
 *
 * @package WPAcademy\Application\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Application\Quiz;

use WPAcademy\Domain\Quiz\QuestionOption;
use WPAcademy\Domain\Quiz\QuestionOptionRepositoryInterface;
use InvalidArgumentException;
use RuntimeException;

class QuestionOptionService
{
    private QuestionOptionRepositoryInterface $repository;

    public function __construct(QuestionOptionRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function getOption(int $optionId): QuestionOption
    {
        $option = $this->repository->findById($optionId);
        if (!$option) {
            throw new RuntimeException("Question Option not found.");
        }
        return $option;
    }

    public function getOptionsByQuestion(int $questionId): array
    {
        return $this->repository->findByQuestionId($questionId);
    }

    /**
     * Get options for multiple questions.
     *
     * @param int[] $questionIds
     * @return array Map of questionId => QuestionOption[]
     */
    public function getOptionsForQuestions(array $questionIds): array
    {
        $options = $this->repository->findByQuestionIds($questionIds);
        
        $map = [];
        foreach ($questionIds as $qid) {
            $map[$qid] = [];
        }

        foreach ($options as $option) {
            if (isset($map[$option->getQuestionId()])) {
                $map[$option->getQuestionId()][] = $option;
            }
        }

        return $map;
    }

    public function createOption(
        int $questionId,
        string $optionText,
        bool $isCorrect,
        int $sortOrder
    ): QuestionOption {
        if ($questionId <= 0) {
            throw new InvalidArgumentException("Question ID must be positive.");
        }
        if (empty(trim($optionText))) {
            throw new InvalidArgumentException("Option text cannot be empty.");
        }

        $option = new QuestionOption(
            -1,
            $questionId,
            $optionText,
            $isCorrect,
            $sortOrder
        );

        $id = $this->repository->create($option);

        return new QuestionOption(
            $id,
            $questionId,
            $optionText,
            $isCorrect,
            $sortOrder
        );
    }

    public function updateOption(
        int $optionId,
        int $questionId,
        string $optionText,
        bool $isCorrect,
        int $sortOrder
    ): void {
        $option = $this->getOption($optionId);

        if ($questionId <= 0) {
            throw new InvalidArgumentException("Question ID must be positive.");
        }
        if (empty(trim($optionText))) {
            throw new InvalidArgumentException("Option text cannot be empty.");
        }

        $updatedOption = new QuestionOption(
            $option->getId(),
            $questionId,
            $optionText,
            $isCorrect,
            $sortOrder
        );

        $this->repository->update($updatedOption);
    }

    public function deleteOption(int $optionId): void
    {
        $option = $this->getOption($optionId);
        $this->repository->delete($option->getId());
    }
}
