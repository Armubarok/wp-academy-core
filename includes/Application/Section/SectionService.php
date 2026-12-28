<?php
/**
 * Section Service.
 *
 * @package WPAcademy\Application\Section
 */

declare(strict_types=1);

namespace WPAcademy\Application\Section;

use WPAcademy\Domain\Section\Section;
use WPAcademy\Domain\Section\SectionRepositoryInterface;
use InvalidArgumentException;
use RuntimeException;

class SectionService
{
    private SectionRepositoryInterface $repository;

    public function __construct(SectionRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function getSection(int $sectionId): Section
    {
        $section = $this->repository->find($sectionId);
        if (!$section) {
            throw new RuntimeException("Section not found.");
        }
        return $section;
    }

    public function getSectionsByCourse(int $courseId): array
    {
        return $this->repository->findByCourse($courseId);
    }

    public function createSection(
        int $courseId,
        string $title,
        ?string $description,
        int $sortOrder,
        array $attributes = []
    ): Section {
        $section = new Section(
            $courseId,
            $title,
            $description,
            $sortOrder,
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            -1 // Temporary ID or null handled by entity/repository
        );
        if ($attributes !== []) {
            $section->setMedia(
                (int) ($attributes['featured_image_id'] ?? 0),
                (string) ($attributes['preview_video_provider'] ?? ''),
                (string) ($attributes['preview_video_url'] ?? ''),
                (int) ($attributes['preview_video_attachment_id'] ?? 0)
            );
            $section->setMeeting(
                (string) ($attributes['meeting_provider'] ?? ''),
                (string) ($attributes['meeting_external_id'] ?? ''),
                (string) ($attributes['meeting_url'] ?? ''),
                (string) ($attributes['meeting_start_at'] ?? ''),
                (int) ($attributes['meeting_duration'] ?? 0),
                (string) ($attributes['meeting_timezone'] ?? '')
            );
        }

        return $this->repository->create($section);
    }

    public function updateSection(
        int $sectionId,
        string $title,
        ?string $description,
        int $sortOrder,
        array $attributes = []
    ): void {
        $section = $this->getSection($sectionId);

        $section->setTitle($title);
        $section->setDescription($description);
        $section->setSortOrder($sortOrder);
        if ($attributes !== []) {
            $section->setMedia(
                (int) ($attributes['featured_image_id'] ?? $section->getFeaturedImageId()),
                (string) ($attributes['preview_video_provider'] ?? $section->getPreviewVideoProvider()),
                (string) ($attributes['preview_video_url'] ?? $section->getPreviewVideoUrl()),
                (int) ($attributes['preview_video_attachment_id'] ?? $section->getPreviewVideoAttachmentId())
            );
            $section->setMeeting(
                (string) ($attributes['meeting_provider'] ?? $section->getMeetingProvider()),
                (string) ($attributes['meeting_external_id'] ?? $section->getMeetingExternalId()),
                (string) ($attributes['meeting_url'] ?? $section->getMeetingUrl()),
                (string) ($attributes['meeting_start_at'] ?? $section->getMeetingStartAt()),
                (int) ($attributes['meeting_duration'] ?? $section->getMeetingDuration()),
                (string) ($attributes['meeting_timezone'] ?? $section->getMeetingTimezone())
            );
        }

        $this->repository->update($section);
    }

    public function deleteSection(int $sectionId): void
    {
        $this->repository->delete($sectionId);
    }
}
