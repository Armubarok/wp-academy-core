<?php
/**
 * Course Metabox Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Admin;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Admin\CourseMetabox;
use WPAcademy\Application\Admin\InstructorAuthorization;

class CourseMetaboxTest extends TestCase
{
    private $authorizationMock;
    private $courseMetabox;

    protected function setUp(): void
    {
        $this->authorizationMock = $this->createMock(InstructorAuthorization::class);
        $this->courseMetabox = new CourseMetabox($this->authorizationMock);

        // Reset superglobals
        $_POST = [];
        $_GET = [];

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

        if (!function_exists('sanitize_textarea_field')) {
            eval('
                function sanitize_textarea_field($str) {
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

        if (!function_exists('wp_unslash')) {
            eval('
                function wp_unslash($str) {
                    return $str;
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
        global $mock_update_post_meta_calls;
        $_POST = [];
        
        $post = new \WP_Post(); $post->ID = 1;
        $this->courseMetabox->savePost(1, $post);
        
        $this->assertEmpty($mock_update_post_meta_calls);
    }

    public function testSavePostFailsIfInvalidNonce()
    {
        global $mock_update_post_meta_calls, $mock_wp_verify_nonce_result;
        $_POST['wp_academy_course_nonce'] = 'badnonce';
        $mock_wp_verify_nonce_result = false;
        
        $post = new \WP_Post(); $post->ID = 1;
        $this->courseMetabox->savePost(1, $post);
        
        $this->assertEmpty($mock_update_post_meta_calls);
    }

    public function testSavePostFailsIfRevision()
    {
        global $mock_update_post_meta_calls, $mock_wp_is_post_revision_result, $mock_wp_verify_nonce_result;
        $_POST['wp_academy_course_nonce'] = 'goodnonce';
        $mock_wp_verify_nonce_result = true;
        $mock_wp_is_post_revision_result = true;
        
        $post = new \WP_Post(); $post->ID = 1;
        $this->courseMetabox->savePost(1, $post);
        
        $this->assertEmpty($mock_update_post_meta_calls);
    }

    public function testSavePostFailsIfNoCapability()
    {
        global $mock_update_post_meta_calls, $mock_current_user_can_result, $mock_wp_verify_nonce_result;
        $_POST['wp_academy_course_nonce'] = 'goodnonce';
        $mock_wp_verify_nonce_result = true;
        $mock_current_user_can_result = false;
        
        $post = new \WP_Post(); $post->ID = 1;
        $this->courseMetabox->savePost(1, $post);
        
        $this->assertEmpty($GLOBALS['mock_wp_post_meta'] ?? []);
    }

    public function testSavePostFailsIfUnauthorizedOwnership()
    {
        global $mock_wp_verify_nonce_result, $mock_current_user_can_result;
        $_POST['wp_academy_course_nonce'] = 'goodnonce';
        $mock_wp_verify_nonce_result = true;
        $mock_current_user_can_result = true;

        $this->authorizationMock->expects($this->once())
            ->method('authorize')
            ->willThrowException(new \Exception("Not authorized"));
            
        $post = new \WP_Post(); $post->ID = 1;
        $this->courseMetabox->savePost(1, $post);
        
        $this->assertEmpty($GLOBALS['mock_wp_post_meta'] ?? []);
    }

    public function testSavePostPersistsEnabledState()
    {
        global $mock_wp_verify_nonce_result, $mock_current_user_can_result;
        $_POST['wp_academy_course_nonce'] = 'goodnonce';
        $_POST['wp_academy_certificate_enabled'] = '1';
        $mock_wp_verify_nonce_result = true;
        $mock_current_user_can_result = true;

        $this->authorizationMock->expects($this->once())
            ->method('authorize');
            
        $post = new \WP_Post(); $post->ID = 1;
        $this->courseMetabox->savePost(1, $post);
        
        $this->assertEquals('1', get_post_meta(1, '_wp_academy_certificate_enabled', true));
    }

    public function testSavePostPersistsDisabledState()
    {
        global $mock_wp_verify_nonce_result, $mock_current_user_can_result;
        $_POST['wp_academy_course_nonce'] = 'goodnonce';
        // Omitting 'wp_academy_certificate_enabled' simulates an unchecked checkbox
        $mock_wp_verify_nonce_result = true;
        $mock_current_user_can_result = true;

        $this->authorizationMock->expects($this->once())
            ->method('authorize');

        $post = new \WP_Post(); $post->ID = 1;
        $this->courseMetabox->savePost(1, $post);
        
        $this->assertEquals('0', get_post_meta(1, '_wp_academy_certificate_enabled', true));
    }

    public function testSavePostPersistsPricingFree()
    {
        global $mock_wp_verify_nonce_result, $mock_current_user_can_result;
        $_POST['wp_academy_course_nonce'] = 'goodnonce';
        $_POST['wp_academy_pricing_mode'] = 'free';
        $_POST['wp_academy_price'] = '0';
        $mock_wp_verify_nonce_result = true;
        $mock_current_user_can_result = true;

        $post = new \WP_Post(); $post->ID = 1;
        $this->courseMetabox->savePost(1, $post);

        $this->assertEquals('free', get_post_meta(1, '_wp_academy_pricing_mode', true));
        $this->assertEquals(0.0, get_post_meta(1, '_wp_academy_price', true));
    }

    public function testSavePostPersistsPricingPaidAndPrice()
    {
        global $mock_wp_verify_nonce_result, $mock_current_user_can_result;
        $_POST['wp_academy_course_nonce'] = 'goodnonce';
        $_POST['wp_academy_pricing_mode'] = 'paid';
        $_POST['wp_academy_price'] = '99.50';
        $mock_wp_verify_nonce_result = true;
        $mock_current_user_can_result = true;

        $post = new \WP_Post(); $post->ID = 1;
        $this->courseMetabox->savePost(1, $post);

        $this->assertEquals('paid', get_post_meta(1, '_wp_academy_pricing_mode', true));
        $this->assertEquals(99.5, get_post_meta(1, '_wp_academy_price', true));
    }

    public function testSavePostManagesSectionsWhenServiceProvided()
    {
        global $mock_wp_verify_nonce_result, $mock_current_user_can_result;
        $sectionServiceMock = $this->createMock(\WPAcademy\Application\Section\SectionService::class);
        $metaboxWithSections = new CourseMetabox($this->authorizationMock, $sectionServiceMock);

        $_POST['wp_academy_course_nonce'] = 'goodnonce';
        $mock_wp_verify_nonce_result = true;
        $mock_current_user_can_result = true;

        // New section
        $_POST['wp_academy_new_section_title'] = 'Getting Started';
        $_POST['wp_academy_new_section_desc'] = 'Intro section';
        $_POST['wp_academy_new_section_sort'] = '1';

        // Update section 5
        $_POST['wp_academy_section_ids'] = ['5'];
        $_POST['wp_academy_section_title'] = [5 => 'Updated Title'];
        $_POST['wp_academy_section_desc'] = [5 => 'Updated Desc'];
        $_POST['wp_academy_section_sort'] = [5 => '2'];

        // Delete section 9
        $_POST['wp_academy_delete_sections'] = ['9'];

        $existingSec5 = new \WPAcademy\Domain\Section\Section(1, 'Old Title', 'Old Desc', 1, null, null, 5);
        $existingSec9 = new \WPAcademy\Domain\Section\Section(1, 'To Delete', 'Desc', 2, null, null, 9);

        $sectionServiceMock->expects($this->exactly(2))
            ->method('getSection')
            ->willReturnMap([
                [5, $existingSec5],
                [9, $existingSec9],
            ]);

        $sectionServiceMock->expects($this->once())
            ->method('createSection')
            ->with(1, 'Getting Started', 'Intro section', 1);

        $sectionServiceMock->expects($this->once())
            ->method('updateSection')
            ->with(5, 'Updated Title', 'Updated Desc', 2);

        $sectionServiceMock->expects($this->once())
            ->method('deleteSection')
            ->with(9);

        $post = new \WP_Post(); $post->ID = 1;
        $metaboxWithSections->savePost(1, $post);
    }
}
