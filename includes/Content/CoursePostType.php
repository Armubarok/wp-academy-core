<?php
/**
 * Course Custom Post Type.
 *
 * @package WPAcademy\Content
 */

declare(strict_types=1);

namespace WPAcademy\Content;

class CoursePostType
{
    public const SLUG = 'wp_academy_course';
    public const TAXONOMY_CATEGORY = 'wp_academy_course_category';
    public const TAXONOMY_TAG = 'wp_academy_course_tag';

    /**
     * Register the Course post type.
     *
     * @return void
     */
    public function register(): void
    {
        $args = [
            'labels'              => [
                'name'               => __('Courses', 'wp-academy-core'),
                'singular_name'      => __('Course', 'wp-academy-core'),
                'add_new'            => __('Add New', 'wp-academy-core'),
                'add_new_item'       => __('Add New Course', 'wp-academy-core'),
                'edit_item'          => __('Edit Course', 'wp-academy-core'),
                'new_item'           => __('New Course', 'wp-academy-core'),
                'view_item'          => __('View Course', 'wp-academy-core'),
                'search_items'       => __('Search Courses', 'wp-academy-core'),
                'not_found'          => __('No courses found', 'wp-academy-core'),
                'not_found_in_trash' => __('No courses found in Trash', 'wp-academy-core'),
                'parent_item_colon'  => __('Parent Course:', 'wp-academy-core'),
                'menu_name'          => __('Courses', 'wp-academy-core'),
            ],
            'public'              => true,
            'has_archive'         => true,
            'show_ui'             => true,
            'show_in_menu'        => 'wp-academy-dashboard',
            'show_in_rest'        => true,
            'supports'            => ['title', 'editor', 'author', 'thumbnail', 'revisions'],
            'rewrite'             => ['slug' => 'courses'],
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

        if (function_exists('register_taxonomy')) {
            $taxonomyCaps = [
                'manage_terms' => 'edit_academy_courses',
                'edit_terms'   => 'edit_academy_courses',
                'delete_terms' => 'edit_others_academy_courses',
                'assign_terms' => 'edit_academy_courses',
            ];

            register_taxonomy(self::TAXONOMY_CATEGORY, [self::SLUG], [
                'labels'            => [
                    'name'          => __('Course Categories', 'wp-academy-core'),
                    'singular_name' => __('Course Category', 'wp-academy-core'),
                    'search_items'  => __('Search Categories', 'wp-academy-core'),
                    'all_items'     => __('All Categories', 'wp-academy-core'),
                    'add_new_item'  => __('Add New Category', 'wp-academy-core'),
                    'new_item_name' => __('New Category Name', 'wp-academy-core'),
                    'menu_name'     => __('Categories', 'wp-academy-core'),
                ],
                'hierarchical'      => true,
                'public'            => true,
                'show_ui'           => true,
                'show_admin_column' => true,
                'show_in_rest'      => true,
                'rewrite'           => ['slug' => 'course-category'],
                'capabilities'      => $taxonomyCaps,
            ]);

            register_taxonomy(self::TAXONOMY_TAG, [self::SLUG], [
                'labels'            => [
                    'name'          => __('Course Tags', 'wp-academy-core'),
                    'singular_name' => __('Course Tag', 'wp-academy-core'),
                    'search_items'  => __('Search Tags', 'wp-academy-core'),
                    'all_items'     => __('All Tags', 'wp-academy-core'),
                    'add_new_item'  => __('Add New Tag', 'wp-academy-core'),
                    'new_item_name' => __('New Tag Name', 'wp-academy-core'),
                    'menu_name'     => __('Tags', 'wp-academy-core'),
                ],
                'hierarchical'      => false,
                'public'            => true,
                'show_ui'           => true,
                'show_admin_column' => false,
                'show_in_rest'      => true,
                'rewrite'           => ['slug' => 'course-tag'],
                'capabilities'      => $taxonomyCaps,
            ]);
        }
    }
}
