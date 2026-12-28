<?php
/**
 * WP Quiz Repository Test.
 *
 * @package WPAcademy\Tests\Unit\Infrastructure\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Infrastructure\Quiz;

use PHPUnit\Framework\TestCase;
use WPAcademy\Infrastructure\Quiz\WpQuizRepository;
use WPAcademy\Domain\Quiz\Quiz;

class WpQuizRepositoryTest extends TestCase
{
    private $repository;

    protected function setUp(): void
    {
        $this->repository = new WpQuizRepository();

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

    public function testFindByIdReturnsQuiz()
    {
        global $mock_get_post, $mock_get_post_meta;
        
        $mock_get_post = function($id) {
            $post = new \WP_Post();
            $post->ID = 1;
            $post->post_type = 'wp_academy_quiz';
            $post->post_status = 'publish';
            return $post;
        };
        
        $GLOBALS['mock_wp_post_meta'][1] = [
            '_wp_academy_pass_percentage' => ['80'],
            '_wp_academy_attempt_limit' => ['3'],
            '_wp_academy_sort_order' => ['1'],
            '_wp_academy_section_id' => ['10']
        ];

        $quiz = $this->repository->findById(1);
        
        $this->assertNotNull($quiz);
        $this->assertEquals(1, $quiz->getId());
        $this->assertEquals(10, $quiz->getSectionId());
        $this->assertEquals(80, $quiz->getPassPercentage());
    }

    public function testFindByIdReturnsNullForWrongPostType()
    {
        global $mock_get_post;
        
        $mock_get_post = function($id) {
            return (object)[
                'ID' => 1,
                'post_type' => 'post', // wrong post type
                'post_status' => 'publish'
            ];
        };

        $quiz = $this->repository->findById(1);
        $this->assertNull($quiz);
    }
}
