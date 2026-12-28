<?php
/**
 * Instructor Authorization.
 *
 * @package WPAcademy\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Application\Admin;

use WPAcademy\Domain\Section\SectionRepositoryInterface;

class InstructorAuthorization
{
    private ?SectionRepositoryInterface $sectionRepository;

    public function __construct(?SectionRepositoryInterface $sectionRepository = null)
    {
        $this->sectionRepository = $sectionRepository;
    }

    /**
     * Authorize an instructor to access a resource.
     *
     * @param int $postId
     * @param string $expectedPostType
     * @return void
     */
    public function authorize(int $postId, string $expectedPostType): void
    {
        if ($expectedPostType === 'wp_academy_section') {
            if (!$this->sectionRepository) {
                wp_die(esc_html__('Section repository not configured.', 'wp-academy-core'));
            }
            $section = $this->sectionRepository->find($postId);
            if (!$section) {
                wp_die(esc_html__('Invalid section.', 'wp-academy-core'));
            }
            // Authorize the parent course
            $this->authorize($section->getCourseId(), 'wp_academy_course');
            return;
        }

        $post = get_post($postId);
        
        if (!$post || $post->post_type !== $expectedPostType) {
            wp_die(esc_html__('Invalid resource.', 'wp-academy-core'));
        }

        if ((int) $post->post_author !== get_current_user_id() && !current_user_can('edit_others_academy_courses')) {
            wp_die(esc_html__('You are not allowed to access this resource.', 'wp-academy-core'));
        }
    }
}
