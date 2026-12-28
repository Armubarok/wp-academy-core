<?php
declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Service;

use WP_UnitTestCase;
use WPAcademy\Application\Course\CourseService;
use WPAcademy\Infrastructure\Course\WpCourseRepository;
use WPAcademy\Content\CoursePostType;
use RuntimeException;
use InvalidArgumentException;

class CourseServiceIntegrationTest extends WP_UnitTestCase
{
    private CourseService $service;

    public function setUp(): void
    {
        parent::setUp();
        $repository = new WpCourseRepository();
        $this->service = new CourseService($repository);
    }

    public function test_create_and_read_course(): void
    {
        $instructorId = $this->factory->user->create(['role' => 'administrator']);
        
        // CREATE
        $course = $this->service->createCourse('My Integration Course', 'Course Content', $instructorId, true);
        
        $this->assertGreaterThan(0, $course->getId());
        $this->assertEquals('My Integration Course', $course->getTitle());
        $this->assertEquals('Course Content', $course->getContent());
        $this->assertEquals($instructorId, $course->getInstructorId());
        $this->assertTrue($course->isCertificateEnabled());

        // Verify physical database row (wp_posts)
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->posts} WHERE ID = %d",
            $course->getId()
        ));
        $this->assertNotNull($row);
        $this->assertEquals('My Integration Course', $row->post_title);
        $this->assertEquals(CoursePostType::SLUG, $row->post_type);
        $this->assertEquals($instructorId, $row->post_author);

        // Verify meta
        $meta = get_post_meta($course->getId(), '_wp_academy_certificate_enabled', true);
        $this->assertEquals('1', $meta);

        // READ
        $readCourse = $this->service->getCourse((int)$course->getId());
        $this->assertEquals($course->getId(), $readCourse->getId());
        $this->assertEquals('My Integration Course', $readCourse->getTitle());
    }

    public function test_read_missing_course_throws(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Course not found.');
        $this->service->getCourse(999999);
    }

    public function test_update_course(): void
    {
        $instructorId = $this->factory->user->create(['role' => 'administrator']);
        $course = $this->service->createCourse('Old Title', 'Old Content', $instructorId, false);
        
        // UPDATE
        $this->service->updateCourse((int)$course->getId(), 'New Title', 'New Content', $instructorId, true);

        // Verify
        $updatedCourse = $this->service->getCourse((int)$course->getId());
        $this->assertEquals('New Title', $updatedCourse->getTitle());
        $this->assertEquals('New Content', $updatedCourse->getContent());
        $this->assertEquals($instructorId, $updatedCourse->getInstructorId());
        $this->assertTrue($updatedCourse->isCertificateEnabled());
        
        // Verify physical database row (wp_posts)
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->posts} WHERE ID = %d",
            $course->getId()
        ));
        $this->assertEquals('New Title', $row->post_title);
    }

    public function test_create_course_empty_title_throws(): void
    {
        $instructorId = $this->factory->user->create(['role' => 'administrator']);
        
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Course title cannot be empty.');
        $this->service->createCourse('   ', 'Content', $instructorId);
    }
}
