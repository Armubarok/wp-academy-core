<?php
/**
 * WpLessonRepository Integration Test.
 *
 * @package WPAcademy\Tests\Integration\Repository
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Repository;

use WP_UnitTestCase;
use WPAcademy\Infrastructure\Lesson\WpLessonRepository;
use WPAcademy\Infrastructure\Course\WpCourseRepository;
use WPAcademy\Domain\Lesson\Lesson;
use WPAcademy\Domain\Course\Course;

class WpLessonRepositoryIntegrationTest extends WP_UnitTestCase
{
    private WpLessonRepository $repository;
    private WpCourseRepository $courseRepository;

    public function setUp(): void
    {
        parent::setUp();
        $this->courseRepository = new WpCourseRepository();
        $this->repository = new WpLessonRepository($this->courseRepository);
    }

    public function testCreatePersistsToDatabase()
    {
        $courseId = $this->factory->post->create(['post_type' => 'wp_academy_course', 'post_author' => 1]);
        
        $lesson = new Lesson(
            999999, // Fake ID
            $courseId,
            'Integration Test Lesson',
            'This is a lesson content',
            1 // author
        );

        $savedLesson = $this->repository->create($lesson);
        
        $this->assertGreaterThan(0, $savedLesson->getId());
        $this->assertNotSame(999999, $savedLesson->getId());

        // Verify physical row exists
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->posts} WHERE ID = %d", $savedLesson->getId()));
        $this->assertNotNull($row);
        $this->assertSame('wp_academy_lesson', $row->post_type);
        $this->assertSame('Integration Test Lesson', $row->post_title);

        $meta = get_post_meta($savedLesson->getId(), '_wp_academy_course_id', true);
        $this->assertEquals($courseId, $meta);
    }
    
    public function testFindByIdReturnsLesson()
    {
        $courseId = $this->factory->post->create(['post_type' => 'wp_academy_course', 'post_author' => 1]);
        $postId = $this->factory->post->create([
            'post_type' => 'wp_academy_lesson',
            'post_title' => 'Factory Lesson',
            'post_author' => 1,
            'post_content' => 'Factory Content'
        ]);
        
        update_post_meta($postId, '_wp_academy_course_id', $courseId);
        
        $lesson = $this->repository->findById($postId);
        
        $this->assertNotNull($lesson);
        $this->assertSame($postId, $lesson->getId());
        $this->assertSame('Factory Lesson', $lesson->getTitle());
        $this->assertSame($courseId, $lesson->getCourseId());
    }

    public function testFindByCourseIdReturnsLessons()
    {
        $courseId = $this->factory->post->create(['post_type' => 'wp_academy_course', 'post_author' => 1]);
        
        $postId1 = $this->factory->post->create(['post_type' => 'wp_academy_lesson', 'post_author' => 1]);
        update_post_meta($postId1, '_wp_academy_course_id', $courseId);
        
        $postId2 = $this->factory->post->create(['post_type' => 'wp_academy_lesson', 'post_author' => 1]);
        update_post_meta($postId2, '_wp_academy_course_id', $courseId);
        
        // Unrelated course lesson
        $otherCourseId = $this->factory->post->create(['post_type' => 'wp_academy_course', 'post_author' => 1]);
        $postId3 = $this->factory->post->create(['post_type' => 'wp_academy_lesson', 'post_author' => 1]);
        update_post_meta($postId3, '_wp_academy_course_id', $otherCourseId);
        
        $lessons = $this->repository->findByCourseId($courseId);
        
        $this->assertCount(2, $lessons);
        $ids = array_map(fn($l) => $l->getId(), $lessons);
        $this->assertContains($postId1, $ids);
        $this->assertContains($postId2, $ids);
        $this->assertNotContains($postId3, $ids);
    }

    public function testUpdateModifiesDatabase()
    {
        $courseId = $this->factory->post->create(['post_type' => 'wp_academy_course', 'post_author' => 1]);

        $postId = $this->factory->post->create([
            'post_type' => 'wp_academy_lesson',
            'post_title' => 'Old Title',
            'post_author' => 1
        ]);
        
        update_post_meta($postId, '_wp_academy_course_id', $courseId);
        
        $lesson = new Lesson(
            $postId,
            $courseId,
            'New Title',
            'New Content',
            2
        );
        
        $this->repository->update($lesson);
        
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->posts} WHERE ID = %d", $postId));
        
        $this->assertSame('New Title', $row->post_title);
        $this->assertSame('New Content', $row->post_content);
        $this->assertEquals(2, $row->post_author);
    }
}
