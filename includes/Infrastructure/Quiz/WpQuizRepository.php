<?php
/**
 * WP Quiz Repository.
 *
 * @package WPAcademy\Infrastructure\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Quiz;

use WPAcademy\Domain\Quiz\Quiz;
use WPAcademy\Domain\Quiz\QuizRepositoryInterface;

class WpQuizRepository implements QuizRepositoryInterface
{
    private const POST_TYPE = 'wp_academy_quiz';
    private const META_SECTION_ID = '_wp_academy_section_id';
    private const META_PASS_PERCENTAGE = '_wp_academy_pass_percentage';
    private const META_ATTEMPT_LIMIT = '_wp_academy_attempt_limit';
    private const META_SORT_ORDER = '_wp_academy_sort_order';

    /**
     * Find a Quiz by ID.
     *
     * @param int $id
     * @return Quiz|null
     */
    public function findById(int $id): ?Quiz
    {
        $post = get_post($id);

        if (!$post || $post->post_type !== self::POST_TYPE || $post->post_status === 'trash') {
            return null;
        }

        return $this->mapPostToQuiz($post);
    }

    /**
     * Find all quizzes for a specific section.
     *
     * @param int $sectionId
     * @return Quiz[]
     */
    public function findBySectionId(int $sectionId): array
    {
        return $this->findBySectionIds([$sectionId]);
    }

    /**
     * Find all quizzes for multiple sections.
     *
     * @param int[] $sectionIds
     * @return Quiz[]
     */
    public function findBySectionIds(array $sectionIds): array
    {
        $cleanIds = array_filter(array_map('absint', $sectionIds));
        if (empty($cleanIds)) {
            return [];
        }

        $posts = get_posts([
            'post_type'      => self::POST_TYPE,
            'meta_query'     => [
                [
                    'key'     => self::META_SECTION_ID,
                    'value'   => $cleanIds,
                    'compare' => 'IN'
                ]
            ],
            'post_status'    => 'publish', // Use publish to avoid trash
            'posts_per_page' => -1
        ]);

        $quizzes = [];
        foreach ($posts as $post) {
            $quizzes[] = $this->mapPostToQuiz($post);
        }

        return $quizzes;
    }

    /**
     * Create a new Quiz.
     *
     * @param Quiz $quiz
     * @return Quiz
     */
    public function create(Quiz $quiz): Quiz
    {
        $postId = wp_insert_post([
            'post_title'   => 'Quiz', // Default title, typically managed outside the entity or passed in. Domain Quiz only has ID/Section/etc.
            'post_type'    => self::POST_TYPE,
            'post_status'  => 'publish'
        ], true);

        if (is_wp_error($postId)) {
            throw new \RuntimeException("Failed to create quiz: " . $postId->get_error_message());
        }

        update_post_meta($postId, self::META_SECTION_ID, $quiz->getSectionId());
        update_post_meta($postId, self::META_PASS_PERCENTAGE, $quiz->getPassPercentage());
        update_post_meta($postId, self::META_ATTEMPT_LIMIT, $quiz->getAttemptLimit() !== null ? $quiz->getAttemptLimit() : -1);
        update_post_meta($postId, self::META_SORT_ORDER, $quiz->getSortOrder());

        return new Quiz(
            $postId,
            $quiz->getSectionId(),
            $quiz->getPassPercentage(),
            $quiz->getAttemptLimit(),
            $quiz->getSortOrder()
        );
    }

    /**
     * Update an existing Quiz.
     *
     * @param Quiz $quiz
     * @return void
     */
    public function update(Quiz $quiz): void
    {
        $post = get_post($quiz->getId());
        if (!$post || $post->post_type !== self::POST_TYPE) {
            throw new \RuntimeException("Quiz not found or invalid post type.");
        }

        update_post_meta($quiz->getId(), self::META_SECTION_ID, $quiz->getSectionId());
        update_post_meta($quiz->getId(), self::META_PASS_PERCENTAGE, $quiz->getPassPercentage());
        update_post_meta($quiz->getId(), self::META_ATTEMPT_LIMIT, $quiz->getAttemptLimit() !== null ? $quiz->getAttemptLimit() : -1);
        update_post_meta($quiz->getId(), self::META_SORT_ORDER, $quiz->getSortOrder());
    }

    /**
     * Map WP_Post to Quiz domain entity.
     *
     * @param \WP_Post $post
     * @return Quiz
     */
    private function mapPostToQuiz(\WP_Post $post): Quiz
    {
        $sectionId = (int) get_post_meta($post->ID, self::META_SECTION_ID, true);
        $passPercentage = (int) get_post_meta($post->ID, self::META_PASS_PERCENTAGE, true);
        
        $attemptLimitMeta = (int) get_post_meta($post->ID, self::META_ATTEMPT_LIMIT, true);
        $attemptLimit = $attemptLimitMeta === -1 ? null : $attemptLimitMeta;

        $sortOrder = (int) get_post_meta($post->ID, self::META_SORT_ORDER, true);

        return new Quiz(
            $post->ID,
            $sectionId,
            $passPercentage,
            $attemptLimit,
            $sortOrder
        );
    }
}
