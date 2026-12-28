<?php
/**
 * Standalone Single Course template.
 *
 * @package WPAcademy
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

$ctx = $GLOBALS['wpa_frontend_ctx'] ?? [];
$title = (string) ($ctx['title'] ?? get_the_title());
$pricingMode = (string) ($ctx['pricing_mode'] ?? 'paid');
$price = (float) ($ctx['price'] ?? 0);
$salePrice = (float) ($ctx['sale_price'] ?? 0);
$currency = (string) ($ctx['currency'] ?? 'USD');
$isFree = $pricingMode === 'free' || $price <= 0;
$hasSale = !$isFree && $salePrice > 0 && $salePrice < $price;
$hasAccess = !empty($ctx['has_access']) || !empty($ctx['is_enrolled']);
$priceLabel = $isFree ? __('Free', 'wp-academy-core') : $currency . ' ' . number_format($hasSale ? $salePrice : $price, 2);
$durationHours = (int) ($ctx['duration_hours'] ?? 0);
$durationMinutes = (int) ($ctx['duration_minutes'] ?? 0);
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo esc_html($title . ' - ' . get_bloginfo('name')); ?></title>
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
            <nav class="wpa-topbar-nav" aria-label="<?php esc_attr_e('Academy navigation', 'wp-academy-core'); ?>">
                <a href="<?php echo esc_url(home_url('/courses/')); ?>"><?php esc_html_e('Courses', 'wp-academy-core'); ?></a>
                <a href="<?php echo esc_url((string) ($ctx['dashboard_url'] ?? home_url('/academy-dashboard/'))); ?>"><?php esc_html_e('Dashboard', 'wp-academy-core'); ?></a>
            </nav>
        </div>
    </header>

    <main>
        <section class="wpa-course-hero">
            <div class="wpa-container wpa-course-hero-grid">
                <div class="wpa-course-hero-main">
                    <p class="wpa-breadcrumb">
                        <a href="<?php echo esc_url(home_url('/courses/')); ?>"><?php esc_html_e('Courses', 'wp-academy-core'); ?></a>
                        <span aria-hidden="true">/</span>
                        <span><?php echo esc_html($title); ?></span>
                    </p>
                    <h1><?php echo esc_html($title); ?></h1>
                    <?php if (!empty($ctx['excerpt'])): ?>
                        <p class="wpa-hero-excerpt"><?php echo esc_html((string) $ctx['excerpt']); ?></p>
                    <?php endif; ?>
                    <div class="wpa-hero-meta">
                        <?php if (!empty($ctx['instructor'])): ?>
                            <span><?php echo esc_html(sprintf(__('Instructor: %s', 'wp-academy-core'), (string) $ctx['instructor'])); ?></span>
                        <?php endif; ?>
                        <?php if (!empty($ctx['difficulty_label'])): ?>
                            <span><?php echo esc_html((string) $ctx['difficulty_label']); ?></span>
                        <?php endif; ?>
                        <?php if ($durationHours > 0 || $durationMinutes > 0): ?>
                            <span><?php echo esc_html(trim(($durationHours > 0 ? $durationHours . 'h ' : '') . ($durationMinutes > 0 ? $durationMinutes . 'm' : ''))); ?></span>
                        <?php endif; ?>
                        <span><?php echo esc_html(sprintf(__('%d topics', 'wp-academy-core'), (int) ($ctx['section_count'] ?? 0))); ?></span>
                        <span><?php echo esc_html(sprintf(__('%d lessons', 'wp-academy-core'), (int) ($ctx['lesson_count'] ?? 0))); ?></span>
                        <?php if (!empty($ctx['quiz_count'])): ?>
                            <span><?php echo esc_html(sprintf(__('%d quizzes', 'wp-academy-core'), (int) $ctx['quiz_count'])); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <div class="wpa-container wpa-course-layout">
            <div class="wpa-course-main">
                <div id="wpa-course-notice" class="wpa-alert" hidden role="status"></div>

                <?php if (!empty($ctx['prereq_id']) && !empty($ctx['prereq_title'])): ?>
                    <div class="wpa-notice">
                        <?php echo esc_html__('Prerequisite:', 'wp-academy-core'); ?>
                        <a href="<?php echo esc_url((string) get_permalink((int) $ctx['prereq_id'])); ?>"><strong><?php echo esc_html((string) $ctx['prereq_title']); ?></strong></a>
                    </div>
                <?php endif; ?>

                <section class="wpa-surface-section">
                    <h2><?php esc_html_e('About This Course', 'wp-academy-core'); ?></h2>
                    <div class="wpa-prose">
                        <?php
                        $content = (string) ($ctx['content'] ?? '');
                        echo $content !== '' ? $content : '<p class="wpa-muted">' . esc_html__('No description has been added yet.', 'wp-academy-core') . '</p>';
                        ?>
                    </div>
                </section>

                <?php
                $metaLists = [
                    ['what_will_learn', __('What Will I Learn?', 'wp-academy-core')],
                    ['target_audience', __('Target Audience', 'wp-academy-core')],
                    ['materials_included', __('Materials Included', 'wp-academy-core')],
                    ['requirements', __('Requirements & Instructions', 'wp-academy-core')],
                ];
                foreach ($metaLists as $pair):
                    $items = $ctx[$pair[0]] ?? [];
                    if (!empty($items)): ?>
                        <section class="wpa-surface-section">
                            <h2><?php echo esc_html($pair[1]); ?></h2>
                            <ul class="wpa-includes-list">
                                <?php foreach ($items as $item): ?>
                                    <li><?php echo esc_html((string) $item); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </section>
                    <?php endif;
                endforeach;

                if (!empty($ctx['attachments'])): ?>
                    <section class="wpa-surface-section">
                        <h2><?php esc_html_e('Course Attachments', 'wp-academy-core'); ?></h2>
                        <ul class="wpa-includes-list">
                            <?php foreach ($ctx['attachments'] as $att): ?>
                                <li><a href="<?php echo esc_url((string) $att['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html((string) $att['title']); ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                <?php endif; ?>

                <section class="wpa-surface-section">
                    <div class="wpa-section-head">
                        <h2><?php esc_html_e('Curriculum', 'wp-academy-core'); ?></h2>
                        <span class="wpa-muted"><?php echo esc_html(sprintf(__('%d topics, %d lessons', 'wp-academy-core'), (int) ($ctx['section_count'] ?? 0), (int) ($ctx['lesson_count'] ?? 0))); ?></span>
                    </div>

                    <?php if (empty($ctx['curriculum'])): ?>
                        <p class="wpa-muted"><?php esc_html_e('Curriculum sections have not been published yet.', 'wp-academy-core'); ?></p>
                    <?php else: ?>
                        <div class="wpa-accordion">
                            <?php foreach ($ctx['curriculum'] as $idx => $sec): ?>
                                <?php $panelId = 'wpa-sec-' . (int) $sec['id']; $open = $idx === 0; ?>
                                <div class="wpa-acc-item">
                                    <button type="button" class="wpa-acc-trigger" aria-expanded="<?php echo $open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr($panelId); ?>">
                                        <span><strong><?php echo esc_html((string) $sec['title']); ?></strong></span>
                                        <span class="wpa-acc-count"><?php echo esc_html(sprintf(__('%d lessons', 'wp-academy-core'), count($sec['lessons']))); ?></span>
                                    </button>
                                    <div id="<?php echo esc_attr($panelId); ?>" class="wpa-acc-panel" <?php echo $open ? '' : 'hidden'; ?>>
                                        <?php if (!empty($sec['description'])): ?>
                                            <p class="wpa-muted wpa-acc-desc"><?php echo esc_html((string) $sec['description']); ?></p>
                                        <?php endif; ?>
                                        <?php if (!empty($sec['featured_image_url'])): ?>
                                            <img class="wpa-topic-featured-image" src="<?php echo esc_url((string) $sec['featured_image_url']); ?>" alt="<?php echo esc_attr((string) $sec['title']); ?>" loading="lazy">
                                        <?php endif; ?>
                                        <?php if (!empty($sec['preview_video_html'])): ?>
                                            <?php echo $sec['preview_video_html']; ?>
                                        <?php endif; ?>
                                        <?php if (!empty($sec['meeting_time'])): ?>
                                            <p class="wpa-muted"><?php echo esc_html(sprintf(__('Live session: %s (%s)', 'wp-academy-core'), (string) $sec['meeting_time'], (string) $sec['meeting_timezone'])); ?></p>
                                        <?php endif; ?>
                                        <?php if (!empty($sec['meeting_url'])): ?>
                                            <div class="wpa-topic-meeting">
                                                <a href="<?php echo esc_url((string) $sec['meeting_url']); ?>" class="wpa-btn" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Join live session', 'wp-academy-core'); ?></a>
                                            </div>
                                        <?php endif; ?>
                                        <ul class="wpa-curriculum-rows">
                                            <?php foreach ($sec['lessons'] as $lesson): ?>
                                                <li>
                                                    <span class="wpa-row-title">
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                                        <?php echo esc_html((string) $lesson['title']); ?>
                                                    </span>
                                                    <?php if ($lesson['pricing_mode'] === 'free'): ?>
                                                        <span class="wpa-pill wpa-pill-ok"><?php esc_html_e('Free Preview', 'wp-academy-core'); ?></span>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                            <?php if (!empty($sec['quiz'])): ?>
                                                <li>
                                                    <span class="wpa-row-title">
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                                                        <?php echo esc_html((string) $sec['quiz']['title']); ?>
                                                    </span>
                                                    <span class="wpa-pill"><?php esc_html_e('Quiz', 'wp-academy-core'); ?></span>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </div>

            <aside class="wpa-course-aside">
                <div class="wpa-enroll-card">
                    <?php if (!empty($ctx['thumb_url'])): ?>
                        <img src="<?php echo esc_url((string) $ctx['thumb_url']); ?>" alt="<?php echo esc_attr($title); ?>" class="wpa-enroll-thumb" width="640" height="360">
                    <?php else: ?>
                        <div class="wpa-enroll-thumb wpa-course-card-thumb-fallback" aria-hidden="true"><?php echo esc_html(mb_substr($title, 0, 28)); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($ctx['preview_video_html'])): ?>
                        <details class="wpa-course-preview">
                            <summary><?php esc_html_e('Watch course preview', 'wp-academy-core'); ?></summary>
                            <?php echo $ctx['preview_video_html']; ?>
                        </details>
                    <?php endif; ?>
                    <div class="wpa-enroll-body">
                        <div class="wpa-price-display">
                            <?php echo esc_html($priceLabel); ?>
                            <?php if ($hasSale): ?>
                                <del class="wpa-muted" style="font-size:15px;font-weight:400;margin-left:8px;"><?php echo esc_html($currency . ' ' . number_format($price, 2)); ?></del>
                            <?php endif; ?>
                        </div>

                        <?php if ($hasAccess): ?>
                            <a href="<?php echo esc_url((string) $ctx['learn_url']); ?>" class="wpa-btn wpa-btn-block"><?php esc_html_e('Continue Learning', 'wp-academy-core'); ?></a>
                        <?php elseif ($isFree): ?>
                            <?php if (is_user_logged_in()): ?>
                                <button type="button" class="wpa-btn wpa-btn-block" data-wpa-enroll-free data-course-id="<?php echo esc_attr((string) $ctx['course_id']); ?>">
                                    <?php esc_html_e('Enroll for Free', 'wp-academy-core'); ?>
                                </button>
                            <?php else: ?>
                                <a href="<?php echo esc_url((string) $ctx['login_url']); ?>" class="wpa-btn wpa-btn-block"><?php esc_html_e('Log In to Enroll', 'wp-academy-core'); ?></a>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="<?php echo esc_url((string) $ctx['checkout_url']); ?>" class="wpa-btn wpa-btn-block"><?php esc_html_e('Buy Course', 'wp-academy-core'); ?></a>
                        <?php endif; ?>

                        <ul class="wpa-includes-list">
                            <li><?php echo esc_html(sprintf(__('%d structured topics', 'wp-academy-core'), (int) ($ctx['section_count'] ?? 0))); ?></li>
                            <li><?php echo esc_html(sprintf(__('%d lessons included', 'wp-academy-core'), (int) ($ctx['lesson_count'] ?? 0))); ?></li>
                            <?php if (!empty($ctx['quiz_count'])): ?>
                                <li><?php echo esc_html(sprintf(__('%d quizzes included', 'wp-academy-core'), (int) $ctx['quiz_count'])); ?></li>
                            <?php endif; ?>
                            <?php if (!empty($ctx['cert_enabled'])): ?>
                                <li><?php esc_html_e('Certificate of completion', 'wp-academy-core'); ?></li>
                            <?php endif; ?>
                        </ul>
                        <?php if (!empty($ctx['categories']) || !empty($ctx['tags'])): ?>
                            <div style="margin-top:14px;font-size:13px;" class="wpa-muted">
                                <?php if (!empty($ctx['categories'])): ?>
                                    <div><strong><?php esc_html_e('Categories:', 'wp-academy-core'); ?></strong> <?php echo esc_html(implode(', ', $ctx['categories'])); ?></div>
                                <?php endif; ?>
                                <?php if (!empty($ctx['tags'])): ?>
                                    <div><strong><?php esc_html_e('Tags:', 'wp-academy-core'); ?></strong> <?php echo esc_html(implode(', ', $ctx['tags'])); ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </aside>
        </div>
    </main>

    <footer class="wpa-footer">
        <div class="wpa-container">
            <span><?php echo esc_html(get_bloginfo('name')); ?></span>
        </div>
    </footer>
</div>
<?php wp_footer(); ?>
</body>
</html>
