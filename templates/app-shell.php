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
$currentPage = (string) get_query_var('wpa_page');
$dashboardCurrent = $currentPage === 'dashboard' ? ' aria-current="page"' : '';
$learnCurrent = $currentPage === 'learn' ? ' aria-current="page"' : '';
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
<a class="wpa-skip-link" href="#main-content"><?php esc_html_e('Skip to content', 'wp-academy-core'); ?></a>
<div class="wpa-frontend-wrapper wpa-site-shell wpa-app-shell">
    <aside class="wpa-app-sidebar">
        <a href="<?php echo esc_url(home_url('/')); ?>" class="wpa-brand">
            <span class="wpa-brand-mark" aria-hidden="true">W</span>
            <span><?php echo esc_html(get_bloginfo('name')); ?></span>
        </a>
        <nav class="wpa-app-nav" aria-label="<?php esc_attr_e('Student navigation', 'wp-academy-core'); ?>">
            <div class="wpa-app-nav-group">
                <p class="wpa-app-nav-label"><?php esc_html_e('Learning', 'wp-academy-core'); ?></p>
                <a class="wpa-app-nav-link"<?php echo $dashboardCurrent; ?> href="<?php echo esc_url(\WPAcademy\Application\Frontend\FrontendPagesController::getDashboardUrl()); ?>"><?php esc_html_e('Dashboard', 'wp-academy-core'); ?></a>
                <a class="wpa-app-nav-link"<?php echo $learnCurrent; ?> href="<?php echo esc_url(\WPAcademy\Application\Frontend\FrontendPagesController::getLearnUrl()); ?>"><?php esc_html_e('My Learning', 'wp-academy-core'); ?></a>
            </div>
            <div class="wpa-app-nav-group">
                <p class="wpa-app-nav-label"><?php esc_html_e('Explore', 'wp-academy-core'); ?></p>
                <a class="wpa-app-nav-link" href="<?php echo esc_url(home_url('/courses/')); ?>"><?php esc_html_e('Browse Courses', 'wp-academy-core'); ?></a>
            </div>
        </nav>
    </aside>
    <div class="wpa-app-main-column">
        <header class="wpa-app-topbar">
            <?php if ($currentPage === 'learn') : ?>
                <h1 class="wpa-app-context wpa-app-context-heading"><?php echo esc_html((string) $ctx['title']); ?></h1>
            <?php else : ?>
                <p class="wpa-app-context"><?php echo esc_html((string) $ctx['title']); ?></p>
            <?php endif; ?>
            <a href="<?php echo esc_url(home_url('/')); ?>" class="wpa-brand wpa-mobile-brand">
                <span class="wpa-brand-mark" aria-hidden="true">W</span>
                <span><?php echo esc_html(get_bloginfo('name')); ?></span>
            </a>
            <button class="wpa-mobile-menu-trigger" type="button" aria-controls="wpa-mobile-navigation" aria-expanded="false">
                <?php esc_html_e('Menu', 'wp-academy-core'); ?>
            </button>
        </header>
        <main id="main-content" class="wpa-app-page">
            <?php echo $ctx['content']; ?>
        </main>
        <footer class="wpa-app-footer">
            <div><?php echo esc_html(get_bloginfo('name')); ?></div>
        </footer>
    </div>
</div>
<dialog id="wpa-mobile-navigation" class="wpa-mobile-navigation" aria-labelledby="wpa-mobile-navigation-title">
    <div class="wpa-mobile-navigation-header">
        <h2 id="wpa-mobile-navigation-title"><?php esc_html_e('Student navigation', 'wp-academy-core'); ?></h2>
        <button class="wpa-mobile-menu-close" type="button" aria-label="<?php esc_attr_e('Close menu', 'wp-academy-core'); ?>">×</button>
    </div>
    <nav class="wpa-app-nav" aria-label="<?php esc_attr_e('Student navigation', 'wp-academy-core'); ?>">
        <div class="wpa-app-nav-group">
            <p class="wpa-app-nav-label"><?php esc_html_e('Learning', 'wp-academy-core'); ?></p>
            <a class="wpa-app-nav-link"<?php echo $dashboardCurrent; ?> href="<?php echo esc_url(\WPAcademy\Application\Frontend\FrontendPagesController::getDashboardUrl()); ?>"><?php esc_html_e('Dashboard', 'wp-academy-core'); ?></a>
            <a class="wpa-app-nav-link"<?php echo $learnCurrent; ?> href="<?php echo esc_url(\WPAcademy\Application\Frontend\FrontendPagesController::getLearnUrl()); ?>"><?php esc_html_e('My Learning', 'wp-academy-core'); ?></a>
        </div>
        <div class="wpa-app-nav-group">
            <p class="wpa-app-nav-label"><?php esc_html_e('Explore', 'wp-academy-core'); ?></p>
            <a class="wpa-app-nav-link" href="<?php echo esc_url(home_url('/courses/')); ?>"><?php esc_html_e('Browse Courses', 'wp-academy-core'); ?></a>
        </div>
    </nav>
</dialog>
<?php wp_footer(); ?>
</body>
</html>
