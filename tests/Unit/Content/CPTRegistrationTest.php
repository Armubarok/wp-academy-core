<?php
/**
 * CPT Registration Test.
 *
 * @package WPAcademy\Tests\Unit\Content
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Content;

use PHPUnit\Framework\TestCase;
use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;

class CPTRegistrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Mock register_post_type and __
        if (!function_exists('register_post_type')) {
            eval('function register_post_type($slug, $args) { global $registeredCPTs; $registeredCPTs[$slug] = $args; }');
            eval('function __($text, $domain) { return $text; }');
        }
        
        $registeredCPTs = [];
    }

    public function testCourseCPTRegistration()
    {
        $GLOBALS['mock_registered_post_types'] = [];
        $cpt = new CoursePostType();
        $cpt->register();

        $this->assertArrayHasKey('wp_academy_course', $GLOBALS['mock_registered_post_types']);
        
        $args = $GLOBALS['mock_registered_post_types']['wp_academy_course'];
        $this->assertEquals('Courses', $args['labels']['name']);
        $this->assertEquals('Course', $args['labels']['singular_name']);
        $this->assertTrue($args['public']);
        $this->assertTrue($args['has_archive']);
        $this->assertEquals('wp-academy-dashboard', $args['show_in_menu']);
        $this->assertEquals(['title', 'editor', 'author', 'thumbnail', 'revisions'], $args['supports']);
    }

    /**
     * Test the lesson CPT registration logic.
     */
    public function testLessonCPTRegistration()
    {
        $GLOBALS['mock_registered_post_types'] = [];
        $cpt = new LessonPostType();
        $cpt->register();

        $this->assertArrayHasKey('wp_academy_lesson', $GLOBALS['mock_registered_post_types']);
        
        $args = $GLOBALS['mock_registered_post_types']['wp_academy_lesson'];
        $this->assertEquals('Lessons', $args['labels']['name']);
        $this->assertEquals('Lesson', $args['labels']['singular_name']);
        $this->assertTrue($args['public']);
        $this->assertEquals('wp-academy-dashboard', $args['show_in_menu']);
        $this->assertEquals(['title', 'editor', 'author', 'thumbnail', 'revisions'], $args['supports']);
    }
}
