<?php
/**
 * Standalone shell template for /academy-dashboard/ and /academy-learn/.
 *
 * @package WPAcademy
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

$ctx = $GLOBALS['wpa_frontend_ctx'] ?? ['title' => 'WP Academy', 'content' => ''];
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo esc_html((string) $ctx['title'] . ' - ' . get_bloginfo('name')); ?></title>
    <?php wp_head(); ?>
</head>
<body <?php body_class('wpa-standalone-body'); ?>>
<?php wp_body_open(); ?>
<div class="wpa-frontend-wrapper wpa-site-shell">
    <header class="wpa-topbar">
        <div class="wpa-container wpa-topbar-inner">
            <a href="<?php echo esc_url(home_url('/')); ?>" class="wpa-brand">
                <span class="wpa-brand-mark" aria-hidden="true">W</span>
                <span><?php echo esc_html(get_bloginfo('name')); ?></span>
            </a>
            <nav class="wpa-topbar-nav" aria-label="<?php esc_attr_e('Student navigation', 'wp-academy-core'); ?>">
                <a href="<?php echo esc_url(home_url('/courses/')); ?>"><?php esc_html_e('Courses', 'wp-academy-core'); ?></a>
                <a href="<?php echo esc_url(\WPAcademy\Application\Frontend\FrontendPagesController::getDashboardUrl()); ?>"><?php esc_html_e('Dashboard', 'wp-academy-core'); ?></a>
                <a href="<?php echo esc_url(\WPAcademy\Application\Frontend\FrontendPagesController::getLearnUrl()); ?>"><?php esc_html_e('My Learning', 'wp-academy-core'); ?></a>
            </nav>
        </div>
    </header>
    <main class="wpa-container wpa-flow-main">
        <?php echo $ctx['content']; ?>
    </main>
    <footer class="wpa-footer">
        <div class="wpa-container"><?php echo esc_html(get_bloginfo('name')); ?></div>
    </footer>
</div>
<?php wp_footer(); ?>
</body>
</html>
