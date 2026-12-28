<?php
/**
 * Lesson Custom Post Type.
 *
 * @package WPAcademy\Content
 */

declare(strict_types=1);

namespace WPAcademy\Content;

class LessonPostType
{
    public const SLUG = 'wp_academy_lesson';

    /**
     * Register the Lesson post type.
     *
     * @return void
     */
    public function register(): void
    {
        $args = [
            'labels'              => [
                'name'               => __('Lessons', 'wp-academy-core'),
                'singular_name'      => __('Lesson', 'wp-academy-core'),
                'add_new'            => __('Add New', 'wp-academy-core'),
                'add_new_item'       => __('Add New Lesson', 'wp-academy-core'),
                'edit_item'          => __('Edit Lesson', 'wp-academy-core'),
                'new_item'           => __('New Lesson', 'wp-academy-core'),
                'view_item'          => __('View Lesson', 'wp-academy-core'),
                'search_items'       => __('Search Lessons', 'wp-academy-core'),
                'not_found'          => __('No lessons found', 'wp-academy-core'),
                'not_found_in_trash' => __('No lessons found in Trash', 'wp-academy-core'),
                'parent_item_colon'  => __('Parent Lesson:', 'wp-academy-core'),
                'menu_name'          => __('Lessons', 'wp-academy-core'),
            ],
            'public'              => true,
            'show_ui'             => true,
            'show_in_menu'        => 'wp-academy-dashboard',
            'show_in_rest'        => true,
            'supports'            => ['title', 'editor', 'author', 'thumbnail', 'revisions'],
            'rewrite'             => ['slug' => 'lessons'],
            'capability_type'     => ['academy_course', 'academy_courses'],
            'map_meta_cap'        => true,
            'capabilities'        => [
                'edit_post'              => 'edit_academy_course',
                'read_post'              => 'read_academy_course',
                'delete_post'            => 'delete_academy_course',
                'edit_posts'             => 'edit_academy_courses',
                'edit_others_posts'      => 'edit_others_academy_courses',
                'publish_posts'          => 'publish_academy_courses',
                'read_private_posts'     => 'read_private_academy_courses',
                'delete_posts'           => 'delete_academy_courses',
                'delete_others_posts'    => 'delete_others_academy_courses',
                'delete_published_posts' => 'delete_published_academy_courses',
                'delete_private_posts'   => 'delete_private_academy_courses',
                'edit_published_posts'   => 'edit_published_academy_courses',
                'edit_private_posts'     => 'edit_private_academy_courses',
                'create_posts'           => 'edit_academy_courses',
            ],
        ];

        register_post_type(self::SLUG, $args);
    }
}
