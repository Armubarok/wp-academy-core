<?php
/**
 * PHPUnit Bootstrap.
 *
 * Sets up the test environment for WP Academy Core unit tests.
 * Loads Composer autoloader and defines WordPress function/class stubs
 * needed for unit testing without a full WordPress installation.
 *
 * @package WPAcademy\Tests
 */

declare(strict_types=1);

echo "BOOTSTRAP LOADED!\n";

// Load Composer autoloader.
require_once dirname(__DIR__) . '/vendor/autoload.php';

/*
 * --------------------------------------------------------------------------
 * WordPress function stubs.
 * --------------------------------------------------------------------------
 *
 * Minimal implementations of WordPress functions used by plugin classes.
 * These allow unit tests to run without a full WordPress environment.
 * Integration tests (future) will use the WordPress test suite instead.
 */

if ( ! function_exists('plugin_dir_path') ) {
    /**
     * Get the filesystem directory path (with trailing slash) for the file passed in.
     *
     * @param string $file A file path.
     * @return string The directory path with trailing slash.
     */
    function plugin_dir_path(string $file): string
    {
        return trailingslashit(dirname($file));
    }
}

if ( ! function_exists('plugin_dir_url') ) {
    /**
     * Get the URL directory path (with trailing slash) for the file passed in.
     *
     * @param string $file A file path.
     * @return string The URL path with trailing slash.
     */
    function plugin_dir_url(string $file): string
    {
        return 'http://example.com/wp-content/plugins/' . basename(dirname($file)) . '/';
    }
}

if ( ! function_exists('trailingslashit') ) {
    /**
     * Appends a trailing slash to a string.
     *
     * @param string $value Value to which trailing slash will be added.
     * @return string String with trailing slash added.
     */
    function trailingslashit(string $value): string
    {
        return rtrim($value, '/\\') . '/';
    }
}

if ( ! function_exists('current_time') ) {
    /**
     * Retrieves the current time based on specified type.
     *
     * @param string $type Type of time to retrieve. 'mysql' for Y-m-d H:i:s format.
     * @param bool   $gmt  Whether to use GMT timezone. Default false.
     * @return string The current time string.
     */
    function current_time(string $type, bool $gmt = false): string
    {
        return gmdate('Y-m-d H:i:s');
    }
}

if ( ! function_exists('update_option') ) {
    /**
     * Updates the value of an option.
     *
     * @param string $option   Name of the option to update.
     * @param mixed  $value    Option value.
     * @param mixed  $autoload Whether to load the option on WordPress startup.
     * @return bool True (stub always succeeds).
     */
    function update_option(string $option, $value, $autoload = null): bool
    {
        if (isset($GLOBALS['mock_wp_options']) && is_array($GLOBALS['mock_wp_options'])) {
            $GLOBALS['mock_wp_options'][$option] = $value;
        }
        return true;
    }
}

if ( ! function_exists('get_option') ) {
    /**
     * Retrieves an option value based on option name.
     *
     * @param string $option  Name of the option to retrieve.
     * @param mixed  $default Default value to return if the option does not exist.
     * @return mixed The option value or default.
     */
    function get_option(string $option, $default = false)
    {
        if (isset($GLOBALS['mock_wp_options']) && array_key_exists($option, $GLOBALS['mock_wp_options'])) {
            return $GLOBALS['mock_wp_options'][$option];
        }
        return $default;
    }
}

if ( ! function_exists('add_option') ) {
    function add_option(string $option, $value, string $deprecated = '', $autoload = 'yes'): bool
    {
        if (isset($GLOBALS['mock_wp_options']) && is_array($GLOBALS['mock_wp_options'])) {
            $GLOBALS['mock_wp_options'][$option] = $value;
        }
        return true;
    }
}

if ( ! function_exists('delete_transient') ) {
    /**
     * Deletes a transient.
     *
     * @param string $transient Transient name.
     * @return bool True (stub always succeeds).
     */
    function delete_transient(string $transient): bool
    {
        return true;
    }
}

if ( ! function_exists('set_transient') ) {
    /**
     * Sets/updates the value of a transient.
     *
     * @param string $transient  Transient name.
     * @param mixed  $value      Transient value.
     * @param int    $expiration Time until expiration in seconds.
     * @return bool True (stub always succeeds).
     */
    function set_transient(string $transient, $value, int $expiration = 0): bool
    {
        return true;
    }
}

if ( ! function_exists('esc_html__') ) {
    /**
     * Retrieves the translation of $text and escapes it for safe use in HTML output.
     *
     * @param string $text   Text to translate.
     * @param string $domain Text domain.
     * @return string Translated and escaped text.
     */
    function esc_html__(string $text, string $domain = 'default'): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

if ( ! function_exists('esc_attr__') ) {
    function esc_attr__(string $text, string $domain = 'default'): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

if ( ! function_exists('current_user_can') ) {
    function current_user_can($capability, ...$args)
    {
        if (isset($GLOBALS['mock_current_user_can'])) {
            return (bool) $GLOBALS['mock_current_user_can'];
        }
        global $mock_current_user_can_result;
        return $mock_current_user_can_result ?? true;
    }
}

if ( ! function_exists('wp_verify_nonce') ) {
    function wp_verify_nonce($nonce, $action = -1)
    {
        global $mock_wp_verify_nonce_result;
        return $mock_wp_verify_nonce_result ?? ($nonce === 'valid_nonce');
    }
}

if ( ! function_exists('wp_kses_post') ) {
    function wp_kses_post($data) {
        return strip_tags((string) $data, '<p><br><b><strong><i><em><ul><ol><li><a>');
    }
}

if ( ! function_exists('get_permalink') ) {
    function get_permalink($post = 0, $leavename = false) {
        return 'http://example.com/learning-pathway/';
    }
}

if ( ! function_exists('home_url') ) {
    function home_url($path = '', $scheme = null) {
        return 'http://example.com/' . ltrim((string) $path, '/');
    }
}

if ( ! function_exists('wp_die') ) {
    function wp_die($message = '', $title = '', $args = [])
    {
        throw new \Exception('wp_die called: ' . $message);
    }
}

if ( ! function_exists('admin_url') ) {
    function admin_url($path = '', $scheme = 'admin')
    {
        return 'http://example.com/wp-admin/' . $path;
    }
}

if ( ! function_exists('esc_url') ) {
    function esc_url($url, $protocols = null, $_context = 'display')
    {
        return $url;
    }
}

if ( ! function_exists('esc_attr') ) {
    function esc_attr($text)
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

if ( ! function_exists('esc_html') ) {
    function esc_html($text)
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

if ( ! function_exists('sanitize_key') ) {
    function sanitize_key($key)
    {
        return preg_replace('/[^a-z0-9_\-]/', '', strtolower($key));
    }
}

if ( ! function_exists('wp_create_nonce') ) {
    function wp_create_nonce($action = -1)
    {
        return 'valid_nonce';
    }
}

if ( ! function_exists('wp_kses_post') ) {
    function wp_kses_post($data) {
        return strip_tags((string) $data, '<p><br><b><strong><i><em><ul><ol><li><a>');
    }
}

if ( ! function_exists('get_permalink') ) {
    function get_permalink($post = 0, $leavename = false) {
        return 'http://example.com/learning-pathway/';
    }
}

if ( ! function_exists('home_url') ) {
    function home_url($path = '', $scheme = null) {
        return 'http://example.com/' . ltrim((string) $path, '/');
    }
}

if ( ! function_exists('wp_die') ) {
    function wp_die($message = '', $title = '', $args = [])
    {
        throw new \Exception(is_string($message) ? $message : 'wp_die called');
    }
}

if ( ! function_exists('wp_send_json_error') ) {
    function wp_send_json_error($data = null, $status_code = null)
    {
        $msg = is_array($data) && isset($data['message']) ? $data['message'] : json_encode($data);
        throw new \Exception("JSON Error: " . $msg);
    }
}

if ( ! function_exists('wp_send_json_success') ) {
    function wp_send_json_success($data = null, $status_code = null)
    {
        throw new \Exception("JSON Success: " . json_encode($data));
    }
}

if ( ! function_exists('get_current_user_id') ) {
    function get_current_user_id()
    {
        global $mock_get_current_user_id;
        return $mock_get_current_user_id ?? 1;
    }
}

if ( ! function_exists('is_user_logged_in') ) {
    function is_user_logged_in()
    {
        global $mock_logged_in;
        return $mock_logged_in ?? true;
    }
}

if ( ! defined('ABSPATH') ) {
    define('ABSPATH', __DIR__ . '/stubs/');
}

if ( ! defined('ARRAY_A') ) {
    define('ARRAY_A', 'ARRAY_A');
}

if ( ! defined('ARRAY_N') ) {
    define('ARRAY_N', 'ARRAY_N');
}

if ( ! defined('OBJECT') ) {
    define('OBJECT', 'OBJECT');
}

/*
 * --------------------------------------------------------------------------
 * WordPress wpdb stub class.
 * --------------------------------------------------------------------------
 *
 * Minimal implementation of the WordPress database class for unit testing.
 * Tests create PHPUnit mocks based on this stub to control behavior.
 */
if ( ! class_exists('wpdb') ) {
    /**
     * Stub for the WordPress database access class.
     */
    class wpdb
    {
        /** @var string Table prefix. */
        public string $prefix = 'wp_';
        
        /** @var int ID generated for an AUTO_INCREMENT column by the previous query. */
        public int $insert_id = 0;

        /** @var string Last error message from the database. */
        public string $last_error = '';

        /**
         * Get the character set and collation for table creation.
         *
         * @return string
         */
        public function get_charset_collate(): string
        {
            return 'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci';
        }

        /**
         * Execute a database query.
         *
         * @param string $query SQL query.
         * @return mixed Query result.
         */
        public function query(string $query)
        {
            if (!isset($GLOBALS['mock_wpdb_queries'])) {
                $GLOBALS['mock_wpdb_queries'] = [];
            }
            $GLOBALS['mock_wpdb_queries'][] = $query;
            return true;
        }

        public function get_results(string $query, string $output = 'OBJECT')
        {
            return [];
        }

        /**
         * Retrieve one column from the database.
         *
         * @param string $query         SQL query.
         * @param int    $column_offset Column to return.
         * @return array Array of column values.
         */
        public function get_col(string $query, int $column_offset = 0): array
        {
            return [];
        }

        /**
         * Retrieve one variable from the database.
         *
         * @param string $query         SQL query.
         * @param int    $column_offset Column of value to return.
         * @param int    $row_offset    Row of value to return.
         * @return mixed Database query result or null.
         */
        public function get_var(string $query, int $column_offset = 0, int $row_offset = 0)
        {
            return null;
        }

        /**
         * Insert a row into a table.
         *
         * @param string     $table  Table name.
         * @param array      $data   Data to insert (column => value pairs).
         * @param array|null $format Array of formats for each value.
         * @return int|false The number of rows inserted, or false on error.
         */
        public function insert(string $table, array $data, $format = null)
        {
            return 1;
        }

        public function delete(string $table, array $where, $where_format = null)
        {
            return 1;
        }

        public function get_row(string $query, string $output = 'OBJECT', int $y = 0)
        {
            return null;
        }

        public function update(string $table, array $data, array $where, $format = null, $where_format = null)
        {
            return 1;
        }

        /**
         * Prepares a SQL query for safe execution.
         *
         * @param string $query Query statement with sprintf()-like placeholders.
         * @param mixed  ...$args Arguments to substitute into the query.
         * @return string Sanitized query string.
         */
        public function prepare(string $query, ...$args): string
        {
            return vsprintf($query, $args);
        }
    }
}

if ( ! class_exists('WP_Post') ) {
    class WP_Post
    {
        public int $ID = 0;
        public string $post_author = '';
        public string $post_date = '';
        public string $post_date_gmt = '';
        public string $post_content = '';
        public string $post_title = '';
        public string $post_excerpt = '';
        public string $post_status = 'publish';
        public string $comment_status = 'open';
        public string $ping_status = 'open';
        public string $post_password = '';
        public string $post_name = '';
        public string $to_ping = '';
        public string $pinged = '';
        public string $post_modified = '';
        public string $post_modified_gmt = '';
        public string $post_content_filtered = '';
        public int $post_parent = 0;
        public string $guid = '';
        public int $menu_order = 0;
        public string $post_type = 'post';
        public string $post_mime_type = '';
        public int $comment_count = 0;
        public string $filter = 'raw';

        public function __construct(array $props = [])
        {
            foreach ($props as $k => $v) {
                $this->$k = $v;
            }
        }
    }
}

if ( ! class_exists('WP_Error') ) {
    class WP_Error
    {
        public $errors = [];
        public $error_data = [];
        
        public function __construct($code = '', $message = '', $data = '') {
            if (empty($code)) return;
            $this->errors[$code][] = $message;
            if (!empty($data)) {
                $this->error_data[$code] = $data;
            }
        }
        
        public function get_error_message($code = '') {
            if (empty($code)) {
                $code = $this->get_error_code();
            }
            if (isset($this->errors[$code])) {
                return $this->errors[$code][0];
            }
            return '';
        }
        
        public function get_error_code() {
            $codes = array_keys($this->errors);
            if (empty($codes)) {
                return '';
            }
            return $codes[0];
        }
    }
}

if ( ! class_exists('WP_REST_Controller') ) {
    class WP_REST_Controller
    {
        protected $namespace = '';
        protected $rest_base = '';
        public function get_collection_params() { return []; }
    }
}

if ( ! class_exists('WP_REST_Request') ) {
    class WP_REST_Request
    {
        protected $params = [];
        public function __construct($method = '', $route = '', $attributes = []) {}
        public function get_param($key) { return $this->params[$key] ?? null; }
        public function set_param($key, $value) { $this->params[$key] = $value; }
        public function get_params() { return $this->params; }
        public function get_body() { return ''; }
        public function get_header($key) { return null; }
    }
}

if ( ! class_exists('WP_REST_Response') ) {
    class WP_REST_Response
    {
        public $data;
        public $status;
        public $headers;
        public function __construct($data = null, $status = 200, $headers = []) {
            $this->data = $data;
            $this->status = $status;
            $this->headers = $headers;
        }
        public function header($key, $value, $replace = true) {
            $this->headers[$key] = $value;
        }
        public function get_data() { return $this->data; }
        public function get_status() { return $this->status; }
        public function get_headers() { return $this->headers; }
    }
}

if ( ! class_exists('WP_REST_Server') ) {
    class WP_REST_Server
    {
        public const READABLE = 'GET';
        public const CREATABLE = 'POST';
        public const EDITABLE = 'POST, PUT, PATCH';
        public const DELETABLE = 'DELETE';
        public const ALLMETHODS = 'GET, POST, PUT, PATCH, DELETE';
    }
}

if ( ! function_exists('register_rest_route') ) {
    function register_rest_route($namespace, $route, $args = [], $override = false)
    {
        return true;
    }
}

if ( ! function_exists('rest_ensure_response') ) {
    function rest_ensure_response($response)
    {
        if ( is_wp_error( $response ) ) {
            return $response;
        }
        if ( $response instanceof WP_REST_Response ) {
            return $response;
        }
        return new WP_REST_Response( $response );
    }
}

if ( ! function_exists('is_wp_error') ) {
    function is_wp_error($thing)
    {
        return $thing instanceof WP_Error;
    }
}

if ( ! function_exists('wp_remote_post') ) {
    function wp_remote_post($url, $args = [])
    {
        $callback = $GLOBALS['mock_wp_remote_post_callback'] ?? null;
        if (!is_callable($callback)) {
            throw new RuntimeException('Unexpected HTTP request in unit test.');
        }

        return $callback($url, $args);
    }
}

if ( ! function_exists('wp_remote_request') ) {
    function wp_remote_request($url, $args = [])
    {
        $callback = $GLOBALS['mock_wp_remote_request_callback'] ?? null;
        if (!is_callable($callback)) {
            throw new RuntimeException('Unexpected HTTP request in unit test.');
        }

        return $callback($url, $args);
    }
}

if ( ! function_exists('wp_json_encode') ) {
    function wp_json_encode($data, $options = 0, $depth = 512)
    {
        return json_encode($data, $options, $depth);
    }
}

if ( ! function_exists('esc_url_raw') ) {
    function esc_url_raw($url, $protocols = null)
    {
        $url = (string) $url;
        return strpos($url, 'https://') === 0 ? $url : '';
    }
}

if ( ! function_exists('sanitize_email') ) {
    function sanitize_email($email)
    {
        return filter_var((string) $email, FILTER_SANITIZE_EMAIL);
    }
}

if ( ! function_exists('wp_remote_retrieve_response_code') ) {
    function wp_remote_retrieve_response_code($response): int
    {
        return (int) ($response['response']['code'] ?? 0);
    }
}

if ( ! function_exists('wp_remote_retrieve_body') ) {
    function wp_remote_retrieve_body($response): string
    {
        return (string) ($response['body'] ?? '');
    }
}

if ( ! function_exists('absint') ) {
    function absint($maybeint)
    {
        return abs((int)$maybeint);
    }
}

if ( ! function_exists('add_query_arg') ) {
    function add_query_arg(...$args)
    {
        if (empty($args)) {
            return '';
        }

        if (is_array($args[0])) {
            $params = $args[0];
            $url = $args[1] ?? '';
        } else {
            $params = [$args[0] => $args[1]];
            $url = $args[2] ?? '';
        }

        $parsed = parse_url($url);
        $query = [];
        if (isset($parsed['query'])) {
            parse_str($parsed['query'], $query);
        }
        $query = array_merge($query, $params);

        $base = '';
        if (isset($parsed['scheme'])) {
            $base .= $parsed['scheme'] . '://';
        }
        if (isset($parsed['host'])) {
            $base .= $parsed['host'];
        }
        if (isset($parsed['path'])) {
            $base .= $parsed['path'];
        }

        return $base . '?' . http_build_query($query);
    }
}

if ( ! function_exists('settings_errors') ) {
    function settings_errors($setting = '', $sanitize = false, $hide_on_update = false)
    {
        return;
    }
}

if ( ! function_exists('add_settings_error') ) {
    function add_settings_error($setting, $code, $message, $type = 'error')
    {
        $GLOBALS['mock_add_settings_error_called'] = true;
        return;
    }
}

if ( ! function_exists('get_post') ) {
    function get_post($post = null, $output = 'OBJECT', $filter = 'raw')
    {
        global $mock_get_post;
        if (is_callable($mock_get_post)) {
            return $mock_get_post($post);
        }
        if (is_object($post) && isset($post->ID)) {
            return $post;
        }
        $wp_post = new \WP_Post();
        $wp_post->ID = (int)$post;
        return $wp_post;
    }
}

if ( ! function_exists('get_posts') ) {
    function get_posts($args = null)
    {
        global $mock_get_posts;
        if (is_callable($mock_get_posts)) {
            return $mock_get_posts($args);
        }
        return [];
    }
}

// Meta functions removed from here; they are defined later with mock_wp_post_meta support.
if ( ! function_exists('wp_insert_post') ) {
    function wp_insert_post($postarr, $wp_error = false, $fire_after_hooks = true)
    {
        return 1;
    }
}

if ( ! function_exists('wp_update_post') ) {
    function wp_update_post($postarr, $wp_error = false, $fire_after_hooks = true)
    {
        return 1;
    }
}

if ( ! function_exists('wp_delete_post') ) {
    function wp_delete_post($postid, $force_delete = false)
    {
        return new WP_Post();
    }
}

if ( ! function_exists('register_post_type') ) {
    function register_post_type($post_type, $args = [])
    {
        $GLOBALS['mock_registered_post_types'][$post_type] = $args;
        return true;
    }
}

if ( ! function_exists('add_action') ) {
    function add_action($tag, $function_to_add, $priority = 10, $accepted_args = 1)
    {
        global $mock_add_action_calls;
        $mock_add_action_calls[] = [$tag, $function_to_add, $priority, $accepted_args];
        return true;
    }
}

if ( ! function_exists('add_shortcode') ) {
    function add_shortcode($tag, $callback) {
        global $mock_add_shortcode_calls;
        $mock_add_shortcode_calls[] = [$tag, $callback];
        return true;
    }
}

if ( ! function_exists('add_filter') ) {
    function add_filter($tag, $function_to_add, $priority = 10, $accepted_args = 1) {
        global $mock_add_filter_calls;
        $mock_add_filter_calls[] = [$tag, $function_to_add, $priority, $accepted_args];
        return true;
    }
}

if ( ! function_exists('add_menu_page') ) {
    function add_menu_page($page_title, $menu_title, $capability, $menu_slug, $function = '', $icon_url = '', $position = null)
    {
        return 'toplevel_page_' . $menu_slug;
    }
}

if ( ! function_exists('add_submenu_page') ) {
    function add_submenu_page($parent_slug, $page_title, $menu_title, $capability, $menu_slug, $function = '', $position = null)
    {
        return $parent_slug . '_page_' . $menu_slug;
    }
}

// --- Added for Phase 1.4B Test Infrastructure Completion ---

if ( ! function_exists('__') ) {
    function __($text, $domain = null) {
        return $text;
    }
}

if ( ! function_exists('esc_html__') ) {
    function esc_html__($text, $domain = null) {
        return $text;
    }
}

if ( ! function_exists('current_user_can') ) {
    function current_user_can($capability, ...$args) {
        // Simple deterministic test mock for capabilities.
        // Tests can override this via $GLOBALS['mock_current_user_can']
        if (isset($GLOBALS['mock_current_user_can'])) {
            return (bool) $GLOBALS['mock_current_user_can'];
        }
        // Default to true for legacy tests that assume admin, but allow explicit false.
        return true; 
    }
}

if ( ! function_exists('add_role') ) {
    function add_role($role, $display_name, $capabilities = []) {
        $GLOBALS['mock_wp_roles'][$role] = [
            'name' => $role,
            'display_name' => $display_name,
            'capabilities' => $capabilities
        ];
        
        $wp_role = new \stdClass();
        $wp_role->name = $role;
        $wp_role->capabilities = $capabilities;
        return $wp_role;
    }
}

if (!function_exists('wp_upload_dir')) {
    function wp_upload_dir($time = null, $create_dir = true, $refresh_cache = false) {
        return [
            'path'    => '/path/to/uploads',
            'url'     => 'http://example.com/wp-content/uploads',
            'subdir'  => '',
            'basedir' => '/path/to/uploads',
            'baseurl' => 'http://example.com/wp-content/uploads',
            'error'   => false,
        ];
    }
}

if ( ! function_exists('get_option') ) {
    function get_option($option, $default_value = false) {
        return $GLOBALS['mock_wp_options'][$option] ?? $default_value;
    }
}

if ( ! function_exists('update_option') ) {
    function update_option($option, $value, $autoload = null) {
        $GLOBALS['mock_wp_options'][$option] = $value;
        return true;
    }
}

if ( ! function_exists('get_post_meta') ) {
    function get_post_meta($post_id, $key = '', $single = false) {
        if (!isset($GLOBALS['mock_wp_post_meta'][$post_id])) {
            return $single ? '' : [];
        }
        if (empty($key)) {
            return $GLOBALS['mock_wp_post_meta'][$post_id];
        }
        if (isset($GLOBALS['mock_wp_post_meta'][$post_id][$key])) {
            return $single ? $GLOBALS['mock_wp_post_meta'][$post_id][$key][0] : $GLOBALS['mock_wp_post_meta'][$post_id][$key];
        }
        return $single ? '' : [];
    }
}

if ( ! function_exists('update_post_meta') ) {
    function update_post_meta($post_id, $meta_key, $meta_value, $prev_value = '') {
        $GLOBALS['mock_wp_post_meta'][$post_id][$meta_key] = [$meta_value];
        return true;
    }
}

if ( ! function_exists('add_post_meta') ) {
    function add_post_meta($post_id, $meta_key, $meta_value, $unique = false) {
        if (!isset($GLOBALS['mock_wp_post_meta'][$post_id][$meta_key])) {
            $GLOBALS['mock_wp_post_meta'][$post_id][$meta_key] = [];
        }
        if ($unique && !empty($GLOBALS['mock_wp_post_meta'][$post_id][$meta_key])) {
            return false;
        }
        $GLOBALS['mock_wp_post_meta'][$post_id][$meta_key][] = $meta_value;
        return true;
    }
}

if ( ! function_exists('delete_post_meta') ) {
    function delete_post_meta($post_id, $meta_key, $meta_value = '') {
        if (isset($GLOBALS['mock_wp_post_meta'][$post_id][$meta_key])) {
            if ($meta_value !== '') {
                $GLOBALS['mock_wp_post_meta'][$post_id][$meta_key] = array_filter(
                    $GLOBALS['mock_wp_post_meta'][$post_id][$meta_key], 
                    function($val) use ($meta_value) { return $val !== $meta_value; }
                );
            } else {
                unset($GLOBALS['mock_wp_post_meta'][$post_id][$meta_key]);
            }
            return true;
        }
        return false;
    }
}



if ( ! function_exists('wp_nonce_field') ) {
    function wp_nonce_field($action = -1, $name = '_wpnonce', $referer = true, $echo = true) {
        $field = '<input type="hidden" name="' . esc_attr($name) . '" value="valid_nonce" />';
        if ($echo) {
            echo $field;
        }
        return $field;
    }
}

if ( ! function_exists('wp_safe_redirect') ) {
    function wp_safe_redirect($location, $status = 302, $x_redirect_by = 'WordPress') {
        throw new \Error("wp_safe_redirect called with location: " . $location);
    }
}

if ( ! function_exists('add_settings_error') ) {
    function add_settings_error($setting, $code, $message, $type = 'error') {
        $GLOBALS['mock_add_settings_error_called'] = true;
        return true;
    }
}

if ( ! function_exists('settings_errors') ) {
    function settings_errors($setting = '', $sanitize = false, $hide_on_update = false) {
        return;
    }
}

if ( ! function_exists('admin_url') ) {
    function admin_url($path = '', $scheme = 'admin') {
        return 'http://example.com/wp-admin/' . ltrim($path, '/');
    }
}

if ( ! function_exists('esc_url') ) {
    function esc_url($url, $protocols = null, $_context = 'display') {
        return $url;
    }
}

if ( ! function_exists('esc_attr') ) {
    function esc_attr($text) {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}

if ( ! function_exists('sanitize_key') ) {
    function sanitize_key($key) {
        return strtolower(preg_replace('/[^a-z0-9_\-]/i', '', $key));
    }
}

if ( ! function_exists('sanitize_text_field') ) {
    function sanitize_text_field($str) {
        return trim(strip_tags((string)$str));
    }
}

if ( ! function_exists('wp_enqueue_style') ) {
    function wp_enqueue_style($handle, $src = '', $deps = [], $ver = false, $media = 'all') {
        return;
    }
}

if ( ! function_exists('get_the_post_thumbnail_url') ) {
    function get_the_post_thumbnail_url($post = null, $size = 'post-thumbnail') {
        return 'http://example.com/thumbnail.jpg';
    }
}

if ( ! function_exists('get_the_title') ) {
    function get_the_title($post = 0) {
        return 'Post Title';
    }
}

if ( ! function_exists('wp_enqueue_script') ) {
    function wp_enqueue_script($handle, $src = '', $deps = [], $ver = false, $in_footer = false) {
        return;
    }
}

if ( ! function_exists('wp_localize_script') ) {
    function wp_localize_script($handle, $object_name, $l10n) {
        return true;
    }
}

if ( ! function_exists('checked') ) {
    function checked($checked, $current = true, $echo = true) {
        $result = '';
        if ((string) $checked === (string) $current) {
            $result = ' checked="checked"';
        }
        if ($echo) {
            echo $result;
        }
        return $result;
    }
}

if ( ! function_exists('selected') ) {
    function selected($selected, $current = true, $echo = true) {
        $result = '';
        if ((string) $selected === (string) $current) {
            $result = ' selected="selected"';
        }
        if ($echo) {
            echo $result;
        }
        return $result;
    }
}

if ( ! function_exists('add_query_arg') ) {
    function add_query_arg(...$args) {
        if (empty($args)) {
            return '';
        }
        $url = '';
        if (is_array($args[0])) {
            $params = $args[0];
            $url = $args[1] ?? '';
        } else {
            $params = [$args[0] => $args[1]];
            $url = $args[2] ?? '';
        }
        
        $parsed = parse_url($url);
        $query = [];
        if (isset($parsed['query'])) {
            parse_str($parsed['query'], $query);
        }
        $query = array_merge($query, $params);
        
        $base = '';
        if (isset($parsed['scheme'])) $base .= $parsed['scheme'] . '://';
        if (isset($parsed['host'])) $base .= $parsed['host'];
        if (isset($parsed['path'])) $base .= $parsed['path'];
        
        return $base . '?' . http_build_query($query);
    }
}
if ( ! function_exists('dbDelta') ) {
    function dbDelta($queries = '', $execute = true) {
        $GLOBALS['capturedDbDeltaSql'] = (isset($GLOBALS['capturedDbDeltaSql']) ? $GLOBALS['capturedDbDeltaSql'] : '') . $queries;
        return [];
    }
}
if ( ! function_exists('wp_kses_post') ) {
    function wp_kses_post($data) {
        return strip_tags((string) $data, '<p><br><b><strong><i><em><ul><ol><li><a>');
    }
}

if ( ! function_exists('get_permalink') ) {
    function get_permalink($post = 0, $leavename = false) {
        return 'http://example.com/learning-pathway/';
    }
}

if ( ! function_exists('home_url') ) {
    function home_url($path = '', $scheme = null) {
        return 'http://example.com/' . ltrim((string) $path, '/');
    }
}

if ( ! function_exists('wp_die') ) {
    function wp_die($message = '', $title = '', $args = []) {
        throw new \Exception("wp_die called: " . $message);
    }
}
