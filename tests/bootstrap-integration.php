<?php
/**
 * PHPUnit bootstrap file for Integration Tests.
 */

// Load Composer autoload
require_once dirname(__DIR__) . '/vendor/autoload.php';

// First, specify the path to the WordPress core
define( 'WP_CORE_DIR', dirname( __DIR__ ) . '/.wp-core' );

$_tests_dir = dirname(__DIR__) . '/vendor/wp-phpunit/wp-phpunit';

if ( ! file_exists( $_tests_dir . '/includes/functions.php' ) ) {
    echo "Could not find $_tests_dir/includes/functions.php, have you run composer require --dev wp-phpunit/wp-phpunit ?\n";
    exit( 1 );
}

// Require WP Test Config
define( 'WP_TESTS_CONFIG_FILE_PATH', dirname(__DIR__) . '/wp-tests-config.php' );
require_once WP_TESTS_CONFIG_FILE_PATH;

// Give access to tests_add_filter() function.
require_once $_tests_dir . '/includes/functions.php';

// Polyfills for PHPUnit
define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills/phpunitpolyfills-autoload.php' );

/**
 * Manually load the plugin being tested.
 */
function _manually_load_plugin() {
    // Load WooCommerce first
    require dirname( dirname( __FILE__ ) ) . '/.wp-core/wp-content/plugins/woocommerce/woocommerce.php';
    
    // Load WP Academy Core
    require dirname( dirname( __FILE__ ) ) . '/wp-academy-core.php';
}
tests_add_filter( 'muplugins_loaded', '_manually_load_plugin' );

// Start up the WP testing environment.
require $_tests_dir . '/includes/bootstrap.php';
