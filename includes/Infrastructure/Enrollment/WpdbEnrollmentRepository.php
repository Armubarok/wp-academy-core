<?php
/**
 * Wpdb Enrollment Repository.
 *
 * @package WPAcademy\Infrastructure\Enrollment
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Enrollment;

use WPAcademy\Domain\Enrollment\Enrollment;
use WPAcademy\Domain\Enrollment\EnrollmentRepositoryInterface;

class WpdbEnrollmentRepository implements EnrollmentRepositoryInterface
{
    private \wpdb $wpdb;
    private string $tableName;

    public function __construct(\wpdb $wpdb)
    {
        $this->wpdb = $wpdb;
        $this->tableName = $wpdb->prefix . 'academy_enrollments';
    }

    public function findById(int $id): ?Enrollment
    {
        $query = $this->wpdb->prepare("SELECT * FROM {$this->tableName} WHERE id = %d", $id);
        $row = $this->wpdb->get_row($query, ARRAY_A);

        if (!$row) {
            return null;
        }

        return $this->mapRowToEnrollment($row);
    }

    public function findByStudentId(int $userId): array
    {
        $query = $this->wpdb->prepare("SELECT * FROM {$this->tableName} WHERE user_id = %d", $userId);
        $rows = $this->wpdb->get_results($query, ARRAY_A);

        $enrollments = [];
        if ($rows) {
            foreach ($rows as $row) {
                $enrollments[] = $this->mapRowToEnrollment($row);
            }
        }
        return $enrollments;
    }

    public function findByCourseId(int $courseId): array
    {
        $query = $this->wpdb->prepare("SELECT * FROM {$this->tableName} WHERE course_id = %d", $courseId);
        $rows = $this->wpdb->get_results($query, ARRAY_A);

        $enrollments = [];
        if ($rows) {
            foreach ($rows as $row) {
                $enrollments[] = $this->mapRowToEnrollment($row);
            }
        }
        return $enrollments;
    }

    public function findByStudentAndCourse(int $userId, int $courseId): ?Enrollment
    {
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} WHERE user_id = %d AND course_id = %d LIMIT 1",
            $userId,
            $courseId
        );
        $row = $this->wpdb->get_row($query, ARRAY_A);

        if (!$row) {
            return null;
        }

        return $this->mapRowToEnrollment($row);
    }

    public function create(Enrollment $enrollment): int
    {
        $data = [
            'user_id'     => $enrollment->getUserId(),
            'course_id'   => $enrollment->getCourseId(),
            'status'      => $enrollment->getStatus(),
            'enrolled_at' => $enrollment->getEnrolledAt()->format('Y-m-d H:i:s'),
            'created_at'  => $enrollment->getCreatedAt()->format('Y-m-d H:i:s'),
            'updated_at'  => $enrollment->getUpdatedAt()->format('Y-m-d H:i:s'),
        ];

        $format = ['%d', '%d', '%s', '%s', '%s', '%s'];

        $result = $this->wpdb->insert($this->tableName, $data, $format);

        if ($result === false) {
            throw new \RuntimeException("Failed to create enrollment: " . $this->wpdb->last_error);
        }

        return (int) $this->wpdb->insert_id;
    }

    public function update(Enrollment $enrollment): void
    {
        if ($enrollment->getId() === null) {
            throw new \RuntimeException("Cannot update enrollment without ID.");
        }

        $data = [
            'status'     => $enrollment->getStatus(),
            'updated_at' => $enrollment->getUpdatedAt()->format('Y-m-d H:i:s'),
        ];

        $format = ['%s', '%s'];
        $where = ['id' => $enrollment->getId()];
        $whereFormat = ['%d'];

        $result = $this->wpdb->update($this->tableName, $data, $where, $format, $whereFormat);

        if ($result === false) {
            throw new \RuntimeException("Failed to update enrollment: " . $this->wpdb->last_error);
        }
    }

    public function getEnrollmentCounts(array $userIds): array
    {
        if (empty($userIds)) {
            return [];
        }

        // Clean user IDs
        $cleanIds = array_map('intval', $userIds);
        $cleanIds = array_filter($cleanIds, fn($id) => $id > 0);

        if (empty($cleanIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '%d'));
        $query = $this->wpdb->prepare(
            "SELECT user_id, COUNT(id) as count FROM {$this->tableName} WHERE user_id IN ({$placeholders}) GROUP BY user_id",
            ...$cleanIds
        );

        $results = $this->wpdb->get_results($query, ARRAY_A);
        $counts = [];

        foreach ($cleanIds as $id) {
            $counts[$id] = 0;
        }

        if ($results) {
            foreach ($results as $row) {
                $counts[(int)$row['user_id']] = (int)$row['count'];
            }
        }

        return $counts;
    }

    public function findAll(int $limit, int $offset): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} ORDER BY created_at DESC LIMIT %d OFFSET %d",
            $limit,
            $offset
        );
        $rows = $this->wpdb->get_results($query, ARRAY_A);

        $enrollments = [];
        if ($rows) {
            foreach ($rows as $row) {
                $enrollments[] = $this->mapRowToEnrollment($row);
            }
        }
        return $enrollments;
    }

    public function countAll(): int
    {
        return (int) $this->wpdb->get_var("SELECT COUNT(id) FROM {$this->tableName}");
    }

    private function mapRowToEnrollment(array $row): Enrollment
    {
        return new Enrollment(
            (int) $row['user_id'],
            (int) $row['course_id'],
            $row['status'],
            new \DateTimeImmutable($row['enrolled_at']),
            new \DateTimeImmutable($row['created_at']),
            new \DateTimeImmutable($row['updated_at']),
            (int) $row['id']
        );
    }
}
