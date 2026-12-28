<?php
/**
 * Wpdb Question Repository.
 *
 * @package WPAcademy\Infrastructure\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Quiz;

use WPAcademy\Domain\Quiz\Question;
use WPAcademy\Domain\Quiz\QuestionRepositoryInterface;
use wpdb;

class WpdbQuestionRepository implements QuestionRepositoryInterface
{
    private wpdb $wpdb;
    private string $tableName;

    public function __construct(wpdb $wpdb)
    {
        $this->wpdb = $wpdb;
        $this->tableName = $this->wpdb->prefix . 'academy_questions';
    }

    public function findById(int $id): ?Question
    {
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} WHERE id = %d",
            $id
        );

        $row = $this->wpdb->get_row($query);
        if (!$row) {
            return null;
        }

        return $this->mapRowToEntity($row);
    }

    public function findByQuizId(int $quizId): array
    {
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} WHERE quiz_id = %d ORDER BY sort_order ASC",
            $quizId
        );

        $rows = $this->wpdb->get_results($query);
        if (!is_array($rows)) {
            return [];
        }

        $questions = [];
        foreach ($rows as $row) {
            $questions[] = $this->mapRowToEntity($row);
        }

        return $questions;
    }

    public function create(Question $question): int
    {
        $this->wpdb->insert(
            $this->tableName,
            [
                'quiz_id'       => $question->getQuizId(),
                'question_type' => $question->getQuestionType(),
                'question_text' => $question->getQuestionText(),
                'points'        => $question->getPoints(),
                'sort_order'    => $question->getSortOrder(),
                'created_at'    => gmdate('Y-m-d H:i:s'),
                'updated_at'    => gmdate('Y-m-d H:i:s'),
            ],
            ['%d', '%s', '%s', '%d', '%d', '%s', '%s']
        );

        return (int) $this->wpdb->insert_id;
    }

    public function update(Question $question): void
    {
        $this->wpdb->update(
            $this->tableName,
            [
                'quiz_id'       => $question->getQuizId(),
                'question_type' => $question->getQuestionType(),
                'question_text' => $question->getQuestionText(),
                'points'        => $question->getPoints(),
                'sort_order'    => $question->getSortOrder(),
                'updated_at'    => gmdate('Y-m-d H:i:s'),
            ],
            ['id' => $question->getId()],
            ['%d', '%s', '%s', '%d', '%d', '%s'],
            ['%d']
        );
    }

    public function delete(int $id): void
    {
        $this->wpdb->delete(
            $this->tableName,
            ['id' => $id],
            ['%d']
        );
    }

    private function mapRowToEntity(\stdClass $row): Question
    {
        return new Question(
            (int) $row->id,
            (int) $row->quiz_id,
            (string) $row->question_type,
            (string) $row->question_text,
            (int) $row->points,
            (int) $row->sort_order
        );
    }
}
