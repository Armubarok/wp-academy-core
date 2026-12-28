<?php
/**
 * Checkout template (standalone route /academy-checkout/ or shortcode [wp_academy_checkout]).
 *
 * @package WPAcademy
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

$ctx = $GLOBALS['wpa_frontend_ctx'] ?? [];
$isEmbedded = !empty($embedded);
$price = (float) ($ctx['price'] ?? 0);
$currency = (string) ($ctx['currency'] ?? 'USD');
$isFree = ($ctx['pricing_mode'] ?? 'paid') === 'free' || $price <= 0;

if (!$isEmbedded): ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo esc_html__('Checkout', 'wp-academy-core') . ' - ' . esc_html(get_bloginfo('name')); ?></title>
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

    <h1><?php esc_html_e('Checkout', 'wp-academy-core'); ?></h1>

    <?php if (!empty($ctx['cancelled'])): ?>
        <div class="wpa-alert wpa-alert-error"><?php esc_html_e('Payment was cancelled. You can choose a payment method below and try again.', 'wp-academy-core'); ?></div>
    <?php endif; ?>

    <div id="wpa-checkout-notice" class="wpa-alert" hidden role="status"></div>

    <?php if (empty($ctx['valid'])): ?>
        <div class="wpa-surface-section">
            <p><?php esc_html_e('No valid course or lesson was selected for checkout.', 'wp-academy-core'); ?></p>
            <a href="<?php echo esc_url(home_url('/courses/')); ?>" class="wpa-btn"><?php esc_html_e('Browse Courses', 'wp-academy-core'); ?></a>
        </div>
    <?php else: ?>
        <div class="wpa-checkout-grid">
            <div class="wpa-checkout-main">
                <?php if (!empty($ctx['already_has_access'])): ?>
                    <div class="wpa-surface-section">
                        <h2><?php esc_html_e('You already have access', 'wp-academy-core'); ?></h2>
                        <p class="wpa-muted"><?php esc_html_e('This item is already active on your account.', 'wp-academy-core'); ?></p>
                        <a href="<?php echo esc_url((string) $ctx['learn_url']); ?>" class="wpa-btn"><?php esc_html_e('Open Course', 'wp-academy-core'); ?></a>
                    </div>
                <?php elseif (empty($ctx['is_logged_in'])): ?>
                    <div class="wpa-surface-section">
                        <h2><?php esc_html_e('Account Required', 'wp-academy-core'); ?></h2>
                        <p class="wpa-muted"><?php esc_html_e('Log in to connect this order to your student dashboard and course access.', 'wp-academy-core'); ?></p>
                        <div class="wpa-btn-row">
                            <a href="<?php echo esc_url((string) $ctx['login_url']); ?>" class="wpa-btn"><?php esc_html_e('Log In to Continue', 'wp-academy-core'); ?></a>
                            <?php if (!empty($ctx['register_url'])): ?>
                                <a href="<?php echo esc_url((string) $ctx['register_url']); ?>" class="wpa-btn wpa-btn-outline"><?php esc_html_e('Create Account', 'wp-academy-core'); ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="wpa-surface-section">
                        <h2><?php esc_html_e('Student Details', 'wp-academy-core'); ?></h2>
                        <p class="wpa-account-chip">
                            <strong><?php echo esc_html((string) $ctx['user_name']); ?></strong>
                            <span class="wpa-muted"><?php echo esc_html((string) $ctx['user_email']); ?></span>
                        </p>
                    </div>

                    <?php if ($isFree): ?>
                        <div class="wpa-surface-section">
                            <h2><?php esc_html_e('Complete Free Enrollment', 'wp-academy-core'); ?></h2>
                            <p class="wpa-muted"><?php esc_html_e('No payment is required. Enroll now to unlock all lessons.', 'wp-academy-core'); ?></p>
                            <button type="button" class="wpa-btn wpa-btn-block" data-wpa-enroll-free data-course-id="<?php echo esc_attr((string) $ctx['product_id']); ?>">
                                <?php esc_html_e('Enroll for Free', 'wp-academy-core'); ?>
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="wpa-surface-section">
                            <h2><?php esc_html_e('Payment Method', 'wp-academy-core'); ?></h2>
                            <?php if (empty($ctx['gateways'])): ?>
                                <div class="wpa-alert wpa-alert-error"><?php esc_html_e('No payment gateway is configured yet. An administrator must add Stripe or Airwallex credentials in WP Academy > Settings.', 'wp-academy-core'); ?></div>
                            <?php else: ?>
                                <form id="wpa-checkout-form" data-product-type="<?php echo esc_attr((string) $ctx['product_type']); ?>" data-product-id="<?php echo esc_attr((string) $ctx['product_id']); ?>">
                                    <div class="wpa-gateway-list">
                                        <?php foreach ($ctx['gateways'] as $index => $gw): ?>
                                            <label class="wpa-gateway-option">
                                                <input type="radio" name="provider" value="<?php echo esc_attr((string) $gw['id']); ?>" <?php checked($index, 0); ?>>
                                                <div>
                                                    <strong><?php echo esc_html((string) $gw['label']); ?></strong>
                                                    <span class="wpa-muted"><?php echo esc_html((string) $gw['desc']); ?></span>
                                                </div>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                    <button type="submit" class="wpa-btn wpa-btn-block wpa-pay-btn">
                                        <?php echo esc_html(sprintf(__('Proceed to Payment (%s %s)', 'wp-academy-core'), $currency, number_format($price, 2))); ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <aside class="wpa-checkout-summary">
                <div class="wpa-surface-section wpa-summary-card">
                    <h2><?php esc_html_e('Order Summary', 'wp-academy-core'); ?></h2>
                    <div class="wpa-summary-item">
                        <?php if (!empty($ctx['thumb_url'])): ?>
                            <img src="<?php echo esc_url((string) $ctx['thumb_url']); ?>" alt="<?php echo esc_attr((string) $ctx['product_title']); ?>" width="96" height="60" class="wpa-summary-thumb">
                        <?php endif; ?>
                        <div>
                            <span class="wpa-pill"><?php echo esc_html(ucfirst((string) $ctx['product_type'])); ?></span>
                            <div class="wpa-summary-title"><?php echo esc_html((string) $ctx['product_title']); ?></div>
                        </div>
                    </div>
                    <div class="wpa-summary-totals">
                        <div class="wpa-summary-row">
                            <span><?php esc_html_e('Total', 'wp-academy-core'); ?></span>
                            <strong><?php echo esc_html($isFree ? __('Free', 'wp-academy-core') : $currency . ' ' . number_format($price, 2)); ?></strong>
                        </div>
                    </div>
                    <?php if (!empty($ctx['product_url'])): ?>
                        <a href="<?php echo esc_url((string) $ctx['product_url']); ?>" class="wpa-back-link">&larr; <?php esc_html_e('Back to Course', 'wp-academy-core'); ?></a>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
    <?php endif; ?>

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
