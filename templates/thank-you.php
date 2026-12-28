<?php
/**
 * Thank You & Order Verification template (standalone /academy-thank-you/ or [wp_academy_thank_you]).
 *
 * @package WPAcademy
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

$ctx = $GLOBALS['wpa_frontend_ctx'] ?? [];
$isEmbedded = !empty($embedded);

if (!$isEmbedded): ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo esc_html__('Order Status', 'wp-academy-core') . ' - ' . esc_html(get_bloginfo('name')); ?></title>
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
            <nav class="wpa-topbar-nav">
                <a href="<?php echo esc_url((string) ($ctx['dashboard_url'] ?? home_url('/academy-dashboard/'))); ?>"><?php esc_html_e('Dashboard', 'wp-academy-core'); ?></a>
            </nav>
        </div>
    </header>
    <main class="wpa-container wpa-flow-main">
<?php else: ?>
<div class="wpa-frontend-wrapper wpa-flow-embedded">
<?php endif; ?>

    <div class="wpa-status-card">
        <?php if (!empty($ctx['cancelled'])): ?>
            <span class="wpa-status-icon is-error" aria-hidden="true">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </span>
            <h1><?php esc_html_e('Payment Cancelled', 'wp-academy-core'); ?></h1>
            <p class="wpa-muted"><?php esc_html_e('No payment was completed and no access was granted.', 'wp-academy-core'); ?></p>
            <div class="wpa-btn-row wpa-center">
                <a href="<?php echo esc_url((string) $ctx['retry_url']); ?>" class="wpa-btn"><?php esc_html_e('Return to Checkout', 'wp-academy-core'); ?></a>
                <a href="<?php echo esc_url((string) $ctx['dashboard_url']); ?>" class="wpa-btn wpa-btn-outline"><?php esc_html_e('Go to Dashboard', 'wp-academy-core'); ?></a>
            </div>
        <?php elseif (empty($ctx['is_logged_in'])): ?>
            <h1><?php esc_html_e('Sign in to view your order', 'wp-academy-core'); ?></h1>
            <p class="wpa-muted"><?php esc_html_e('Order verification is restricted to the signed-in account.', 'wp-academy-core'); ?></p>
            <a href="<?php echo esc_url((string) $ctx['login_url']); ?>" class="wpa-btn"><?php esc_html_e('Log In', 'wp-academy-core'); ?></a>
        <?php elseif (!empty($ctx['verified'])): ?>
            <span class="wpa-status-icon is-ok" aria-hidden="true">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
            </span>
            <h1><?php echo !empty($ctx['enrolled_free']) ? esc_html__('Enrollment Confirmed', 'wp-academy-core') : esc_html__('Thank You for Your Order', 'wp-academy-core'); ?></h1>
            <p class="wpa-muted">
                <?php echo esc_html(sprintf(__('Your access to %s is active.', 'wp-academy-core'), (string) ($ctx['product_title'] ?: __('your course', 'wp-academy-core')))); ?>
            </p>
            <?php if (!empty($ctx['order']) && is_array($ctx['order'])): ?>
                <div class="wpa-receipt-box">
                    <div><span><?php esc_html_e('Order ID', 'wp-academy-core'); ?></span><strong>#<?php echo esc_html((string) $ctx['order']['purchase_id']); ?></strong></div>
                    <div><span><?php esc_html_e('Amount', 'wp-academy-core'); ?></span><strong><?php echo esc_html($ctx['order']['currency'] . ' ' . $ctx['order']['amount']); ?></strong></div>
                    <div><span><?php esc_html_e('Payment Provider', 'wp-academy-core'); ?></span><strong><?php echo esc_html(ucfirst((string) $ctx['order']['provider'])); ?></strong></div>
                    <?php if (!empty($ctx['order']['reference'])): ?>
                        <div><span><?php esc_html_e('Reference', 'wp-academy-core'); ?></span><code><?php echo esc_html((string) $ctx['order']['reference']); ?></code></div>
                    <?php endif; ?>
                    <div><span><?php esc_html_e('Date', 'wp-academy-core'); ?></span><strong><?php echo esc_html((string) $ctx['order']['created_at']); ?></strong></div>
                </div>
            <?php endif; ?>
            <div class="wpa-btn-row wpa-center">
                <a href="<?php echo esc_url((string) $ctx['learn_url']); ?>" class="wpa-btn"><?php esc_html_e('Start Learning', 'wp-academy-core'); ?></a>
                <a href="<?php echo esc_url((string) $ctx['dashboard_url']); ?>" class="wpa-btn wpa-btn-outline"><?php esc_html_e('Student Dashboard', 'wp-academy-core'); ?></a>
            </div>
        <?php else: ?>
            <div id="wpa-order-status-poll" data-product-type="<?php echo esc_attr((string) $ctx['product_type']); ?>" data-product-id="<?php echo esc_attr((string) $ctx['product_id']); ?>" data-reference="<?php echo esc_attr((string) $ctx['session_id']); ?>">
                <span class="wpa-status-icon is-pending" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </span>
                <h1><?php esc_html_e('Confirming Payment', 'wp-academy-core'); ?></h1>
                <p id="wpa-poll-status-text" class="wpa-muted"><?php esc_html_e('We are waiting for confirmed webhook verification from the payment provider before activating course access.', 'wp-academy-core'); ?></p>
                <div class="wpa-btn-row wpa-center">
                    <button type="button" id="wpa-refresh-order-btn" class="wpa-btn"><?php esc_html_e('Refresh Status', 'wp-academy-core'); ?></button>
                    <a href="<?php echo esc_url((string) $ctx['dashboard_url']); ?>" class="wpa-btn wpa-btn-outline"><?php esc_html_e('Student Dashboard', 'wp-academy-core'); ?></a>
                </div>
            </div>
        <?php endif; ?>
    </div>

<?php if (!$isEmbedded): ?>
    </main>
    <footer class="wpa-footer"><div class="wpa-container"><?php echo esc_html(get_bloginfo('name')); ?></div></footer>
</div>
<?php wp_footer(); ?>
</body>
</html>
<?php else: ?>
</div>
<?php endif; ?>
