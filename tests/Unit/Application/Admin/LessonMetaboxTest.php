<?php
/**
 * Lesson Metabox Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Admin;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Admin\LessonMetabox;
use WPAcademy\Application\Admin\InstructorAuthorization;
use WPAcademy\Domain\Course\CourseRepositoryInterface;

class LessonMetaboxTest extends TestCase
{
    private $authorizationMock;
    private $courseRepositoryMock;
    private $lessonMetabox;

    protected function setUp(): void
    {
        $this->authorizationMock = $this->createMock(InstructorAuthorization::class);
        $this->courseRepositoryMock = $this->createMock(CourseRepositoryInterface::class);
        
        $this->lessonMetabox = new LessonMetabox($this->authorizationMock, $this->courseRepositoryMock);

        // Reset superglobals
        $_POST = [];

        // Mock WordPress functions if not exist
        if (!function_exists('wp_verify_nonce')) {
            eval('
                function wp_verify_nonce($nonce, $action) {
                    global $mock_wp_verify_nonce_result;
                    return $mock_wp_verify_nonce_result ?? true;
                }
            ');
        }

        if (!function_exists('wp_is_post_revision')) {
            eval('
                function wp_is_post_revision($post_id) {
                    global $mock_wp_is_post_revision_result;
                    return $mock_wp_is_post_revision_result ?? false;
                }
            ');
        }

        if (!function_exists('current_user_can')) {
            eval('
                function current_user_can($cap) {
                    global $mock_current_user_can_result;
                    return $mock_current_user_can_result ?? true;
                }
            ');
        }

        if (!function_exists('sanitize_text_field')) {
            eval('
                function sanitize_text_field($str) {
                    return $str;
                }
            ');
        }

        if (!function_exists('wp_unslash')) {
            eval('
                function wp_unslash($str) {
                    return $str;
                }
            ');
        }

        if (!function_exists('absint')) {
            eval('
                function absint($num) {
                    return abs((int) $num);
                }
            ');
        }

        if (!function_exists('update_post_meta')) {
            eval('
                function update_post_meta($post_id, $key, $val) {
                    global $mock_update_post_meta_calls;
                    $mock_update_post_meta_calls[] = [$post_id, $key, $val];
                }
            ');
        }
        
        global $mock_update_post_meta_calls;
        $mock_update_post_meta_calls = [];
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['mock_wp_is_post_revision_result']);
        unset($GLOBALS['mock_wp_verify_nonce_result']);
        unset($GLOBALS['mock_current_user_can_result']);
        unset($GLOBALS['mock_update_post_meta_calls']);
        unset($GLOBALS['mock_wp_post_meta']);
        parent::tearDown();
    }

    public function testSavePostFailsIfMissingNonce()
    {
        $_POST = [];
        $post = new \WP_Post(); $post->ID = 1;
        $this->lessonMetabox->savePost(1, $post);
        
        $this->assertEmpty($GLOBALS['mock_wp_post_meta'] ?? []);
    }

    public function testSavePostFailsIfInvalidNonce()
    {
        global $mock_wp_verify_nonce_result;
        $_POST['wp_academy_lesson_nonce'] = 'badnonce';
        $mock_wp_verify_nonce_result = false;
        
        $post = new \WP_Post(); $post->ID = 1;
        $this->lessonMetabox->savePost(1, $post);
        
        $this->assertEmpty($GLOBALS['mock_wp_post_meta'] ?? []);
    }

    public function testSavePostFailsIfRevision()
    {
        global $mock_wp_is_post_revision_result, $mock_wp_verify_nonce_result;
        $_POST['wp_academy_lesson_nonce'] = 'goodnonce';
        $mock_wp_verify_nonce_result = true;
        $mock_wp_is_post_revision_result = true;
        
        $post = new \WP_Post(); $post->ID = 1;
        $this->lessonMetabox->savePost(1, $post);
        
        $this->assertEmpty($GLOBALS['mock_wp_post_meta'] ?? []);
    }

    public function testSavePostFailsIfNoCapability()
    {
        global $mock_current_user_can_result, $mock_wp_verify_nonce_result;
        $_POST['wp_academy_lesson_nonce'] = 'goodnonce';
        $mock_wp_verify_nonce_result = true;
        $mock_current_user_can_result = false;
        
        $post = new \WP_Post(); $post->ID = 1;
        $this->lessonMetabox->savePost(1, $post);
        
        $this->assertEmpty($GLOBALS['mock_wp_post_meta'] ?? []);
    }

    public function testSavePostFailsIfCourseUnauthorized()
    {
        global $mock_wp_verify_nonce_result, $mock_current_user_can_result;
        $_POST['wp_academy_lesson_nonce'] = 'goodnonce';
        $_POST['wp_academy_course_id'] = '10';
        $mock_wp_verify_nonce_result = true;
        $mock_current_user_can_result = true;

        $this->authorizationMock->expects($this->once())
            ->method('authorize')
            ->willThrowException(new \Exception("Not authorized for this course"));
            
        $post = new \WP_Post(); $post->ID = 1;
        $this->lessonMetabox->savePost(1, $post);
        
        $this->assertEmpty($GLOBALS['mock_wp_post_meta'] ?? []);
    }

    public function testSavePostPersistsValidCourseAssociation()
    {
        global $mock_wp_verify_nonce_result, $mock_current_user_can_result;
        $_POST['wp_academy_lesson_nonce'] = 'goodnonce';
        $_POST['wp_academy_course_id'] = '10';
        $mock_wp_verify_nonce_result = true;
        $mock_current_user_can_result = true;

        $this->authorizationMock->expects($this->once())
            ->method('authorize');
            
        $post = new \WP_Post(); $post->ID = 1;
        $this->lessonMetabox->savePost(1, $post);
        
        $this->assertEquals('10', get_post_meta(1, '_wp_academy_course_id', true));
    }

    public function testSavePostPersistsSectionIdAndSortOrder()
    {
        global $mock_wp_verify_nonce_result, $mock_current_user_can_result;
        $_POST['wp_academy_lesson_nonce'] = 'goodnonce';
        $_POST['wp_academy_course_id'] = '10';
        $_POST['wp_academy_section_id'] = '25';
        $_POST['wp_academy_sort_order'] = '3';
        $mock_wp_verify_nonce_result = true;
        $mock_current_user_can_result = true;

        $post = new \WP_Post(); $post->ID = 1;
        $this->lessonMetabox->savePost(1, $post);

        $this->assertEquals(25, get_post_meta(1, '_wp_academy_section_id', true));
        $this->assertEquals(3, get_post_meta(1, '_wp_academy_sort_order', true));
    }

    public function testSavePostPersistsPricingSettings()
    {
        global $mock_wp_verify_nonce_result, $mock_current_user_can_result;
        $_POST['wp_academy_lesson_nonce'] = 'goodnonce';
        $_POST['wp_academy_course_id'] = '10';
        $_POST['wp_academy_pricing_mode'] = 'paid';
        $_POST['wp_academy_price'] = '19.99';
        $mock_wp_verify_nonce_result = true;
        $mock_current_user_can_result = true;

        $post = new \WP_Post(); $post->ID = 1;
        $this->lessonMetabox->savePost(1, $post);

        $this->assertEquals('paid', get_post_meta(1, '_wp_academy_pricing_mode', true));
        $this->assertEquals(19.99, get_post_meta(1, '_wp_academy_price', true));
    }
}
