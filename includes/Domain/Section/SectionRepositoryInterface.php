<?php
/**
 * Section Repository Interface.
 *
 * @package WPAcademy\Domain\Section
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Section;

interface SectionRepositoryInterface
{
    /**
     * Create a new section.
     *
     * @param Section $section The section to create.
     * @return Section The created section with populated ID.
     */
    public function create(Section $section): Section;

    /**
     * Find a section by ID.
     *
     * @param int $id The section ID.
     * @return Section|null The section, or null if not found.
     */
    public function find(int $id): ?Section;

    /**
     * Find sections by course ID.
     *
     * @param int $courseId The course ID.
     * @return Section[] Array of sections, ordered by sort_order ASC, id ASC.
     */
    public function findByCourse(int $courseId): array;

    /**
     * Update an existing section.
     *
     * @param Section $section The section to update.
     * @return void
     * @throws \RuntimeException If the section does not exist.
     */
    public function update(Section $section): void;

    /**
     * Delete a section by ID.
     *
     * @param int $id The section ID.
     * @return void
     */
    public function delete(int $id): void;
}
