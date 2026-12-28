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
        int $sortOrder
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

        return $this->repository->create($section);
    }

    public function updateSection(
        int $sectionId,
        string $title,
        ?string $description,
        int $sortOrder
    ): void {
        $section = $this->getSection($sectionId);

        $section->setTitle($title);
        $section->setDescription($description);
        $section->setSortOrder($sortOrder);

        $this->repository->update($section);
    }

    public function deleteSection(int $sectionId): void
    {
        $this->repository->delete($sectionId);
    }
}
