<?php
/**
 * Wpdb Completion Repository.
 *
 * @package WPAcademy\Infrastructure\Completion
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Completion;

use WPAcademy\Domain\Completion\Completion;
use WPAcademy\Domain\Completion\CompletionRepositoryInterface;

class WpdbCompletionRepository implements CompletionRepositoryInterface
{
    private \wpdb $wpdb;
    private string $tableName;

    public function __construct(\wpdb $wpdb)
    {
        $this->wpdb = $wpdb;
        $this->tableName = $wpdb->prefix . 'academy_completions';
    }

    public function findByUserAndCourse(int $userId, int $courseId): ?Completion
    {
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} WHERE user_id = %d AND course_id = %d LIMIT 1",
            $userId,
            $courseId
        );
        $row = $this->wpdb->get_row($query, ARRAY_A);
        return $row ? $this->mapRowToCompletion($row) : null;
    }

    public function create(Completion $completion): Completion
    {
        $data = [
            'user_id'        => $completion->getUserId(),
            'course_id'      => $completion->getCourseId(),
            'completed_at'   => $completion->getCompletedAt()->format('Y-m-d H:i:s'),
            'certificate_id' => $completion->getCertificateId(),
            'created_at'     => $completion->getCreatedAt()->format('Y-m-d H:i:s'),
            'updated_at'     => $completion->getUpdatedAt()->format('Y-m-d H:i:s'),
        ];
        
        $format = ['%d', '%d', '%s', '%d', '%s', '%s'];

        if ($data['certificate_id'] === null) {
            $format[3] = null;
        }

        $result = $this->wpdb->insert($this->tableName, $data, $format);
        if ($result === false) {
            throw new \RuntimeException("Failed to create completion: " . $this->wpdb->last_error);
        }

        $id = (int) $this->wpdb->insert_id;

        return new Completion(
            $completion->getUserId(),
            $completion->getCourseId(),
            $completion->getCompletedAt(),
            $completion->getCertificateId(),
            $completion->getCreatedAt(),
            $completion->getUpdatedAt(),
            $id
        );
    }

    public function findById(int $id): ?Completion
    {
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} WHERE id = %d LIMIT 1",
            $id
        );
        $row = $this->wpdb->get_row($query, ARRAY_A);
        return $row ? $this->mapRowToCompletion($row) : null;
    }

    public function associateCertificate(int $completionId, int $certificateId): void
    {
        $result = $this->wpdb->update(
            $this->tableName,
            ['certificate_id' => $certificateId],
            ['id' => $completionId],
            ['%d'],
            ['%d']
        );

        if ($result === false) {
            throw new \RuntimeException("Failed to associate certificate: " . $this->wpdb->last_error);
        }
    }

    public function findByUserId(int $userId): array
    {
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} WHERE user_id = %d ORDER BY completed_at DESC",
            $userId
        );
        $rows = $this->wpdb->get_results($query, ARRAY_A);

        $completions = [];
        if ($rows) {
            foreach ($rows as $row) {
                $completions[] = $this->mapRowToCompletion($row);
            }
        }
        return $completions;
    }

    public function findForUserAndCourses(int $userId, array $courseIds): array
    {
        $cleanIds = [];
        foreach ($courseIds as $id) {
            $val = absint($id);
            if ($val > 0) {
                $cleanIds[] = $val;
            }
        }
        $cleanIds = array_unique($cleanIds);

        if (empty($cleanIds)) {
            return [];
        }

        // Apply a reasonable bound to the IN clause to prevent enormous query strings.
        $cleanIds = array_slice($cleanIds, 0, 100);

        $placeholders = implode(',', array_fill(0, count($cleanIds), '%d'));
        
        $params = array_merge([$userId], $cleanIds);

        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} WHERE user_id = %d AND course_id IN ({$placeholders}) ORDER BY completed_at DESC",
            ...$params
        );
        $rows = $this->wpdb->get_results($query, ARRAY_A);

        $completions = [];
        if ($rows) {
            foreach ($rows as $row) {
                $completions[] = $this->mapRowToCompletion($row);
            }
        }
        return $completions;
    }

    public function findAll(int $limit, int $offset): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} ORDER BY completed_at DESC LIMIT %d OFFSET %d",
            $limit,
            $offset
        );
        $rows = $this->wpdb->get_results($query, ARRAY_A);

        $completions = [];
        if ($rows) {
            foreach ($rows as $row) {
                $completions[] = $this->mapRowToCompletion($row);
            }
        }
        return $completions;
    }

    public function countAll(): int
    {
        return (int) $this->wpdb->get_var("SELECT COUNT(id) FROM {$this->tableName}");
    }

    private function mapRowToCompletion(array $row): Completion
    {
        return new Completion(
            (int) $row['user_id'],
            (int) $row['course_id'],
            new \DateTimeImmutable($row['completed_at']),
            isset($row['certificate_id']) ? (int) $row['certificate_id'] : null,
            new \DateTimeImmutable($row['created_at']),
            new \DateTimeImmutable($row['updated_at']),
            (int) $row['id']
        );
    }
}
