=== WP Academy Core ===
Contributors: wpacademy
Tags: lms, learning, courses, lessons, education
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A modular Learning Management System plugin for WordPress.

== Description ==

WP Academy Core is a modular Learning Management System plugin for WordPress.

The system allows administrators and instructors to create online courses
consisting of multiple lessons, while allowing each lesson to be configured
as either free or paid.

A course can be purchased as a complete learning package, granting access
to all lessons within the course. Individual paid lessons can also be
purchased separately.

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/wp-academy-core/`.
2. Run `composer install` in the plugin directory.
3. Activate the plugin through the 'Plugins' screen in WordPress.

== Changelog ==

= 0.1.0 =
* Modular PSR-4 architecture across Core, Domain, Application, Infrastructure, REST, and WooCommerce layers.
* Database schema migrations (`002` through `013`) with idempotent version tracking.
* Courses, sections, lessons, enrollments, purchases, entitlements, progress, completions, quizzes, and PDF certificates (FPDI/TCPDF).
* Paginated public course REST endpoint (`GET /academy/v1/courses`), authenticated student REST endpoints (`/academy/v1/me/*`), and webhook endpoints.
* Student shortcodes (`[wp_academy_student_dashboard]`, `[wp_academy_learning_pathway]`), safe opt-in `uninstall.php`, Apache 2.2/2.4 certificate directory protection, and strict PHPStan level 2 compliance.
