<?php
/**
 * Course Builder Admin Routing Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Admin;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Admin\CourseBuilderAdmin;
use WPAcademy\Application\Admin\InstructorAuthorization;
use WPAcademy\Application\Certificate\CertificateTemplateService;
use WPAcademy\Application\Enrollment\EnrollmentService;
use WPAcademy\Application\Quiz\QuestionOptionService;
use WPAcademy\Application\Quiz\QuestionService;
use WPAcademy\Application\Quiz\QuizService;
use WPAcademy\Application\Section\SectionService;
use WPAcademy\Content\CoursePostType;

class CourseBuilderAdminRoutingTest extends TestCase
{
    private CourseBuilderAdmin $courseBuilderAdmin;

    protected function setUp(): void
    {
        $this->courseBuilderAdmin = new CourseBuilderAdmin(
            $this->createMock(InstructorAuthorization::class),
            $this->createMock(SectionService::class),
            $this->createMock(QuizService::class),
            $this->createMock(QuestionService::class),
            $this->createMock(QuestionOptionService::class),
            $this->createMock(CertificateTemplateService::class),
            $this->createMock(EnrollmentService::class)
        );

        $_GET = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $GLOBALS['mock_current_user_can'] = true;
        unset($GLOBALS['mock_get_post']);
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['mock_current_user_can'], $GLOBALS['mock_get_post']);
        parent::tearDown();
    }

    public function testNativeCourseListRedirectsToCourseManager(): void
    {
        $_GET['post_type'] = CoursePostType::SLUG;
        $this->expectException(\Error::class);
        $this->expectExceptionMessage(
            'wp_safe_redirect called with location: http://example.com/wp-admin/admin.php?page=wp-academy-courses'
        );

        $this->courseBuilderAdmin->redirectCourseListToManager();
    }

    public function testNativeNewCourseRedirectsToBuilder(): void
    {
        $_GET['post_type'] = CoursePostType::SLUG;
        $this->expectException(\Error::class);
        $this->expectExceptionMessage(
            'wp_safe_redirect called with location: http://example.com/wp-admin/admin.php?page=wp-academy-course-builder'
        );

        $this->courseBuilderAdmin->redirectNewCourseToBuilder();
    }

    public function testNativeCourseEditRedirectsWithCourseId(): void
    {
        $_GET['post'] = '42';
        $_GET['action'] = 'edit';
        $GLOBALS['mock_get_post'] = static function (int $postId): object {
            return (object) ['ID' => $postId, 'post_type' => CoursePostType::SLUG];
        };
        $this->expectException(\Error::class);
        $this->expectExceptionMessage(
            'wp_safe_redirect called with location: http://example.com/wp-admin/admin.php?page=wp-academy-course-builder&course_id=42'
        );

        $this->courseBuilderAdmin->redirectEditCourseToBuilder();
    }

    public function testNonCourseAndPostRequestsAreNotRedirected(): void
    {
        $_GET['post_type'] = 'post';
        $this->courseBuilderAdmin->redirectNewCourseToBuilder();

        $_GET['post_type'] = CoursePostType::SLUG;
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $this->courseBuilderAdmin->redirectNewCourseToBuilder();

        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_GET = ['post' => '42', 'action' => 'edit'];
        $GLOBALS['mock_get_post'] = static function (int $postId): object {
            return (object) ['ID' => $postId, 'post_type' => 'post'];
        };
        $this->courseBuilderAdmin->redirectEditCourseToBuilder();

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $GLOBALS['mock_get_post'] = static function (int $postId): object {
            return (object) ['ID' => $postId, 'post_type' => CoursePostType::SLUG];
        };
        $this->courseBuilderAdmin->redirectEditCourseToBuilder();

        $GLOBALS['mock_current_user_can'] = false;
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_GET = ['post_type' => CoursePostType::SLUG];
        $this->courseBuilderAdmin->redirectNewCourseToBuilder();

        $this->assertTrue(true);
    }
}
