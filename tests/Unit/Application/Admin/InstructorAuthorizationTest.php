<?php
/**
 * Instructor Authorization Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Admin;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Admin\InstructorAuthorization;

class InstructorAuthorizationTest extends TestCase
{
    private $authorization;

    protected function setUp(): void
    {
        $this->authorization = new InstructorAuthorization();

        $GLOBALS['mock_get_post'] = null;
        $GLOBALS['mock_current_user_id'] = null;
        $GLOBALS['mock_current_user_can'] = null;
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['mock_get_post']);
        unset($GLOBALS['mock_current_user_id']);
        unset($GLOBALS['mock_current_user_can']);
        parent::tearDown();
    }
                function esc_html__($msg, $domain) {
                    return $msg;
                }

    public function testMissingCourseFailsSecurely()
    {
        $GLOBALS['mock_get_post'] = function($id) { return null; };
        
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("wp_die called: Invalid resource.");
        $this->authorization->authorize(1, 'wp_academy_course');
    }

    public function testWrongPostTypeFailsSecurely()
    {
        $GLOBALS['mock_get_post'] = function($id) { 
            return (object)[
                'post_type' => 'post',
                'post_author' => 42
            ]; 
        };
        
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("wp_die called: Invalid resource.");
        $this->authorization->authorize(1, 'wp_academy_course');
    }

    public function testInstructorCanAccessOwnCourse()
    {
        $GLOBALS['mock_get_post'] = function($id) { 
            return (object)[
                'post_type' => 'wp_academy_course',
                'post_author' => 42
            ]; 
        };
        $GLOBALS['mock_get_current_user_id'] = 42;
        $GLOBALS['mock_current_user_can'] = false; // return false for cap

        // Should not throw
        $this->authorization->authorize(1, 'wp_academy_course');
        $this->assertTrue(true);
    }

    public function testInstructorCannotAccessAnotherInstructorsCourse()
    {
        $GLOBALS['mock_get_post'] = function($id) { 
            return (object)[
                'post_type' => 'wp_academy_course',
                'post_author' => 42
            ]; 
        };
        $GLOBALS['mock_get_current_user_id'] = 99;
        $GLOBALS['mock_current_user_can'] = false; // not admin

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("wp_die called: You are not allowed to access this resource.");
        $this->authorization->authorize(1, 'wp_academy_course');
    }

    public function testAdministratorCanAccessAnotherInstructorsCourse()
    {
        $GLOBALS['mock_get_post'] = function($id) { 
            return (object)[
                'post_type' => 'wp_academy_course',
                'post_author' => 42
            ]; 
        };
        $GLOBALS['mock_get_current_user_id'] = 99;
        $GLOBALS['mock_current_user_can'] = true; // is admin (has capability)

        // Should not throw because admin override is true
        $this->authorization->authorize(1, 'wp_academy_course');
        $this->assertTrue(true);
    }
}
