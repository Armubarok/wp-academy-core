<?php
/**
 * WP Lesson Repository Test.
 *
 * @package WPAcademy\Tests\Unit\Infrastructure\Lesson
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Infrastructure\Lesson;

use PHPUnit\Framework\TestCase;
use WPAcademy\Infrastructure\Lesson\WpLessonRepository;
use WPAcademy\Domain\Course\CourseRepositoryInterface;
use WPAcademy\Domain\Course\Course;
use WPAcademy\Domain\Lesson\Lesson;

class WpLessonRepositoryTest extends TestCase
{
    private $courseRepoMock;
    private $repository;

    protected function setUp(): void
    {
        $this->courseRepoMock = $this->createMock(CourseRepositoryInterface::class);
        $this->repository = new WpLessonRepository($this->courseRepoMock);

        if (!function_exists('get_post')) {
            eval('
                function get_post($id) {
                    global $mock_get_post;
                    return $mock_get_post($id);
                }
            ');
        }
        if (!function_exists('get_post_meta')) {
            eval('
                function get_post_meta($post_id, $key, $single) {
                    global $mock_get_post_meta;
                    return $mock_get_post_meta($post_id, $key, $single);
                }
            ');
        }
    }

    public function testFindByIdReturnsLesson()
    {
        global $mock_get_post, $mock_get_post_meta;
        
        $mock_get_post = function($id) {
            return new \WP_Post([
                'ID' => 1,
                'post_type' => 'wp_academy_lesson',
                'post_status' => 'publish',
                'post_title' => 'Title',
                'post_content' => 'Content',
                'post_author' => '42'
            ]);
        };
        
        $GLOBALS['mock_wp_post_meta'][1] = [
            '_wp_academy_course_id' => ['10']
        ];

        $course = new Course(10, 'Course', 'Course content', 99, false);
        $this->courseRepoMock->expects($this->once())
            ->method('findById')
            ->with(10)
            ->willReturn($course);

        $lesson = $this->repository->findById(1);
        
        $this->assertNotNull($lesson);
        $this->assertEquals(1, $lesson->getId());
        $this->assertEquals(10, $lesson->getCourseId());
        $this->assertEquals(99, $lesson->getInstructorId()); // Inherited from Course
    }

    public function testFindByIdReturnsNullForWrongPostType()
    {
        global $mock_get_post;
        
        $mock_get_post = function($id) {
            return new \WP_Post([
                'ID' => 1,
                'post_type' => 'post', // wrong post type
                'post_status' => 'publish'
            ]);
        };

        $lesson = $this->repository->findById(1);
        $this->assertNull($lesson);
    }

    public function testFindByIdsReturnsLessons()
    {
        global $mock_get_posts, $mock_get_post_meta;

        if (!function_exists('get_posts')) {
            eval('
                function get_posts($args) {
                    global $mock_get_posts;
                    return $mock_get_posts($args);
                }
            ');
        }

        $mock_get_posts = function($args) {
            $post1 = new \WP_Post([
                'ID' => 1,
                'post_type' => 'wp_academy_lesson',
                'post_status' => 'publish',
                'post_title' => 'Title 1',
                'post_content' => 'Content',
                'post_author' => '42'
            ]);
            $post2 = new \WP_Post([
                'ID' => 2,
                'post_type' => 'wp_academy_lesson',
                'post_status' => 'publish',
                'post_title' => 'Title 2',
                'post_content' => 'Content',
                'post_author' => '42'
            ]);
            return [$post1, $post2];
        };
        
        $GLOBALS['mock_wp_post_meta'][1] = [
            '_wp_academy_course_id' => ['10']
        ];
        $GLOBALS['mock_wp_post_meta'][2] = [
            '_wp_academy_course_id' => ['10']
        ];

        $course = new Course(10, 'Course', 'Course content', 99, false);
        
        // Due to preloading, findByIds is called on courseRepo, then findById in mapPostToLesson
        $this->courseRepoMock->expects($this->once())
            ->method('findByIds')
            ->with([10]);
            
        $this->courseRepoMock->expects($this->exactly(2))
            ->method('findById')
            ->with(10)
            ->willReturn($course);

        $lessons = $this->repository->findByIds([1, 2]);
        
        $this->assertCount(2, $lessons);
        $this->assertEquals(1, $lessons[0]->getId());
        $this->assertEquals(2, $lessons[1]->getId());
        $this->assertEquals(99, $lessons[0]->getInstructorId());
    }
}
