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

    public function __construct(
        int $courseId,
        string $title,
        ?string $description = null,
        int $sortOrder = 0,
        ?\DateTimeImmutable $createdAt = null,
        ?\DateTimeImmutable $updatedAt = null,
        ?int $id = null
    ) {
        $this->courseId = $courseId;
        $this->title = $title;
        $this->description = $description;
        $this->sortOrder = $sortOrder;
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
        $this->updatedAt = $updatedAt ?? new \DateTimeImmutable();
        $this->id = $id;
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

    private function markUpdated(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
