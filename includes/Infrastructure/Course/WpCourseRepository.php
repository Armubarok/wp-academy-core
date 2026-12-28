<?php
/**
 * WP Course Repository.
 *
 * @package WPAcademy\Infrastructure\Course
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Course;

use WPAcademy\Domain\Course\Course;
use WPAcademy\Domain\Course\CourseRepositoryInterface;

class WpCourseRepository implements CourseRepositoryInterface
{
    private const POST_TYPE = 'wp_academy_course';
    private const META_CERT_ENABLED = '_wp_academy_certificate_enabled';

    /**
     * Find a Course by ID.
     *
     * @param int $id
     * @return Course|null
     */
    public function findById(int $id): ?Course
    {
        $post = get_post($id);

        if (!$post || $post->post_type !== self::POST_TYPE || $post->post_status === 'trash') {
            return null;
        }

        return $this->mapPostToCourse($post);
    }

    /**
     * Find Courses by their IDs.
     *
     * @param int[] $ids
     * @return Course[]
     */
    public function findByIds(array $ids): array
    {
        $cleanIds = array_filter(array_map('absint', $ids));
        $cleanIds = array_unique($cleanIds);
        
        if (empty($cleanIds)) {
            return [];
        }

        // Apply a sensible maximum ID count (e.g. 100)
        $cleanIds = array_slice($cleanIds, 0, 100);

        $args = [
            'post_type'      => self::POST_TYPE,
            'post_status'    => 'any',
            'post__in'       => $cleanIds,
            'posts_per_page' => count($cleanIds),
            'orderby'        => 'post__in',
        ];

        $posts = get_posts($args);

        $courses = [];
        foreach ($posts as $post) {
            if ($post->post_status !== 'trash') {
                $courses[] = $this->mapPostToCourse($post);
            }
        }

        return $courses;
    }

    /**
     * Find published Courses with pagination.
     *
     * @param int $limit
     * @param int $offset
     * @return Course[]
     */
    public function findPublished(int $limit = 20, int $offset = 0): array
    {
        $safeLimit = max(1, min(100, $limit));
        $safeOffset = max(0, $offset);

        $posts = get_posts([
            'post_type'      => self::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => $safeLimit,
            'offset'         => $safeOffset,
            'orderby'        => 'ID',
            'order'          => 'DESC',
        ]);

        $courses = [];
        foreach ($posts as $post) {
            if ($post instanceof \WP_Post && (int) $post->post_author > 0) {
                $courses[] = $this->mapPostToCourse($post);
            }
        }

        return $courses;
    }

    /**
     * Count published Courses.
     *
     * @return int
     */
    public function countPublished(): int
    {
        $counts = wp_count_posts(self::POST_TYPE);
        return isset($counts->publish) ? (int) $counts->publish : 0;
    }

    /**
     * Create a new Course.
     *
     * @param Course $course
     * @return Course
     */
    public function create(Course $course): Course
    {
        $postId = wp_insert_post([
            'post_title'   => $course->getTitle(),
            'post_content' => $course->getContent(),
            'post_type'    => self::POST_TYPE,
            'post_status'  => 'publish', // Or draft based on broader logic, assuming publish for MVP
            'post_author'  => $course->getInstructorId()
        ], true);

        if (is_wp_error($postId)) {
            throw new \RuntimeException("Failed to create course: " . $postId->get_error_message());
        }

        update_post_meta($postId, self::META_CERT_ENABLED, $course->isCertificateEnabled() ? '1' : '0');

        return new Course(
            $postId,
            $course->getTitle(),
            $course->getContent(),
            $course->getInstructorId(),
            $course->isCertificateEnabled()
        );
    }

    /**
     * Update an existing Course.
     *
     * @param Course $course
     * @return void
     */
    public function update(Course $course): void
    {
        $post = get_post($course->getId());
        if (!$post || $post->post_type !== self::POST_TYPE) {
            throw new \RuntimeException("Course not found or invalid post type.");
        }

        $result = wp_update_post([
            'ID'           => $course->getId(),
            'post_title'   => $course->getTitle(),
            'post_content' => $course->getContent(),
            'post_author'  => $course->getInstructorId()
        ], true);

        if (is_wp_error($result)) {
            throw new \RuntimeException("Failed to update course: " . $result->get_error_message());
        }

        update_post_meta($course->getId(), self::META_CERT_ENABLED, $course->isCertificateEnabled() ? '1' : '0');
    }

    /**
     * Map WP_Post to Course domain entity.
     *
     * @param \WP_Post $post
     * @return Course
     */
    private function mapPostToCourse(\WP_Post $post): Course
    {
        $certEnabledMeta = get_post_meta($post->ID, self::META_CERT_ENABLED, true);
        $certificateEnabled = $certEnabledMeta === '1';

        return new Course(
            $post->ID,
            $post->post_title,
            $post->post_content,
            (int) $post->post_author,
            $certificateEnabled
        );
    }
}
