<?php
/**
 * Shared modern admin shell layout for WP Academy admin screens.
 *
 * @package WPAcademy\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Application\Admin;

class AdminLayout
{
    /**
     * Render unified modern top navigation bar for WP Academy admin screens.
     */
    public static function renderHeader(string $activeSlug, string $title, string $subtitle = '', string $actionHtml = ''): void
    {
        $items = [
            ['slug' => 'wp-academy-dashboard',     'label' => 'Overview',     'cap' => 'edit_academy_courses'],
            ['slug' => 'wp-academy-courses',       'label' => 'Courses',      'cap' => 'edit_academy_courses'],
            ['slug' => 'wp-academy-students',      'label' => 'Students',     'cap' => 'manage_academy_students'],
            ['slug' => 'wp-academy-reports',       'label' => 'Reports',      'cap' => 'read_academy_reports'],
            ['slug' => 'wp-academy-certificates',  'label' => 'Certificates', 'cap' => 'manage_academy_options'],
            ['slug' => 'wp-academy-configuration', 'label' => 'Settings',     'cap' => 'manage_academy_options'],
        ];

        echo '<div class="wpa-app-shell">';
        echo '<div class="wpa-app-topbar">';
        echo '<div class="wpa-app-brand">';
        echo '<span class="wpa-app-mark" aria-hidden="true">W</span>';
        echo '<strong>WP Academy</strong>';
        echo '</div>';
        echo '<nav class="wpa-app-nav" aria-label="WP Academy navigation">';
        foreach ($items as $item) {
            if (!current_user_can($item['cap'])) {
                continue;
            }
            $isActive = ($activeSlug === $item['slug']) || ($activeSlug === 'wp-academy-course-builder' && $item['slug'] === 'wp-academy-courses') || ($activeSlug === 'wp-academy-student' && $item['slug'] === 'wp-academy-students');
            $cls = $isActive ? 'wpa-app-nav-link is-active' : 'wpa-app-nav-link';
            echo '<a href="' . esc_url(admin_url('admin.php?page=' . $item['slug'])) . '" class="' . esc_attr($cls) . '">' . esc_html($item['label']) . '</a>';
        }
        echo '</nav>';
        echo '</div>';

        echo '<div class="wpa-dashboard-header">';
        echo '<div class="wpa-header-content">';
        echo '<h1>' . esc_html($title) . '</h1>';
        if ($subtitle !== '') {
            echo '<p class="wpa-subtitle">' . esc_html($subtitle) . '</p>';
        }
        echo '</div>';
        if ($actionHtml !== '') {
            echo '<div class="wpa-header-actions">' . $actionHtml . '</div>';
        }
        echo '</div>';
        echo '<hr class="wp-header-end">';
        echo '</div>';
    }
}
