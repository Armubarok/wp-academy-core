<?php
/**
 * WPDB Certificate Template Repository.
 *
 * @package WPAcademy\Infrastructure\Certificate
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Certificate;

use WPAcademy\Domain\Certificate\CertificateTemplate;
use WPAcademy\Domain\Certificate\CertificateTemplateRepositoryInterface;

class WpdbCertificateTemplateRepository implements CertificateTemplateRepositoryInterface
{
    private \wpdb $wpdb;

    public function __construct(\wpdb $wpdb)
    {
        $this->wpdb = $wpdb;
    }

    private function getTableName(): string
    {
        return $this->wpdb->prefix . 'academy_certificate_templates';
    }

    public function findById(int $id): ?CertificateTemplate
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

    public function create(CertificateTemplate $template): int
    {
        $table = $this->getTableName();

        $data = [
            'name'          => $template->getName(),
            'pdf_file_path' => $template->getPdfFilePath(),
            'fields_json'   => $template->getFieldsJson(),
            'created_at'    => current_time('mysql', true),
            'updated_at'    => current_time('mysql', true),
        ];

        $format = [
            '%s', // name
            '%s', // pdf_file_path
            '%s', // fields_json
            '%s', // created_at
            '%s', // updated_at
        ];

        $result = $this->wpdb->insert($table, $data, $format);

        if ($result === false) {
            throw new \RuntimeException("Failed to create certificate template: " . $this->wpdb->last_error);
        }

        return (int) $this->wpdb->insert_id;
    }

    public function update(CertificateTemplate $template): void
    {
        $table = $this->getTableName();

        if ($template->getId() === null) {
            throw new \RuntimeException("Cannot update a template without an ID.");
        }

        $data = [
            'name'          => $template->getName(),
            'pdf_file_path' => $template->getPdfFilePath(),
            'fields_json'   => $template->getFieldsJson(),
            'updated_at'    => current_time('mysql', true),
        ];

        $where = ['id' => $template->getId()];

        $format = ['%s', '%s', '%s', '%s'];
        $whereFormat = ['%d'];

        $result = $this->wpdb->update($table, $data, $where, $format, $whereFormat);

        if ($result === false) {
            throw new \RuntimeException("Failed to update certificate template: " . $this->wpdb->last_error);
        }
    }

    public function delete(int $id): void
    {
        $table = $this->getTableName();
        $this->wpdb->delete($table, ['id' => $id], ['%d']);
    }

    public function findAll(int $limit, int $offset): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        $table = $this->getTableName();
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$table} ORDER BY created_at DESC LIMIT %d OFFSET %d",
            $limit,
            $offset
        );
        $rows = $this->wpdb->get_results($query, OBJECT);

        $templates = [];
        if ($rows) {
            foreach ($rows as $row) {
                $templates[] = $this->mapRowToEntity($row);
            }
        }
        return $templates;
    }

    public function countAll(): int
    {
        $table = $this->getTableName();
        return (int) $this->wpdb->get_var("SELECT COUNT(id) FROM {$table}");
    }

    private function mapRowToEntity(object $row): CertificateTemplate
    {
        return new CertificateTemplate(
            (int) $row->id,
            $row->name,
            $row->pdf_file_path,
            $row->fields_json,
            new \DateTimeImmutable($row->created_at),
            new \DateTimeImmutable($row->updated_at)
        );
    }
}
