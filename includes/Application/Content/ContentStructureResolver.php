<?php
/**
 * Content Structure Resolver.
 *
 * @package WPAcademy\Application\Content
 */

declare(strict_types=1);

namespace WPAcademy\Application\Content;

use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;
use WPAcademy\Domain\Section\Section;
use WPAcademy\Domain\Section\SectionRepositoryInterface;

class ContentStructureResolver
{
    private SectionRepositoryInterface $sectionRepository;

    public function __construct(SectionRepositoryInterface $sectionRepository)
    {
        $this->sectionRepository = $sectionRepository;
    }

    /**
     * Get Sections for a Course.
     *
     * @param int $courseId
     * @return Section[]
     * @throws \RuntimeException If the course is invalid.
     */
    public function getSectionsForCourse(int $courseId): array
    {
        if (!$this->isValidCourse($courseId)) {
            throw new \RuntimeException("Invalid Course ID: {$courseId}");
        }

        return $this->sectionRepository->findByCourse($courseId);
    }

    /**
     * Get Lessons for a Section.
     *
     * @param int $sectionId
     * @return int[] Array of Lesson post IDs ordered by sort_order ASC, ID ASC.
     * @throws \RuntimeException If the section is invalid.
     */
    public function getLessonsForSection(int $sectionId): array
    {
        if (!$this->isValidSection($sectionId)) {
            throw new \RuntimeException("Invalid Section ID: {$sectionId}");
        }

        $args = [
            'post_type'      => LessonPostType::SLUG,
            'post_status'    => 'publish', // Or 'any' depending on internal requirements
            'posts_per_page' => -1,
            'meta_query'     => [
                [
                    'key'     => '_wp_academy_section_id',
                    'value'   => $sectionId,
                    'compare' => '='
                ]
            ],
            'meta_key'       => '_wp_academy_sort_order',
            'orderby'        => [
                'meta_value_num' => 'ASC',
                'ID'             => 'ASC'
            ],
            'fields'         => 'ids' // Only fetch IDs for efficiency
        ];

        return get_posts($args);
    }

    /**
     * Resolve the Section for a Lesson.
     *
     * @param int $lessonId
     * @return Section
     * @throws \RuntimeException If the structural relationship is invalid.
     */
    public function resolveSectionForLesson(int $lessonId): Section
    {
        if (!$this->isValidLesson($lessonId)) {
            throw new \RuntimeException("Invalid Lesson ID or missing relationship: {$lessonId}");
        }

        $sectionId = (int) get_post_meta($lessonId, '_wp_academy_section_id', true);
        $section = $this->sectionRepository->find($sectionId);

        if (!$section) {
            throw new \RuntimeException("Section not found for Lesson ID: {$lessonId}");
        }

        return $section;
    }

    /**
     * Resolve the Course for a Lesson.
     *
     * @param int $lessonId
     * @return int The Course ID
     * @throws \RuntimeException If the structural relationship is invalid.
     */
    public function resolveCourseForLesson(int $lessonId): int
    {
        $section = $this->resolveSectionForLesson($lessonId);
        return $this->resolveCourseForSection($section->getId());
    }

    /**
     * Resolve the Course for a Section.
     *
     * @param int $sectionId
     * @return int The Course ID
     * @throws \RuntimeException If the structural relationship is invalid.
     */
    public function resolveCourseForSection(int $sectionId): int
    {
        $section = $this->sectionRepository->find($sectionId);
        
        if (!$section) {
            throw new \RuntimeException("Section not found: {$sectionId}");
        }

        $courseId = $section->getCourseId();
        if (!$this->isValidCourse($courseId)) {
            throw new \RuntimeException("Invalid or missing parent Course for Section ID: {$section->getId()}");
        }

        return $courseId;
    }

    /**
     * Validate a Course.
     *
     * @param int $courseId
     * @return bool
     */
    private function isValidCourse(int $courseId): bool
    {
        $post = get_post($courseId);
        return $post !== null && $post->post_type === CoursePostType::SLUG;
    }

    /**
     * Validate a Section.
     *
     * @param int $sectionId
     * @return bool
     */
    private function isValidSection(int $sectionId): bool
    {
        $section = $this->sectionRepository->find($sectionId);
        if (!$section) {
            return false;
        }

        return $this->isValidCourse($section->getCourseId());
    }

    /**
     * Validate a Lesson and its structural relationship.
     *
     * @param int $lessonId
     * @return bool
     */
    private function isValidLesson(int $lessonId): bool
    {
        $post = get_post($lessonId);
        if ($post === null || $post->post_type !== LessonPostType::SLUG) {
            return false;
        }

        $sectionId = get_post_meta($lessonId, '_wp_academy_section_id', true);
        if (empty($sectionId)) {
            return false;
        }

        return $this->isValidSection((int) $sectionId);
    }

    /**
     * Get Lessons for multiple Sections.
     *
     * @param array $sectionIds
     * @return array Map of section_id => [lesson_id_1, lesson_id_2, ...]
     */
    public function getLessonsForSections(array $sectionIds): array
    {
        $cleanIds = [];
        foreach ($sectionIds as $id) {
            $val = absint($id);
            if ($val > 0) {
                $cleanIds[] = $val;
            }
        }
        $cleanIds = array_unique($cleanIds);

        if (empty($cleanIds)) {
            return [];
        }

        // Apply infrastructure ceiling, e.g. 100 sections at a time
        $cleanIds = array_slice($cleanIds, 0, 100);

        $args = [
            'post_type'      => LessonPostType::SLUG,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'meta_query'     => [
                [
                    'key'     => '_wp_academy_section_id',
                    'value'   => $cleanIds,
                    'compare' => 'IN'
                ]
            ],
            'meta_key'       => '_wp_academy_sort_order',
            'orderby'        => [
                'meta_value_num' => 'ASC',
                'ID'             => 'ASC'
            ],
            'fields'         => 'ids' // Only fetch IDs for efficiency
        ];

        $postIds = get_posts($args);

        // Group by section
        $map = [];
        foreach ($cleanIds as $sid) {
            $map[$sid] = [];
        }

        // Because get_posts returns them correctly ordered by the orderby params,
        // we can iterate through the returned post IDs and append them to their respective sections,
        // preserving the canonical sort order.
        foreach ($postIds as $postId) {
            $sectionId = (int) get_post_meta($postId, '_wp_academy_section_id', true);
            if (isset($map[$sectionId])) {
                $map[$sectionId][] = $postId;
            }
        }

        return $map;
    }
}
