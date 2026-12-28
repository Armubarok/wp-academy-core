<?php
/**
 * WpCourseRepository Integration Test.
 *
 * @package WPAcademy\Tests\Integration\Repository
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Repository;

use WP_UnitTestCase;
use WPAcademy\Infrastructure\Course\WpCourseRepository;
use WPAcademy\Domain\Course\Course;

class WpCourseRepositoryIntegrationTest extends WP_UnitTestCase
{
    private WpCourseRepository $repository;

    public function setUp(): void
    {
        parent::setUp();
        $this->repository = new WpCourseRepository();
    }

    public function testCreatePersistsToDatabase()
    {
        $course = new Course(
            999999, // Fake ID, repository create should ignore and return real ID
            'Integration Test Course',
            'This is a test content',
            1, // Instructor ID
            true
        );

        $savedCourse = $this->repository->create($course);
        
        $this->assertGreaterThan(0, $savedCourse->getId());
        $this->assertNotSame(999999, $savedCourse->getId());

        // Verify physical row exists
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->posts} WHERE ID = %d", $savedCourse->getId()));
        $this->assertNotNull($row);
        $this->assertSame('wp_academy_course', $row->post_type);
        $this->assertSame('Integration Test Course', $row->post_title);

        $meta = get_post_meta($savedCourse->getId(), '_wp_academy_certificate_enabled', true);
        $this->assertSame('1', $meta);
    }
    
    public function testFindByIdReturnsCourse()
    {
        $postId = $this->factory->post->create([
            'post_type' => 'wp_academy_course',
            'post_title' => 'Factory Course',
            'post_author' => 1,
            'post_content' => 'Factory Content'
        ]);
        
        update_post_meta($postId, '_wp_academy_certificate_enabled', '0');
        
        $course = $this->repository->findById($postId);
        
        $this->assertNotNull($course);
        $this->assertSame($postId, $course->getId());
        $this->assertSame('Factory Course', $course->getTitle());
        $this->assertFalse($course->isCertificateEnabled());
    }

    public function testFindByIdsReturnsCourses()
    {
        $postId1 = $this->factory->post->create(['post_type' => 'wp_academy_course', 'post_author' => 1]);
        $postId2 = $this->factory->post->create(['post_type' => 'wp_academy_course', 'post_author' => 1]);
        
        $courses = $this->repository->findByIds([$postId1, $postId2]);
        
        $this->assertCount(2, $courses);
        $this->assertSame($postId1, $courses[0]->getId());
        $this->assertSame($postId2, $courses[1]->getId());
    }

    public function testUpdateModifiesDatabase()
    {
        $postId = $this->factory->post->create([
            'post_type' => 'wp_academy_course',
            'post_title' => 'Old Title',
            'post_author' => 1
        ]);
        
        $course = new Course(
            $postId,
            'New Title',
            'New Content',
            2,
            true
        );
        
        $this->repository->update($course);
        
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->posts} WHERE ID = %d", $postId));
        
        $this->assertSame('New Title', $row->post_title);
        $this->assertSame('New Content', $row->post_content);
        $this->assertEquals(2, $row->post_author);
    }
}
