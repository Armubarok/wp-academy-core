<?php
/**
 * Wpdb Section Repository.
 *
 * @package WPAcademy\Infrastructure\Section
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Section;

use WPAcademy\Domain\Section\Section;
use WPAcademy\Domain\Section\SectionRepositoryInterface;

class WpdbSectionRepository implements SectionRepositoryInterface
{
    private \wpdb $wpdb;
    private string $tableName;

    public function __construct(\wpdb $wpdb)
    {
        $this->wpdb = $wpdb;
        $this->tableName = $wpdb->prefix . 'academy_sections';
    }

    public function create(Section $section): Section
    {
        $data = [
            'course_id'   => $section->getCourseId(),
            'title'       => $section->getTitle(),
            'description' => $section->getDescription(),
            'sort_order'  => $section->getSortOrder(),
            'featured_image_id' => $section->getFeaturedImageId(),
            'preview_video_provider' => $section->getPreviewVideoProvider(),
            'preview_video_url' => $section->getPreviewVideoUrl(),
            'preview_video_attachment_id' => $section->getPreviewVideoAttachmentId(),
            'meeting_provider' => $section->getMeetingProvider(),
            'meeting_external_id' => $section->getMeetingExternalId(),
            'meeting_url' => $section->getMeetingUrl(),
            'meeting_start_at' => $section->getMeetingStartAt(),
            'meeting_duration' => $section->getMeetingDuration(),
            'meeting_timezone' => $section->getMeetingTimezone(),
            'created_at'  => $section->getCreatedAt()->format('Y-m-d H:i:s'),
            'updated_at'  => $section->getUpdatedAt()->format('Y-m-d H:i:s'),
        ];

        $format = ['%d', '%s', '%s', '%d', '%d', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s'];

        $result = $this->wpdb->insert($this->tableName, $data, $format);

        if ($result === false) {
            throw new \RuntimeException("Failed to create section: " . $this->wpdb->last_error);
        }

        $id = (int) $this->wpdb->insert_id;

        return new Section(
            $section->getCourseId(),
            $section->getTitle(),
            $section->getDescription(),
            $section->getSortOrder(),
            $section->getCreatedAt(),
            $section->getUpdatedAt(),
            $id,
            $section->getFeaturedImageId(),
            $section->getPreviewVideoProvider(),
            $section->getPreviewVideoUrl(),
            $section->getPreviewVideoAttachmentId(),
            $section->getMeetingProvider(),
            $section->getMeetingExternalId(),
            $section->getMeetingUrl(),
            $section->getMeetingStartAt(),
            $section->getMeetingDuration(),
            $section->getMeetingTimezone()
        );
    }

    public function find(int $id): ?Section
    {
        $query = $this->wpdb->prepare("SELECT * FROM {$this->tableName} WHERE id = %d", $id);
        $row = $this->wpdb->get_row($query, ARRAY_A);

        if (!$row) {
            return null;
        }

        return $this->mapRowToSection($row);
    }

    public function findByCourse(int $courseId): array
    {
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->tableName} WHERE course_id = %d ORDER BY sort_order ASC, id ASC",
            $courseId
        );
        $rows = $this->wpdb->get_results($query, ARRAY_A);

        $sections = [];
        if ($rows) {
            foreach ($rows as $row) {
                $sections[] = $this->mapRowToSection($row);
            }
        }

        return $sections;
    }

    public function update(Section $section): void
    {
        if ($section->getId() === null) {
            throw new \RuntimeException("Cannot update section without ID.");
        }

        $data = [
            'course_id'   => $section->getCourseId(),
            'title'       => $section->getTitle(),
            'description' => $section->getDescription(),
            'sort_order'  => $section->getSortOrder(),
            'featured_image_id' => $section->getFeaturedImageId(),
            'preview_video_provider' => $section->getPreviewVideoProvider(),
            'preview_video_url' => $section->getPreviewVideoUrl(),
            'preview_video_attachment_id' => $section->getPreviewVideoAttachmentId(),
            'meeting_provider' => $section->getMeetingProvider(),
            'meeting_external_id' => $section->getMeetingExternalId(),
            'meeting_url' => $section->getMeetingUrl(),
            'meeting_start_at' => $section->getMeetingStartAt(),
            'meeting_duration' => $section->getMeetingDuration(),
            'meeting_timezone' => $section->getMeetingTimezone(),
            'updated_at'  => clone $section->getUpdatedAt(),
        ];
        $data['updated_at'] = $data['updated_at']->format('Y-m-d H:i:s');

        $format = ['%d', '%s', '%s', '%d', '%d', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%s'];
        $where = ['id' => $section->getId()];
        $whereFormat = ['%d'];

        $result = $this->wpdb->update($this->tableName, $data, $where, $format, $whereFormat);

        if ($result === false) {
            throw new \RuntimeException("Failed to update section: " . $this->wpdb->last_error);
        }
    }

    public function delete(int $id): void
    {
        $result = $this->wpdb->delete($this->tableName, ['id' => $id], ['%d']);

        if ($result === false) {
            throw new \RuntimeException("Failed to delete section: " . $this->wpdb->last_error);
        }
    }

    private function mapRowToSection(array $row): Section
    {
        return new Section(
            (int) $row['course_id'],
            $row['title'],
            $row['description'],
            (int) $row['sort_order'],
            new \DateTimeImmutable($row['created_at']),
            new \DateTimeImmutable($row['updated_at']),
            (int) $row['id'],
            (int) ($row['featured_image_id'] ?? 0),
            (string) ($row['preview_video_provider'] ?? ''),
            (string) ($row['preview_video_url'] ?? ''),
            (int) ($row['preview_video_attachment_id'] ?? 0),
            (string) ($row['meeting_provider'] ?? ''),
            (string) ($row['meeting_external_id'] ?? ''),
            (string) ($row['meeting_url'] ?? ''),
            (string) ($row['meeting_start_at'] ?? ''),
            (int) ($row['meeting_duration'] ?? 0),
            (string) ($row['meeting_timezone'] ?? '')
        );
    }
}
