<?php
/**
 * WPDB Certificate Repository.
 *
 * @package WPAcademy\Infrastructure\Certificate
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Certificate;

use WPAcademy\Domain\Certificate\Certificate;
use WPAcademy\Domain\Certificate\CertificateRepositoryInterface;

class WpdbCertificateRepository implements CertificateRepositoryInterface
{
    private \wpdb $wpdb;

    public function __construct(\wpdb $wpdb)
    {
        $this->wpdb = $wpdb;
    }

    private function getTableName(): string
    {
        return $this->wpdb->prefix . 'academy_certificates';
    }

    public function findById(int $id): ?Certificate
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

    public function findByUuid(string $uuid): ?Certificate
    {
        $table = $this->getTableName();
        $row = $this->wpdb->get_row(
            $this->wpdb->prepare("SELECT * FROM {$table} WHERE certificate_uuid = %s", $uuid)
        );

        if (!$row) {
            return null;
        }

        return $this->mapRowToEntity($row);
    }

    public function findByCompletionId(int $completionId): ?Certificate
    {
        $table = $this->getTableName();
        $row = $this->wpdb->get_row(
            $this->wpdb->prepare("SELECT * FROM {$table} WHERE completion_id = %d", $completionId)
        );

        if (!$row) {
            return null;
        }

        return $this->mapRowToEntity($row);
    }

    public function create(Certificate $certificate): int
    {
        $table = $this->getTableName();

        $data = [
            'certificate_uuid' => $certificate->getCertificateUuid(),
            'user_id'          => $certificate->getUserId(),
            'course_id'        => $certificate->getCourseId(),
            'completion_id'    => $certificate->getCompletionId(),
            'score_percent'    => $certificate->getScorePercent(),
            'issued_at'        => $certificate->getIssuedAt()->format('Y-m-d H:i:s'),
            'created_at'       => current_time('mysql', true),
            'updated_at'       => current_time('mysql', true),
        ];

        $format = [
            '%s', // certificate_uuid
            '%d', // user_id
            '%d', // course_id
            '%d', // completion_id
            '%d', // score_percent (allows null representation properly mapped by wpdb)
            '%s', // issued_at
            '%s', // created_at
            '%s', // updated_at
        ];

        $result = $this->wpdb->insert($table, $data, $format);

        if ($result === false) {
            throw new \RuntimeException("Failed to create certificate: " . $this->wpdb->last_error);
        }

        return (int) $this->wpdb->insert_id;
    }

    public function findByUserId(int $userId): array
    {
        $table = $this->getTableName();
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$table} WHERE user_id = %d ORDER BY issued_at DESC",
            $userId
        );
        $rows = $this->wpdb->get_results($query, OBJECT);

        $certificates = [];
        if ($rows) {
            foreach ($rows as $row) {
                $certificates[] = $this->mapRowToEntity($row);
            }
        }
        return $certificates;
    }

    public function findAll(int $limit, int $offset): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        $table = $this->getTableName();
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$table} ORDER BY issued_at DESC LIMIT %d OFFSET %d",
            $limit,
            $offset
        );
        $rows = $this->wpdb->get_results($query, OBJECT);

        $certificates = [];
        if ($rows) {
            foreach ($rows as $row) {
                $certificates[] = $this->mapRowToEntity($row);
            }
        }
        return $certificates;
    }

    public function countAll(): int
    {
        $table = $this->getTableName();
        return (int) $this->wpdb->get_var("SELECT COUNT(id) FROM {$table}");
    }

    private function mapRowToEntity(object $row): Certificate
    {
        return new Certificate(
            (int) $row->id,
            $row->certificate_uuid,
            (int) $row->user_id,
            (int) $row->course_id,
            (int) $row->completion_id,
            $row->score_percent !== null ? (int) $row->score_percent : null,
            new \DateTimeImmutable($row->issued_at),
            new \DateTimeImmutable($row->created_at),
            new \DateTimeImmutable($row->updated_at)
        );
    }
}
