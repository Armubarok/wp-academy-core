<?php
/**
 * Admin Menu Registrar.
 *
 * @package WPAcademy\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Application\Admin;

class AdminMenuRegistrar
{
    private ?DashboardAdmin $dashboardAdmin;
    private ?StudentAdmin $studentAdmin;
    private ?ReportsAdmin $reportsAdmin;
    private ?ConfigurationAdmin $configurationAdmin;
    private ?AdminCertificateController $certificateAdmin;
    private ?CourseBuilderAdmin $courseBuilderAdmin;

    public function __construct(
        ?DashboardAdmin $dashboardAdmin = null,
        ?StudentAdmin $studentAdmin = null,
        ?ReportsAdmin $reportsAdmin = null,
        ?ConfigurationAdmin $configurationAdmin = null,
        ?AdminCertificateController $certificateAdmin = null,
        ?CourseBuilderAdmin $courseBuilderAdmin = null
    ) {
        $this->dashboardAdmin = $dashboardAdmin;
        $this->studentAdmin = $studentAdmin;
        $this->reportsAdmin = $reportsAdmin;
        $this->configurationAdmin = $configurationAdmin;
        $this->certificateAdmin = $certificateAdmin;
        $this->courseBuilderAdmin = $courseBuilderAdmin;
    }

    public function init(): void
    {
        add_action('admin_menu', [$this, 'registerMenus']);
    }

    public function registerMenus(): void
    {
        // Root Menu - Dashboard
        add_menu_page(
            esc_html__('WP Academy', 'wp-academy-core'),
            esc_html__('WP Academy', 'wp-academy-core'),
            'edit_academy_courses', // The minimum capability to see the root menu
            'wp-academy-dashboard',
            $this->dashboardAdmin ? [$this->dashboardAdmin, 'renderDashboard'] : [$this, 'renderDashboardPlaceholder'],
            'dashicons-welcome-learn-more',
            25
        );

        // Dashboard Submenu (same slug as parent)
        add_submenu_page(
            'wp-academy-dashboard',
            esc_html__('Dashboard', 'wp-academy-core'),
            esc_html__('Dashboard', 'wp-academy-core'),
            'edit_academy_courses',
            'wp-academy-dashboard',
            $this->dashboardAdmin ? [$this->dashboardAdmin, 'renderDashboard'] : [$this, 'renderDashboardPlaceholder']
        );

        // Modern Course Builder & Directory Submenus
        if ($this->courseBuilderAdmin) {
            add_submenu_page(
                'wp-academy-dashboard',
                esc_html__('Course Builder', 'wp-academy-core'),
                esc_html__('Course Builder', 'wp-academy-core'),
                'edit_academy_courses',
                'wp-academy-courses',
                [$this->courseBuilderAdmin, 'renderCoursesPage']
            );

            add_submenu_page(
                null,
                esc_html__('Course Builder', 'wp-academy-core'),
                esc_html__('Course Builder', 'wp-academy-core'),
                'edit_academy_courses',
                'wp-academy-course-builder',
                [$this->courseBuilderAdmin, 'renderBuilderPage']
            );
        }


        // Students Submenu
        add_submenu_page(
            'wp-academy-dashboard',
            esc_html__('Students', 'wp-academy-core'),
            esc_html__('Students', 'wp-academy-core'),
            'manage_academy_students',
            'wp-academy-students',
            $this->studentAdmin ? [$this->studentAdmin, 'renderStudentList'] : [$this, 'renderStudentsPlaceholder']
        );

        // Student Detail (Hidden submenu page)
        add_submenu_page(
            null, // Hide from menu
            esc_html__('Student Details', 'wp-academy-core'),
            esc_html__('Student Details', 'wp-academy-core'),
            'manage_academy_students',
            'wp-academy-student',
            $this->studentAdmin ? [$this->studentAdmin, 'renderStudentDetail'] : [$this, 'renderStudentsPlaceholder']
        );

        // Reports Submenu
        add_submenu_page(
            'wp-academy-dashboard',
            esc_html__('Reports', 'wp-academy-core'),
            esc_html__('Reports & Analytics', 'wp-academy-core'),
            'read_academy_reports',
            'wp-academy-reports',
            $this->reportsAdmin ? [$this->reportsAdmin, 'renderReportsPage'] : [$this, 'renderReportsPlaceholder']
        );

        // Settings Submenu
        add_submenu_page(
            'wp-academy-dashboard',
            esc_html__('Settings', 'wp-academy-core'),
            esc_html__('Settings', 'wp-academy-core'),
            'manage_academy_options',
            'wp-academy-configuration',
            $this->configurationAdmin ? [$this->configurationAdmin, 'renderConfigurationPage'] : [$this, 'renderConfigurationPlaceholder']
        );

        // Certificates Submenu
        if ($this->certificateAdmin) {
            add_submenu_page(
                'wp-academy-dashboard',
                esc_html__('Certificate Templates', 'wp-academy-core'),
                esc_html__('Certificates', 'wp-academy-core'),
                'manage_academy_options',
                'wp-academy-certificates',
                [$this->certificateAdmin, 'renderPage']
            );
        }
    }

    public function renderDashboardPlaceholder(): void
    {
        if (!current_user_can('edit_academy_courses')) {
            wp_die(esc_html__('You are not allowed to access this page.', 'wp-academy-core'));
        }
        echo '<div class="wrap"><h1>' . esc_html__('WP Academy Dashboard', 'wp-academy-core') . '</h1></div>';
    }

    public function renderStudentsPlaceholder(): void
    {
        if (!current_user_can('manage_academy_students')) {
            wp_die(esc_html__('You are not allowed to access this page.', 'wp-academy-core'));
        }
        echo '<div class="wrap"><h1>' . esc_html__('Students', 'wp-academy-core') . '</h1></div>';
    }

    public function renderReportsPlaceholder(): void
    {
        if (!current_user_can('read_academy_reports')) {
            wp_die(esc_html__('You are not allowed to access this page.', 'wp-academy-core'));
        }
        echo '<div class="wrap"><h1>' . esc_html__('Reports', 'wp-academy-core') . '</h1></div>';
    }

    public function renderConfigurationPlaceholder(): void
    {
        if (!current_user_can('manage_academy_options')) {
            wp_die(esc_html__('You are not allowed to access this page.', 'wp-academy-core'));
        }
        echo '<div class="wrap"><h1>' . esc_html__('Settings', 'wp-academy-core') . '</h1></div>';
    }
}
