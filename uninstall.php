<?php
/**
 * WP Academy Core Uninstall.
 *
 * Fired when the plugin is uninstalled (deleted) via WordPress admin.
 * Destructive removal is strictly opt-in: administrators must explicitly set
 * the `wp_academy_remove_data_on_uninstall` option to `1` before deletion.
 *
 * @package WPAcademy
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

if ( (string) get_option( 'wp_academy_remove_data_on_uninstall', '0' ) !== '1' ) {
    return;
}

global $wpdb;

$tables = [
    $wpdb->prefix . 'academy_quiz_attempt_answers',
    $wpdb->prefix . 'academy_quiz_attempts',
    $wpdb->prefix . 'academy_question_options',
    $wpdb->prefix . 'academy_questions',
    $wpdb->prefix . 'academy_certificates',
    $wpdb->prefix . 'academy_certificate_templates',
    $wpdb->prefix . 'academy_completions',
    $wpdb->prefix . 'academy_progress',
    $wpdb->prefix . 'academy_entitlements',
    $wpdb->prefix . 'academy_purchases',
    $wpdb->prefix . 'academy_enrollments',
    $wpdb->prefix . 'academy_sections',
    $wpdb->prefix . 'academy_migrations',
];

foreach ( $tables as $table ) {
    $wpdb->query( "DROP TABLE IF EXISTS `{$table}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

$options = [
    'wp_academy_core_version',
    'wp_academy_configuration',
    'wp_academy_pathway_page_id',
    'wp_academy_dashboard_page_id',
    'wp_academy_checkout_page_id',
    'wp_academy_thank_you_page_id',
    'wp_academy_rewrite_version',
    'wp_academy_remove_data_on_uninstall',
];

foreach ( $options as $option ) {
    delete_option( $option );
}

$adminRole = get_role( 'administrator' );
if ( $adminRole ) {
    foreach ( [
        'manage_academy_options',
        'edit_academy_courses',
        'edit_others_academy_courses',
        'read_academy_reports',
        'manage_academy_students',
    ] as $cap ) {
        $adminRole->remove_cap( $cap );
    }
}

remove_role( 'instructor' );
remove_role( 'student' );
