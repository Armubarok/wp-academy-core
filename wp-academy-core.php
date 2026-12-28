<?php
/**
 * WP Academy Core
 *
 * A modular Learning Management System plugin for WordPress.
 *
 * @package           WPAcademy
 * @author            WP Academy
 * @copyright         2026 WP Academy
 * @license           GPL-2.0-or-later
 *
 * @wordpress-plugin
 * Plugin Name:       WP Academy Core
 * Plugin URI:        https://wpacademy.dev
 * Description:       A modular Learning Management System for WordPress. Create courses with flexible lesson pricing: free or paid, individually or as a complete course.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            WP Academy
 * Author URI:        https://wpacademy.dev
 * Text Domain:       wp-academy-core
 * Domain Path:       /languages
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

declare(strict_types=1);

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Plugin version.
 *
 * @var string
 */
define( 'WP_ACADEMY_CORE_VERSION', '0.1.0' );

/**
 * Absolute path to the main plugin file.
 *
 * @var string
 */
define( 'WP_ACADEMY_CORE_FILE', __FILE__ );

/**
 * Absolute path to the plugin directory (with trailing slash).
 *
 * @var string
 */
define( 'WP_ACADEMY_CORE_DIR', plugin_dir_path( __FILE__ ) );

/**
 * URL to the plugin directory (with trailing slash).
 *
 * @var string
 */
define( 'WP_ACADEMY_CORE_URL', plugin_dir_url( __FILE__ ) );

/*
 * Load Composer autoloader.
 *
 * The autoloader is required for PSR-4 class loading.
 * If it is missing, the plugin cannot function and an admin notice is shown.
 */
$wp_academy_core_autoloader = WP_ACADEMY_CORE_DIR . 'vendor/autoload.php';

if ( ! file_exists( $wp_academy_core_autoloader ) ) {
    add_action( 'admin_notices', static function () {
        printf(
            '<div class="notice notice-error"><p>%s</p></div>',
            esc_html__(
                'WP Academy Core: Composer autoloader not found. Please run "composer install" in the plugin directory.',
                'wp-academy-core'
            )
        );
    } );
    return;
}

require_once $wp_academy_core_autoloader;

/*
 * Register plugin lifecycle hooks.
 *
 * Activation: bootstraps migration infrastructure, runs pending migrations.
 * Deactivation: performs minimal non-destructive cleanup.
 */
register_activation_hook( __FILE__, [ \WPAcademy\Core\Activator::class, 'activate' ] );
register_deactivation_hook( __FILE__, [ \WPAcademy\Core\Deactivator::class, 'deactivate' ] );

/**
 * Get the WP Academy Core plugin instance.
 *
 * Convenience accessor for WordPress hook callbacks.
 * Creates the Plugin instance on first call and returns it on subsequent calls.
 *
 * The Plugin class itself has no singleton behavior — no getInstance() method,
 * no static instance property. This function simply caches the instance
 * in a function-scoped static variable for retrieval convenience.
 *
 * @return \WPAcademy\Core\Plugin The plugin instance.
 */
function wp_academy_core(): \WPAcademy\Core\Plugin
{
    static $instance = null;

    if ( null === $instance ) {
        $instance = new \WPAcademy\Core\Plugin(
            WP_ACADEMY_CORE_VERSION,
            WP_ACADEMY_CORE_FILE
        );
    }

    return $instance;
}

/*
 * Initialize the plugin on `plugins_loaded`.
 *
 * Using `plugins_loaded` ensures WordPress core and other plugins
 * are fully loaded before WP Academy Core initializes its hooks.
 */
add_action( 'plugins_loaded', static function () {
    wp_academy_core()->init();
} );
