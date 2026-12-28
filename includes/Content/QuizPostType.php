<?php
/**
 * Quiz Post Type.
 *
 * @package WPAcademy\Content
 */

declare(strict_types=1);

namespace WPAcademy\Content;

class QuizPostType
{
    public const POST_TYPE = 'wp_academy_quiz';

    /**
     * Register the Custom Post Type.
     *
     * @return void
     */
    public function register(): void
    {
        $labels = [
            'name'               => 'Quizzes',
            'singular_name'      => 'Quiz',
            'menu_name'          => 'Quizzes',
            'name_admin_bar'     => 'Quiz',
            'add_new'            => 'Add New',
            'add_new_item'       => 'Add New Quiz',
            'new_item'           => 'New Quiz',
            'edit_item'          => 'Edit Quiz',
            'view_item'          => 'View Quiz',
            'all_items'          => 'All Quizzes',
            'search_items'       => 'Search Quizzes',
            'not_found'          => 'No quizzes found.',
            'not_found_in_trash' => 'No quizzes found in Trash.',
        ];

        $args = [
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => 'wp-academy-dashboard',
            'query_var'          => true,
            'rewrite'            => ['slug' => 'academy-quiz'],
            'capability_type'    => ['academy_course', 'academy_courses'],
            'map_meta_cap'       => true,
            'capabilities'       => [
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
            'has_archive'        => true,
            'hierarchical'       => false,
            'menu_position'      => null,
            'supports'           => ['title', 'editor', 'author', 'thumbnail', 'revisions'],
        ];

        register_post_type(self::POST_TYPE, $args);
    }
}
