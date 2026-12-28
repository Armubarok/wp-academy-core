<?php
/**
 * Post Type Registrar.
 *
 * @package WPAcademy\Content
 */

declare(strict_types=1);

namespace WPAcademy\Content;

class PostTypeRegistrar
{
    private CoursePostType $coursePostType;
    private LessonPostType $lessonPostType;
    private QuizPostType $quizPostType;

    public function __construct(
        CoursePostType $coursePostType,
        LessonPostType $lessonPostType,
        QuizPostType $quizPostType
    ) {
        $this->coursePostType = $coursePostType;
        $this->lessonPostType = $lessonPostType;
        $this->quizPostType = $quizPostType;
    }

    /**
     * Hook into WordPress init.
     *
     * @return void
     */
    public function init(): void
    {
        add_action('init', [$this, 'registerPostTypes']);
    }

    /**
     * Register post types.
     *
     * @return void
     */
    public function registerPostTypes(): void
    {
        $this->coursePostType->register();
        $this->lessonPostType->register();
        $this->quizPostType->register();
    }
}
