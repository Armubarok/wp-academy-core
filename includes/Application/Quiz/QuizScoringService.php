<?php
/**
 * Quiz Scoring Service.
 *
 * @package WPAcademy\Application\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Application\Quiz;

use WPAcademy\Domain\Quiz\QuizAttemptAnswer;
use WPAcademy\Domain\Quiz\QuestionRepositoryInterface;

class QuizScoringService
{
    private QuestionRepositoryInterface $questionRepository;
    private \WPAcademy\Domain\Quiz\QuestionOptionRepositoryInterface $optionRepository;

    public function __construct(
        QuestionRepositoryInterface $questionRepository,
        \WPAcademy\Domain\Quiz\QuestionOptionRepositoryInterface $optionRepository
    ) {
        $this->questionRepository = $questionRepository;
        $this->optionRepository = $optionRepository;
    }

    /**
     * Calculate the score for an attempt based on answers.
     *
     * @param int $quizId
     * @param QuizAttemptAnswer[] $answers
     * @return array{score_percent: int, earned_points: int, maximum_points: int}
     * @throws \DomainException If cross-entity integrity is violated.
     */
    public function calculateScore(int $quizId, array $answers): array
    {
        $questions = $this->questionRepository->findByQuizId($quizId);
        
        $validQuestionIds = [];
        $maximumPoints = 0;
        foreach ($questions as $question) {
            $validQuestionIds[] = $question->getId();
            $maximumPoints += $question->getPoints();
        }

        $earnedPoints = 0;
        foreach ($answers as $answer) {
            // Verify Question belongs to this Quiz
            if (!in_array($answer->getQuestionId(), $validQuestionIds, true)) {
                throw new \DomainException("Answer references a Question not belonging to this Quiz.");
            }

            // Verify Option belongs to the Question (if option is selected)
            if ($answer->getSelectedOptionId() !== null) {
                $option = $this->optionRepository->findById($answer->getSelectedOptionId());
                if (!$option) {
                    throw new \DomainException("Answer references a non-existent Option.");
                }
                if ($option->getQuestionId() !== $answer->getQuestionId()) {
                    throw new \DomainException("Answer references an Option not belonging to the Question.");
                }
            }

            if ($answer->isCorrect()) {
                $earnedPoints += $answer->getAwardedPoints();
            }
        }

        if ($maximumPoints === 0) {
            return [
                'score_percent' => 0,
                'earned_points' => $earnedPoints,
                'maximum_points' => $maximumPoints,
            ];
        }

        $scorePercent = (int) round(($earnedPoints / $maximumPoints) * 100);

        return [
            'score_percent' => min(100, max(0, $scorePercent)),
            'earned_points' => $earnedPoints,
            'maximum_points' => $maximumPoints,
        ];
    }
}
