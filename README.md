# WP Academy Core

A modular Learning Management System (LMS) plugin for WordPress built around PSR-4 architecture, strict separation of purchases vs. entitlements vs. progress, server-side quiz grading, PDF certificate generation, and optional WooCommerce integration.

## Architecture

- **`includes/Core/`**: plugin lifecycle (`Plugin`, `Activator`, `Deactivator`). `Plugin` is constructed via dependency injection (no singleton), and deactivation is non-destructive.
- **`includes/Domain/`**: pure entities and repository interfaces (`Course`, `Lesson`, `Section`, `Enrollment`, `Purchase`, `Entitlement`, `Progress`, `Completion`, `Quiz`, `Certificate`, `Configuration`).
- **`includes/Application/`**: application services, access control (`AccessManager`), WP Admin screens, metaboxes, and student frontend controllers/shortcodes.
- **`includes/Infrastructure/`**: WordPress/`$wpdb` repositories, migration runner (`MigrationManager`), FPDI/TCPDF certificate generator, and payment gateways.
- **`includes/Integrations/WooCommerce/`**: optional WooCommerce adapter (`WooCommerceAdapter`). Core LMS classes do not require WooCommerce.
- **`includes/REST/`**: REST API controllers under `/wp-json/academy/v1/` (`courses`, `courses/{id}`, `me/courses`, `me/quizzes`, `me/certificates`, `me/purchases`, `me/entitlements`, `webhooks/stripe`, `webhooks/airwallex`).
- **`database/migrations/`**: 13 schema migrations (`002` through `014`) tracked in `{$wpdb->prefix}academy_migrations`.

## Core LMS Invariants

- **Purchase != Access**: purchases record transactions; entitlements control access.
- **Access != Progress**: students can hold access without completing lessons.
- **Scoped purchases**: a lesson purchase unlocks only that lesson; a course purchase unlocks all lessons belonging to that course.
- **Free lessons**: accessible without purchase.
- **Opt-in uninstall**: `uninstall.php` removes tables, options, roles, and capabilities only when `wp_academy_remove_data_on_uninstall` is explicitly set to `1`.

## Course Media & Live Sessions

- Lessons support YouTube, Vimeo, WordPress-hosted video, and registered WordPress oEmbed providers. Video sources are stored separately from lesson text and rendered through the learner pathway.
- Courses and topics support featured images and preview videos. Topic media and scheduled learner join links are shown in the course curriculum.
- Connect the site-owner Zoom and Google accounts in **WP Academy → Meetings**. Zoom uses the `user:read:user` and `meeting:write:meeting` OAuth scopes; Google requires the Calendar API and Calendar event/account email access. Configure each OAuth app with the redirect URI shown on that settings page.
- Zoom meetings and Google Calendar events are created, updated, and removed with their topic. Only the learner join URL is stored for display; provider host/start URLs are not exposed to learners.
- Schema migration `014` runs automatically on plugin upgrade; no deactivation/reactivation is required.

## Course Builder Productivity

- Course Manager supports duplicating a course, importing a curriculum as a new draft, and exporting a curriculum as JSON or CSV. Duplicates receive new course, topic, lesson, quiz, question, and answer IDs; enrollment, purchase, progress, completion, issued-certificate, WooCommerce product, and external meeting data are not copied.
- Topic duplication copies its lessons, quizzes, questions, answers, media references, and order into a new topic. It does not create or copy Zoom or Google Meet events.
- Curriculum files use the `wp-academy-curriculum` format at schema version `1`. JSON stores nested course/topic/lesson/quiz data. CSV uses `course`, `topic`, `lesson`, and `quiz` rows; nested quiz questions and lesson materials are JSON-encoded in their respective CSV columns.
- Imports are limited to 5 MB, 100 topics, 500 combined lessons and quizzes, 100 questions per quiz, and 20 answer options per question. Each import creates a draft course with draft lessons and quizzes, and never overwrites the currently open course.
- Media is represented by URL, not an attachment ID, so files can move between sites. During import, URLs are matched to local Media Library attachments; unavailable references are skipped and reported. Certificate templates and external meeting sessions are not part of a curriculum file.
- In the builder, select up to 100 lessons to append up to 20 Media Library files to each lesson, replace the video source for all selected lessons, or do both. Learner material links pass through a login and lesson-access check. This does not change the public-access behavior of files that WordPress stores in a publicly served uploads directory.

## Shortcodes & Endpoints

- `[wp_academy_student_dashboard]`: student dashboard (courses, quiz results, certificates, purchase history).
- `[wp_academy_learning_pathway]`: course syllabus, lesson viewer, and quiz runner.
- `GET /wp-json/academy/v1/courses`: paginated list of published courses (`per_page` capped at `100`).
- `GET /wp-json/academy/v1/courses/{id}`: authenticated course detail guarded by `AccessManager`.
- `GET /wp-json/academy/v1/me/{courses|quizzes|certificates|purchases|entitlements}`: authenticated, isolated student collections.
- `certificate/verify/{uuid}`: public certificate verification endpoint.
- `wp_ajax_wpa_download_certificate`: authenticated PDF certificate download with ownership check, `realpath` containment, and `Cache-Control: private, no-store`.

## Requirements

- WordPress 6.0 or newer
- PHP 7.4 or newer (tested on PHP 8.2.33)
- Composer
- MySQL 8.0 or MariaDB 10.6+
- Optional: WooCommerce (tested with WooCommerce 11.0.1)

## Installation & Development

```bash
composer install
```

For production packaging, install without dev dependencies:

```bash
composer install --no-dev --optimize-autoloader
```

Run tests and static analysis:

```bash
vendor/bin/phpunit --configuration tests/phpunit.xml
vendor/bin/phpstan analyse --memory-limit=2G
```

For integration tests (requires MySQL running via `docker/integration/compose.yml` and a configured `wp-tests-config.php`):

```bash
vendor/bin/phpunit --configuration tests/phpunit-integration.xml
```

## Server Security Note for Certificates

Certificate templates and generated PDFs under `wp-content/uploads/wp-academy/{templates,issued}/` include Apache 2.2/2.4 `.htaccess` deny rules and silent `index.php` files. If you deploy on **Nginx**, add an equivalent `deny all;` location block for those directories because Nginx ignores `.htaccess`.

## License

GPL v2 or later.
