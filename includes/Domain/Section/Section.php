<?php
/**
 * Section Entity.
 *
 * @package WPAcademy\Domain\Section
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Section;

class Section
{
    private ?int $id;
    private int $courseId;
    private string $title;
    private ?string $description;
    private int $sortOrder;
    private \DateTimeImmutable $createdAt;
    private \DateTimeImmutable $updatedAt;
    private int $featuredImageId;
    private string $previewVideoProvider;
    private string $previewVideoUrl;
    private int $previewVideoAttachmentId;
    private string $meetingProvider;
    private string $meetingExternalId;
    private string $meetingUrl;
    private string $meetingStartAt;
    private int $meetingDuration;
    private string $meetingTimezone;

    public function __construct(
        int $courseId,
        string $title,
        ?string $description = null,
        int $sortOrder = 0,
        ?\DateTimeImmutable $createdAt = null,
        ?\DateTimeImmutable $updatedAt = null,
        ?int $id = null,
        int $featuredImageId = 0,
        string $previewVideoProvider = '',
        string $previewVideoUrl = '',
        int $previewVideoAttachmentId = 0,
        string $meetingProvider = '',
        string $meetingExternalId = '',
        string $meetingUrl = '',
        string $meetingStartAt = '',
        int $meetingDuration = 0,
        string $meetingTimezone = ''
    ) {
        $this->courseId = $courseId;
        $this->title = $title;
        $this->description = $description;
        $this->sortOrder = $sortOrder;
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
        $this->updatedAt = $updatedAt ?? new \DateTimeImmutable();
        $this->id = $id;
        $this->featuredImageId = $featuredImageId;
        $this->previewVideoProvider = $previewVideoProvider;
        $this->previewVideoUrl = $previewVideoUrl;
        $this->previewVideoAttachmentId = $previewVideoAttachmentId;
        $this->meetingProvider = $meetingProvider;
        $this->meetingExternalId = $meetingExternalId;
        $this->meetingUrl = $meetingUrl;
        $this->meetingStartAt = $meetingStartAt;
        $this->meetingDuration = $meetingDuration;
        $this->meetingTimezone = $meetingTimezone;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCourseId(): int
    {
        return $this->courseId;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function getFeaturedImageId(): int
    {
        return $this->featuredImageId;
    }

    public function getPreviewVideoProvider(): string
    {
        return $this->previewVideoProvider;
    }

    public function getPreviewVideoUrl(): string
    {
        return $this->previewVideoUrl;
    }

    public function getPreviewVideoAttachmentId(): int
    {
        return $this->previewVideoAttachmentId;
    }

    public function getMeetingProvider(): string
    {
        return $this->meetingProvider;
    }

    public function getMeetingExternalId(): string
    {
        return $this->meetingExternalId;
    }

    public function getMeetingUrl(): string
    {
        return $this->meetingUrl;
    }

    public function getMeetingStartAt(): string
    {
        return $this->meetingStartAt;
    }

    public function getMeetingDuration(): int
    {
        return $this->meetingDuration;
    }

    public function getMeetingTimezone(): string
    {
        return $this->meetingTimezone;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
        $this->markUpdated();
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
        $this->markUpdated();
    }

    public function setSortOrder(int $sortOrder): void
    {
        $this->sortOrder = $sortOrder;
        $this->markUpdated();
    }

    public function setMedia(
        int $featuredImageId,
        string $previewVideoProvider,
        string $previewVideoUrl,
        int $previewVideoAttachmentId
    ): void {
        $this->featuredImageId = $featuredImageId;
        $this->previewVideoProvider = $previewVideoProvider;
        $this->previewVideoUrl = $previewVideoUrl;
        $this->previewVideoAttachmentId = $previewVideoAttachmentId;
        $this->markUpdated();
    }

    public function setMeeting(
        string $provider,
        string $externalId,
        string $url,
        string $startAt,
        int $duration,
        string $timezone
    ): void {
        $this->meetingProvider = $provider;
        $this->meetingExternalId = $externalId;
        $this->meetingUrl = $url;
        $this->meetingStartAt = $startAt;
        $this->meetingDuration = $duration;
        $this->meetingTimezone = $timezone;
        $this->markUpdated();
    }

    private function markUpdated(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
