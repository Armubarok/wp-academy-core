<?php
/**
 * Wpdb Quiz Attempt Answer Repository.
 *
 * @package WPAcademy\Infrastructure\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Quiz;

use WPAcademy\Domain\Quiz\QuizAttemptAnswer;
use WPAcademy\Domain\Quiz\QuizAttemptAnswerRepositoryInterface;
use wpdb;

class WpdbQuizAttemptAnswerRepository implements QuizAttemptAnswerRepositoryInterface
{
    private wpdb $wpdb;
    private string $tableName;

    public function __construct(wpdb $wpdb)
    {
        $this->wpdb = $wpdb;
        $this->tableName = $this->wpdb->prefix . 'academy_quiz_attempt_answers';
    }

    public function findByAttemptId(int $attemptId): array
    {
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} WHERE attempt_id = %d ORDER BY id ASC",
            $attemptId
        );

        $rows = $this->wpdb->get_results($query);
        if (!is_array($rows)) {
            return [];
        }

        $answers = [];
        foreach ($rows as $row) {
            $answers[] = $this->mapRowToEntity($row);
        }

        return $answers;
    }

    public function findByAttemptAndQuestion(int $attemptId, int $questionId): ?QuizAttemptAnswer
    {
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} WHERE attempt_id = %d AND question_id = %d LIMIT 1",
            $attemptId,
            $questionId
        );

        $row = $this->wpdb->get_row($query);
        if (!$row) {
            return null;
        }

        return $this->mapRowToEntity($row);
    }

    public function create(QuizAttemptAnswer $answer): int
    {
        $this->wpdb->insert(
            $this->tableName,
            [
                'attempt_id'         => $answer->getAttemptId(),
                'question_id'        => $answer->getQuestionId(),
                'selected_option_id' => $answer->getSelectedOptionId(),
                'answer_text'        => $answer->getAnswerText(),
                'awarded_points'     => $answer->getAwardedPoints(),
                'is_correct'         => $answer->isCorrect() ? 1 : 0,
                'created_at'         => gmdate('Y-m-d H:i:s'),
                'updated_at'         => gmdate('Y-m-d H:i:s'),
            ],
            ['%d', '%d', '%d', '%s', '%d', '%d', '%s', '%s']
        );
        return (int) $this->wpdb->insert_id;
    }

    public function update(QuizAttemptAnswer $answer): void
    {
        $this->wpdb->update(
            $this->tableName,
            [
                'attempt_id'         => $answer->getAttemptId(),
                'question_id'        => $answer->getQuestionId(),
                'selected_option_id' => $answer->getSelectedOptionId(),
                'answer_text'        => $answer->getAnswerText(),
                'awarded_points'     => $answer->getAwardedPoints(),
                'is_correct'         => $answer->isCorrect() ? 1 : 0,
                'updated_at'         => gmdate('Y-m-d H:i:s'),
            ],
            ['id' => $answer->getId()],
            ['%d', '%d', '%d', '%s', '%d', '%d', '%s'],
            ['%d']
        );
    }

    public function existsForQuestion(int $questionId): bool
    {
        $query = $this->wpdb->prepare(
            "SELECT COUNT(id) FROM {$this->tableName} WHERE question_id = %d",
            $questionId
        );
        return (int) $this->wpdb->get_var($query) > 0;
    }

    public function save(QuizAttemptAnswer $answer): void
    {
        if ($answer->getId() > 0) {
            $this->update($answer);
        } else {
            $this->create($answer);
        }
    }

    private function mapRowToEntity(\stdClass $row): QuizAttemptAnswer
    {
        return new QuizAttemptAnswer(
            (int) $row->id,
            (int) $row->attempt_id,
            (int) $row->question_id,
            $row->selected_option_id !== null ? (int) $row->selected_option_id : null,
            $row->answer_text !== null ? (string) $row->answer_text : null,
            (int) $row->awarded_points,
            (bool) $row->is_correct
        );
    }
}
