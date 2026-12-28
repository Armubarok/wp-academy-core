<?php
/**
 * Wpdb Progress Repository.
 *
 * @package WPAcademy\Infrastructure\Progress
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Progress;

use WPAcademy\Domain\Progress\Progress;
use WPAcademy\Domain\Progress\ProgressRepositoryInterface;

class WpdbProgressRepository implements ProgressRepositoryInterface
{
    private \wpdb $wpdb;
    private string $tableName;

    public function __construct(\wpdb $wpdb)
    {
        $this->wpdb = $wpdb;
        $this->tableName = $wpdb->prefix . 'academy_progress';
    }

    public function findByUserAndLesson(int $userId, int $lessonId): ?Progress
    {
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} WHERE user_id = %d AND lesson_id = %d LIMIT 1",
            $userId,
            $lessonId
        );
        $row = $this->wpdb->get_row($query, ARRAY_A);
        return $row ? $this->mapRowToProgress($row) : null;
    }

    public function findByUserAndLessons(int $userId, array $lessonIds): array
    {
        $cleanIds = array_filter(array_map('absint', $lessonIds));
        $cleanIds = array_unique($cleanIds);

        if (empty($cleanIds)) {
            return [];
        }

        // Apply a hard maximum of 100 IDs per invocation
        $cleanIds = array_slice($cleanIds, 0, 100);

        $placeholders = implode(',', array_fill(0, count($cleanIds), '%d'));
        
        $params = array_merge([$userId], $cleanIds);
        
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} WHERE user_id = %d AND lesson_id IN ($placeholders)",
            ...$params
        );

        $rows = $this->wpdb->get_results($query, ARRAY_A);
        
        $progressRecords = [];
        if ($rows) {
            foreach ($rows as $row) {
                $progressRecords[] = $this->mapRowToProgress($row);
            }
        }
        
        return $progressRecords;
    }
    public function save(Progress $progress): Progress
    {
        $data = [
            'user_id'          => $progress->getUserId(),
            'lesson_id'        => $progress->getLessonId(),
            'progress_percent' => $progress->getProgressPercent(),
            'started_at'       => $progress->getStartedAt()->format('Y-m-d H:i:s'),
            'last_accessed_at' => $progress->getLastAccessedAt()->format('Y-m-d H:i:s'),
            'completed_at'     => $progress->getCompletedAt() ? $progress->getCompletedAt()->format('Y-m-d H:i:s') : null,
            'created_at'       => $progress->getCreatedAt()->format('Y-m-d H:i:s'),
            'updated_at'       => $progress->getUpdatedAt()->format('Y-m-d H:i:s'),
        ];
        
        $format = ['%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s'];

        if ($progress->getId() === null) {
            $result = $this->wpdb->insert($this->tableName, $data, $format);
            if ($result === false) {
                throw new \RuntimeException("Failed to create progress: " . $this->wpdb->last_error);
            }
            $id = (int) $this->wpdb->insert_id;
            return new Progress(
                $progress->getUserId(),
                $progress->getLessonId(),
                $progress->getProgressPercent(),
                $progress->getStartedAt(),
                $progress->getLastAccessedAt(),
                $progress->getCompletedAt(),
                $progress->getCreatedAt(),
                $progress->getUpdatedAt(),
                $id
            );
        } else {
            $where = ['id' => $progress->getId()];
            $whereFormat = ['%d'];
            $result = $this->wpdb->update($this->tableName, $data, $where, $format, $whereFormat);
            if ($result === false) {
                throw new \RuntimeException("Failed to update progress: " . $this->wpdb->last_error);
            }
            return $progress;
        }
    }

    public function findByUserId(int $userId): array
    {
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} WHERE user_id = %d ORDER BY updated_at DESC",
            $userId
        );
        
        $rows = $this->wpdb->get_results($query, ARRAY_A);
        
        $results = [];
        $progressRecords = [];
        if ($rows) {
            foreach ($rows as $row) {
                $progressRecords[] = $this->mapRowToProgress($row);
            }
        }
        
        return $progressRecords;
    }

    public function findAll(int $limit, int $offset): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} ORDER BY updated_at DESC LIMIT %d OFFSET %d",
            $limit,
            $offset
        );
        $rows = $this->wpdb->get_results($query, ARRAY_A);

        $progressRecords = [];
        if ($rows) {
            foreach ($rows as $row) {
                $progressRecords[] = $this->mapRowToProgress($row);
            }
        }
        return $progressRecords;
    }

    public function countAll(): int
    {
        return (int) $this->wpdb->get_var("SELECT COUNT(id) FROM {$this->tableName}");
    }

    private function mapRowToProgress(array $row): Progress
    {
        return new Progress(
            (int) $row['user_id'],
            (int) $row['lesson_id'],
            (int) $row['progress_percent'],
            new \DateTimeImmutable($row['started_at']),
            new \DateTimeImmutable($row['last_accessed_at']),
            !empty($row['completed_at']) ? new \DateTimeImmutable($row['completed_at']) : null,
            new \DateTimeImmutable($row['created_at']),
            new \DateTimeImmutable($row['updated_at']),
            (int) $row['id']
        );
    }
}
