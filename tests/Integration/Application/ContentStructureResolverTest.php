<?php
/**
 * Content Structure Resolver Test.
 *
 * @package WPAcademy\Tests\Integration\Application
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Application;

use WP_UnitTestCase;
use WPAcademy\Application\Content\ContentStructureResolver;
use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;
use WPAcademy\Domain\Section\Section;
use WPAcademy\Infrastructure\Section\WpdbSectionRepository;

class ContentStructureResolverTest extends WP_UnitTestCase
{
    private $resolver;
    private $repo;
    private $courseId;
    private $invalidCourseId;
    private $section1;
    private $section2;
    private $lesson1;
    private $lesson2;
    private $lesson3;

    protected function setUp(): void
    {
        parent::setUp();
        
        global $wpdb;

        // Ensure table exists
        $sql = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}academy_sections (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            course_id BIGINT UNSIGNED NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY course_id (course_id)
        );";
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $wpdb->query($sql);

        $this->repo = new WpdbSectionRepository($wpdb);
        $this->resolver = new ContentStructureResolver($this->repo);

        $this->courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);
        $this->invalidCourseId = $this->factory->post->create(['post_type' => 'post']);

        $this->section1 = $this->repo->create(new Section($this->courseId, 'Section 1', null, 1));
        $this->section2 = $this->repo->create(new Section($this->courseId, 'Section 2', null, 2));

        $this->lesson1 = $this->factory->post->create(['post_type' => LessonPostType::SLUG]);
        $this->lesson2 = $this->factory->post->create(['post_type' => LessonPostType::SLUG]);
        $this->lesson3 = $this->factory->post->create(['post_type' => LessonPostType::SLUG]);

        update_post_meta($this->lesson1, '_wp_academy_section_id', $this->section1->getId());
        update_post_meta($this->lesson1, '_wp_academy_sort_order', 1);
        update_post_meta($this->lesson2, '_wp_academy_section_id', $this->section1->getId());
        update_post_meta($this->lesson2, '_wp_academy_sort_order', 2);
        update_post_meta($this->lesson3, '_wp_academy_section_id', 9999); // invalid section
    }

    public function testGetSectionsForCourseValid()
    {
        $sections = $this->resolver->getSectionsForCourse($this->courseId);
        $this->assertCount(2, $sections);
    }

    public function testGetSectionsForCourseInvalid()
    {
        $this->expectException(\RuntimeException::class);
        $this->resolver->getSectionsForCourse($this->invalidCourseId);
    }

    public function testResolveSectionForLessonValid()
    {
        $section = $this->resolver->resolveSectionForLesson($this->lesson1);
        $this->assertNotNull($section);
        $this->assertEquals($this->section1->getId(), $section->getId());
    }

    public function testResolveSectionForLessonInvalidLesson()
    {
        $this->expectException(\RuntimeException::class);
        $this->resolver->resolveSectionForLesson(9999);
    }

    public function testResolveSectionForLessonMissingRelationship()
    {
        $this->expectException(\RuntimeException::class);
        $this->resolver->resolveSectionForLesson($this->lesson3);
    }

    public function testResolveCourseForLessonValid()
    {
        $course = $this->resolver->resolveCourseForLesson($this->lesson1);
        $this->assertNotNull($course);
        $this->assertEquals($this->courseId, $course);
    }

    public function testGetLessonsForSectionValid()
    {
        $lessons = $this->resolver->getLessonsForSection($this->section1->getId());
        $this->assertCount(2, $lessons);
        $this->assertEquals($this->lesson1, $lessons[0]);
        $this->assertEquals($this->lesson2, $lessons[1]);
    }

    public function testGetLessonsForSectionInvalid()
    {
        $this->expectException(\RuntimeException::class);
        $this->resolver->getLessonsForSection(9999);
    }
}
