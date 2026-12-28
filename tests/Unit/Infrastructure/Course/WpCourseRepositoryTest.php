<?php
/**
 * WP Course Repository Test.
 *
 * @package WPAcademy\Tests\Unit\Infrastructure\Course
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Infrastructure\Course;

use PHPUnit\Framework\TestCase;
use WPAcademy\Infrastructure\Course\WpCourseRepository;
use WPAcademy\Domain\Course\Course;

class WpCourseRepositoryTest extends TestCase
{
    private $repository;

    protected function setUp(): void
    {
        $this->repository = new WpCourseRepository();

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

    public function testFindByIdReturnsCourse()
    {
        global $mock_get_post, $mock_get_post_meta;
        
        $mock_get_post = function($id) {
            return new \WP_Post([
                'ID' => 1,
                'post_type' => 'wp_academy_course',
                'post_status' => 'publish',
                'post_title' => 'Title',
                'post_content' => 'Content',
                'post_author' => '42'
            ]);
        };
        
        $GLOBALS['mock_wp_post_meta'][1] = [
            '_wp_academy_certificate_enabled' => ['1'],
            '_wp_academy_prerequisite_enabled' => ['1'],
            '_wp_academy_prerequisite_course_id' => ['2']
        ];

        $course = $this->repository->findById(1);
        
        $this->assertNotNull($course);
        $this->assertEquals(1, $course->getId());
        $this->assertTrue($course->isCertificateEnabled());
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

        $course = $this->repository->findById(1);
        $this->assertNull($course);
    }

    public function testFindByIdsReturnsCourses()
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
                'post_type' => 'wp_academy_course',
                'post_status' => 'publish',
                'post_title' => 'Title 1',
                'post_content' => 'Content',
                'post_author' => '42'
            ]);
            $post2 = new \WP_Post([
                'ID' => 2,
                'post_type' => 'wp_academy_course',
                'post_status' => 'publish',
                'post_title' => 'Title 2',
                'post_content' => 'Content',
                'post_author' => '42'
            ]);
            return [$post1, $post2];
        };
        
        $mock_get_post_meta = function($post_id, $key, $single) {
            return '1';
        };

        $courses = $this->repository->findByIds([1, 2]);
        
        $this->assertCount(2, $courses);
        $this->assertEquals(1, $courses[0]->getId());
        $this->assertEquals(2, $courses[1]->getId());
    }
}
