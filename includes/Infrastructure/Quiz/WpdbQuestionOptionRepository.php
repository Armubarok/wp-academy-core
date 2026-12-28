<?php
/**
 * Wpdb Question Option Repository.
 *
 * @package WPAcademy\Infrastructure\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Quiz;

use WPAcademy\Domain\Quiz\QuestionOption;
use WPAcademy\Domain\Quiz\QuestionOptionRepositoryInterface;

class WpdbQuestionOptionRepository implements QuestionOptionRepositoryInterface
{
    private \wpdb $wpdb;
    private string $tableName;

    public function __construct(\wpdb $wpdb)
    {
        $this->wpdb = $wpdb;
        $this->tableName = $wpdb->prefix . 'academy_question_options';
    }

    public function findById(int $id): ?QuestionOption
    {
        $query = $this->wpdb->prepare("SELECT * FROM {$this->tableName} WHERE id = %d", $id);
        $row = $this->wpdb->get_row($query, ARRAY_A);

        if (!$row) {
            return null;
        }

        return $this->mapRowToOption($row);
    }

    public function findByQuestionId(int $questionId): array
    {
        return $this->findByQuestionIds([$questionId]);
    }

    public function findByQuestionIds(array $questionIds): array
    {
        $cleanIds = array_filter(array_map('absint', $questionIds));
        if (empty($cleanIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '%d'));
        
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} WHERE question_id IN ($placeholders) ORDER BY question_id ASC, sort_order ASC, id ASC",
            ...$cleanIds
        );
        
        $rows = $this->wpdb->get_results($query, ARRAY_A);

        $options = [];
        if ($rows) {
            foreach ($rows as $row) {
                $options[] = $this->mapRowToOption($row);
            }
        }

        return $options;
    }

    public function create(QuestionOption $option): int
    {
        $data = [
            'question_id' => $option->getQuestionId(),
            'option_text' => $option->getOptionText(),
            'is_correct'  => $option->isCorrect() ? 1 : 0,
            'sort_order'  => $option->getSortOrder(),
        ];

        $format = ['%d', '%s', '%d', '%d'];

        $result = $this->wpdb->insert($this->tableName, $data, $format);

        if ($result === false) {
            throw new \RuntimeException("Failed to create question option: " . $this->wpdb->last_error);
        }

        return (int) $this->wpdb->insert_id;
    }

    public function update(QuestionOption $option): void
    {
        $data = [
            'question_id' => $option->getQuestionId(),
            'option_text' => $option->getOptionText(),
            'is_correct'  => $option->isCorrect() ? 1 : 0,
            'sort_order'  => $option->getSortOrder(),
        ];

        $format = ['%d', '%s', '%d', '%d'];
        $where = ['id' => $option->getId()];
        $whereFormat = ['%d'];

        $result = $this->wpdb->update($this->tableName, $data, $where, $format, $whereFormat);

        if ($result === false) {
            throw new \RuntimeException("Failed to update question option: " . $this->wpdb->last_error);
        }
    }

    public function delete(int $id): void
    {
        $result = $this->wpdb->delete($this->tableName, ['id' => $id], ['%d']);

        if ($result === false) {
            throw new \RuntimeException("Failed to delete question option: " . $this->wpdb->last_error);
        }
    }

    private function mapRowToOption(array $row): QuestionOption
    {
        return new QuestionOption(
            (int) $row['id'],
            (int) $row['question_id'],
            $row['option_text'],
            (bool) $row['is_correct'],
            (int) $row['sort_order']
        );
    }
}
