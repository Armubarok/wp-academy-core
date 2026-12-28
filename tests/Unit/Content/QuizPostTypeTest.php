<?php
/**
 * Quiz CPT Test.
 *
 * @package WPAcademy\Tests\Unit\Content
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Content;

use PHPUnit\Framework\TestCase;
use WPAcademy\Content\QuizPostType;

class QuizPostTypeTest extends TestCase
{
    protected function setUp(): void
    {
        // Define register_post_type stub if not running in WordPress context
        if (!function_exists('register_post_type')) {
            eval('function register_post_type($post_type, $args) { global $mock_registered_post_types; $mock_registered_post_types[$post_type] = $args; }');
        }
    }

    public function testPostTypeRegistration()
    {
        $GLOBALS['mock_registered_post_types'] = [];
        $cpt = new QuizPostType();
        $cpt->register();

        $this->assertArrayHasKey('wp_academy_quiz', $GLOBALS['mock_registered_post_types']);
        
        $args = $GLOBALS['mock_registered_post_types']['wp_academy_quiz'];
        $this->assertEquals('Quizzes', $args['labels']['name']);
        $this->assertEquals('Quiz', $args['labels']['singular_name']);
        $this->assertTrue($args['public']);
        $this->assertEquals('wp-academy-dashboard', $args['show_in_menu']);
        $this->assertEquals(['title', 'editor', 'author', 'thumbnail', 'revisions'], $args['supports']);
        
        $this->assertTrue($args['publicly_queryable']);
        $this->assertTrue($args['show_ui']);
        
        $this->assertContains('title', $args['supports']);
        $this->assertContains('editor', $args['supports']);
        $this->assertContains('author', $args['supports']);
        $this->assertContains('thumbnail', $args['supports']);
        $this->assertContains('revisions', $args['supports']);
        
        $this->assertFalse($args['hierarchical']);
    }
}
