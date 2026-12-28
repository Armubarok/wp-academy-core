<?php
/**
 * WP Lesson Repository.
 *
 * @package WPAcademy\Infrastructure\Lesson
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Lesson;

use WPAcademy\Domain\Lesson\Lesson;
use WPAcademy\Domain\Lesson\LessonRepositoryInterface;
use WPAcademy\Domain\Course\CourseRepositoryInterface;

class WpLessonRepository implements LessonRepositoryInterface
{
    private const POST_TYPE = 'wp_academy_lesson';
    private const META_COURSE_ID = '_wp_academy_course_id';
    
    private CourseRepositoryInterface $courseRepo;

    public function __construct(CourseRepositoryInterface $courseRepo)
    {
        $this->courseRepo = $courseRepo;
    }

    /**
     * Find a Lesson by ID.
     *
     * @param int $id
     * @return Lesson|null
     */
    public function findById(int $id): ?Lesson
    {
        $post = get_post($id);

        if (!$post || $post->post_type !== self::POST_TYPE || $post->post_status === 'trash') {
            return null;
        }

        return $this->mapPostToLesson($post);
    }

    /**
     * Find Lessons by their IDs.
     *
     * @param int[] $ids
     * @return Lesson[]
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

        // Preload courses to prevent N+1 in mapPostToLesson
        $courseIdsToLoad = [];
        foreach ($posts as $post) {
            $courseId = (int) get_post_meta($post->ID, self::META_COURSE_ID, true);
            if ($courseId > 0) {
                $courseIdsToLoad[] = $courseId;
            }
        }
        $courseIdsToLoad = array_unique($courseIdsToLoad);
        if (!empty($courseIdsToLoad)) {
            if (method_exists($this->courseRepo, 'findByIds')) {
                // Preload to WP cache by fetching them if possible.
                // Wait, courseRepo->findByIds doesn't cache statically unless WP_Query does it. 
                // We don't have an identity map in the repo.
                // Actually, WP object cache handles get_post/get_post_meta, so get_posts caches the objects.
                // findById uses get_post(), so if we load them with findByIds, they are in WP cache.
                $this->courseRepo->findByIds($courseIdsToLoad);
            }
        }

        $lessons = [];
        foreach ($posts as $post) {
            if ($post->post_status !== 'trash') {
                $lessons[] = $this->mapPostToLesson($post);
            }
        }

        return $lessons;
    }
    /**
     * Find all lessons for a specific course.
     *
     * @param int $courseId
     * @return Lesson[]
     */
    public function findByCourseId(int $courseId): array
    {
        $posts = get_posts([
            'post_type'  => self::POST_TYPE,
            'meta_key'   => self::META_COURSE_ID,
            'meta_value' => $courseId,
            'post_status'=> 'any',
            'posts_per_page' => -1
        ]);

        $lessons = [];
        foreach ($posts as $post) {
            $lessons[] = $this->mapPostToLesson($post);
        }

        return $lessons;
    }

    /**
     * Create a new Lesson.
     *
     * @param Lesson $lesson
     * @return Lesson
     */
    public function create(Lesson $lesson): Lesson
    {
        $postId = wp_insert_post([
            'post_title'   => $lesson->getTitle(),
            'post_content' => $lesson->getContent(),
            'post_type'    => self::POST_TYPE,
            'post_status'  => 'publish', // Or draft based on broader logic, assuming publish for MVP
            'post_author'  => $lesson->getInstructorId() // Keep synced with course
        ], true);

        if (is_wp_error($postId)) {
            throw new \RuntimeException("Failed to create lesson: " . $postId->get_error_message());
        }

        update_post_meta($postId, self::META_COURSE_ID, $lesson->getCourseId());

        return new Lesson(
            $postId,
            $lesson->getCourseId(),
            $lesson->getTitle(),
            $lesson->getContent(),
            $lesson->getInstructorId()
        );
    }

    /**
     * Update an existing Lesson.
     *
     * @param Lesson $lesson
     * @return void
     */
    public function update(Lesson $lesson): void
    {
        $post = get_post($lesson->getId());
        if (!$post || $post->post_type !== self::POST_TYPE) {
            throw new \RuntimeException("Lesson not found or invalid post type.");
        }

        $result = wp_update_post([
            'ID'           => $lesson->getId(),
            'post_title'   => $lesson->getTitle(),
            'post_content' => $lesson->getContent(),
            'post_author'  => $lesson->getInstructorId() // Keep synced with course
        ], true);

        if (is_wp_error($result)) {
            throw new \RuntimeException("Failed to update lesson: " . $result->get_error_message());
        }

        update_post_meta($lesson->getId(), self::META_COURSE_ID, $lesson->getCourseId());
    }

    /**
     * Map WP_Post to Lesson domain entity.
     *
     * @param \WP_Post $post
     * @return Lesson
     */
    private function mapPostToLesson(\WP_Post $post): Lesson
    {
        $courseId = (int) get_post_meta($post->ID, self::META_COURSE_ID, true);
        
        // Ownership boundary: Lesson inherits the instructor ID from the course it belongs to, 
        // to prevent forged ownership. If for some reason the DB is out of sync, we trust the Course's truth.
        // However, for efficiency, if we assume post_author on the Lesson is synced properly during creation/update,
        // we can just use $post->post_author. But the prompt emphasizes "Preserve ownership boundaries through the parent Course."
        
        // As a safeguard, we fetch the course. If course doesn't exist, we fallback or error.
        $course = $this->courseRepo->findById($courseId);
        $instructorId = $course ? $course->getInstructorId() : (int) $post->post_author;
        
        return new Lesson(
            $post->ID,
            $courseId,
            $post->post_title,
            $post->post_content,
            $instructorId
        );
    }
}
