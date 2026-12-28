<?php
/**
 * Infrastructure Verification Test.
 *
 * @package WPAcademy\Tests\Integration
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration;

use WP_UnitTestCase;
use WP_REST_Request;

class InfrastructureVerificationTest extends WP_UnitTestCase
{
    public function test_wpdb_is_real()
    {
        global $wpdb;

        $this->assertInstanceOf(\wpdb::class, $wpdb);
        
        $result = $wpdb->get_var("SELECT 1");
        $this->assertEquals("1", $result);
    }

    public function test_wordpress_options_api_works()
    {
        $key = 'wp_academy_test_option_' . rand(1000, 9999);
        $value = 'test_value';

        $this->assertFalse(get_option($key));

        update_option($key, $value);

        $this->assertEquals($value, get_option($key));
    }

    public function test_wordpress_post_api_works()
    {
        $post_id = $this->factory->post->create(['post_title' => 'Test Post']);
        $this->assertGreaterThan(0, $post_id);

        $post = get_post($post_id);
        $this->assertEquals('Test Post', $post->post_title);

        update_post_meta($post_id, '_test_meta_key', 'meta_value');
        $this->assertEquals('meta_value', get_post_meta($post_id, '_test_meta_key', true));
    }

    public function test_authentication_context_works()
    {
        $user_id = $this->factory->user->create(['role' => 'administrator']);
        $this->assertGreaterThan(0, $user_id);

        wp_set_current_user($user_id);

        $this->assertTrue(current_user_can('manage_options'));

        // Reset user
        wp_set_current_user(0);
        $this->assertFalse(current_user_can('manage_options'));
    }

    public function test_rest_api_infrastructure_works()
    {
        $this->assertTrue(class_exists('WP_REST_Server'));
        $this->assertTrue(class_exists('WP_REST_Request'));
        $this->assertTrue(class_exists('WP_REST_Response'));

        global $wp_rest_server;
        if (empty($wp_rest_server)) {
            $wp_rest_server = new \WP_REST_Server();
        }

        $this->assertInstanceOf(\WP_REST_Server::class, $wp_rest_server);
        
        // Let's do a dummy registration to ensure the system allows it.
        add_action('rest_api_init', function() {
            register_rest_route('academy/v1', '/test-infrastructure', [
                'methods' => \WP_REST_Server::READABLE,
                'callback' => function() { return 'ok'; },
                'permission_callback' => '__return_true',
            ]);
        });
        
        do_action('rest_api_init');

        $routes = $wp_rest_server->get_routes();
        $this->assertArrayHasKey('/academy/v1/test-infrastructure', $routes);
    }
}
