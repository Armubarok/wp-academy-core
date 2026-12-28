<?php
/**
 * WPDB Quiz Attempt Repository.
 *
 * @package WPAcademy\Infrastructure\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Quiz;

use WPAcademy\Domain\Quiz\QuizAttempt;
use WPAcademy\Domain\Quiz\QuizAttemptRepositoryInterface;

class WpdbQuizAttemptRepository implements QuizAttemptRepositoryInterface
{
    private \wpdb $wpdb;

    public function __construct(\wpdb $wpdb)
    {
        $this->wpdb = $wpdb;
    }

    private function getTableName(): string
    {
        return $this->wpdb->prefix . 'academy_quiz_attempts';
    }

    public function findById(int $id): ?QuizAttempt
    {
        $table = $this->getTableName();
        $row = $this->wpdb->get_row(
            $this->wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id)
        );

        if (!$row) {
            return null;
        }

        return $this->mapRowToEntity($row);
    }

    public function findByUserAndQuiz(int $userId, int $quizId): array
    {
        $table = $this->getTableName();
        $results = $this->wpdb->get_results(
            $this->wpdb->prepare("SELECT * FROM {$table} WHERE user_id = %d AND quiz_id = %d", $userId, $quizId)
        );

        return array_map([$this, 'mapRowToEntity'], $results ?: []);
    }

    public function countValidAttempts(int $userId, int $quizId): int
    {
        $table = $this->getTableName();
        $count = $this->wpdb->get_var(
            $this->wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE user_id = %d AND quiz_id = %d",
                $userId,
                $quizId
            )
        );

        return (int) $count;
    }

    public function create(QuizAttempt $attempt): int
    {
        $table = $this->getTableName();
        $data = [
            'user_id' => $attempt->getUserId(),
            'quiz_id' => $attempt->getQuizId(),
            'status' => $attempt->getStatus(),
            'started_at' => $attempt->getStartedAt()->format('Y-m-d H:i:s'),
            'created_at' => current_time('mysql', true),
            'updated_at' => current_time('mysql', true),
        ];

        $this->wpdb->insert($table, $data);
        return (int) $this->wpdb->insert_id;
    }

    public function updateSubmissionState(QuizAttempt $attempt): void
    {
        $table = $this->getTableName();
        $data = [
            'status' => $attempt->getStatus(),
            'score_percent' => $attempt->getScorePercent(),
            'is_passed' => $attempt->isPassed() !== null ? (int) $attempt->isPassed() : null,
            'submitted_at' => $attempt->getSubmittedAt() ? $attempt->getSubmittedAt()->format('Y-m-d H:i:s') : null,
            'updated_at' => current_time('mysql', true),
        ];

        $result = $this->wpdb->update($table, $data, ['id' => $attempt->getId()]);
        if ($result === false) {
            throw new \RuntimeException("Failed to update quiz attempt submission state: " . $this->wpdb->last_error);
        }
    }

    public function findByUserId(int $userId): array
    {
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->getTableName()} WHERE user_id = %d ORDER BY id ASC",
            $userId
        );
        $rows = $this->wpdb->get_results($query, ARRAY_A);
        
        $attempts = [];
        if ($rows) {
            foreach ($rows as $row) {
                $attempts[] = $this->mapRowToQuizAttempt($row);
            }
        }
        return $attempts;
    }

    public function findAll(int $limit, int $offset): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->getTableName()} ORDER BY created_at DESC LIMIT %d OFFSET %d",
            $limit,
            $offset
        );
        $rows = $this->wpdb->get_results($query, ARRAY_A);

        $attempts = [];
        if ($rows) {
            foreach ($rows as $row) {
                $attempts[] = $this->mapRowToQuizAttempt($row);
            }
        }
        return $attempts;
    }

    public function countAll(): int
    {
        return (int) $this->wpdb->get_var("SELECT COUNT(id) FROM {$this->getTableName()}");
    }

    private function mapRowToQuizAttempt(array $row): QuizAttempt
    {
        return new QuizAttempt(
            (int) $row['id'],
            (int) $row['user_id'],
            (int) $row['quiz_id'],
            $row['status'],
            $row['score_percent'] !== null ? (int) $row['score_percent'] : null,
            $row['is_passed'] !== null ? (bool) $row['is_passed'] : null,
            new \DateTimeImmutable($row['started_at']),
            $row['submitted_at'] ? new \DateTimeImmutable($row['submitted_at']) : null
        );
    }

    private function mapRowToEntity(object $row): QuizAttempt
    {
        return new QuizAttempt(
            (int) $row->id,
            (int) $row->user_id,
            (int) $row->quiz_id,
            $row->status,
            $row->score_percent !== null ? (int) $row->score_percent : null,
            $row->is_passed !== null ? (bool) $row->is_passed : null,
            new \DateTimeImmutable($row->started_at),
            $row->submitted_at ? new \DateTimeImmutable($row->submitted_at) : null
        );
    }
}
