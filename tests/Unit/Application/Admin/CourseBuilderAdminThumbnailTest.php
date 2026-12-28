<?php
/**
 * Tests for Course Builder course featured image validation and persistence.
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

class CourseBuilderAdminThumbnailTest extends TestCase
{
    private CourseBuilderAdmin $courseBuilderAdmin;

    protected function setUp(): void
    {
        if (!function_exists('check_ajax_referer')) {
            eval('function check_ajax_referer($action = -1, $query_arg = false, $stop = true) { return 1; }');
        }
        if (!function_exists('wp_unslash')) {
            eval('function wp_unslash($val) { return $val; }');
        }
        if (!function_exists('sanitize_textarea_field')) {
            eval('function sanitize_textarea_field($val) { return (string) $val; }');
        }
        if (!function_exists('get_post_mime_type')) {
            eval('function get_post_mime_type($post = null) { $id = (int) $post; return $GLOBALS["mock_post_mime_types"][$id] ?? false; }');
        }
        if (!function_exists('set_post_thumbnail')) {
            eval('function set_post_thumbnail($post, $thumbnail_id) { $GLOBALS["mock_set_post_thumbnails"][(int) $post] = (int) $thumbnail_id; return true; }');
        }
        if (!function_exists('delete_post_thumbnail')) {
            eval('function delete_post_thumbnail($post) { $GLOBALS["mock_deleted_post_thumbnails"][] = (int) $post; unset($GLOBALS["mock_set_post_thumbnails"][(int) $post]); return true; }');
        }
        if (!function_exists('get_post_thumbnail_id')) {
            eval('function get_post_thumbnail_id($post = null) { return (int) ($GLOBALS["mock_set_post_thumbnails"][(int) $post] ?? 0); }');
        }
        if (!function_exists('wp_get_attachment_image_url')) {
            eval('function wp_get_attachment_image_url($attachment_id, $size = "thumbnail", $icon = false) { return $GLOBALS["mock_attachment_image_urls"][(int) $attachment_id] ?? false; }');
        }

        $sectionService = $this->createMock(SectionService::class);
        $sectionService->method('getSectionsByCourse')->willReturn([]);

        $templateService = $this->createMock(CertificateTemplateService::class);
        $templateService->method('findAll')->willReturn([]);

        $enrollmentService = $this->createMock(EnrollmentService::class);
        $enrollmentService->method('getEnrollmentsForCourse')->willReturn([]);

        $this->courseBuilderAdmin = new CourseBuilderAdmin(
            $this->createMock(InstructorAuthorization::class),
            $sectionService,
            $this->createMock(QuizService::class),
            $this->createMock(QuestionService::class),
            $this->createMock(QuestionOptionService::class),
            $templateService,
            $enrollmentService
        );

        $_POST = [
            'nonce' => 'valid_nonce',
            'course_id' => '0',
            'title' => 'New Course',
            'status' => 'draft',
            'pricing_mode' => 'free',
        ];
        $GLOBALS['mock_current_user_can'] = true;
        $GLOBALS['mock_wp_post_meta'] = [];
        $GLOBALS['mock_post_mime_types'] = [];
        $GLOBALS['mock_set_post_thumbnails'] = [];
        $GLOBALS['mock_deleted_post_thumbnails'] = [];
        $GLOBALS['mock_attachment_image_urls'] = [];
        $GLOBALS['mock_get_post'] = static function (int $postId): object {
            return (object) [
                'ID' => $postId,
                'post_type' => CoursePostType::SLUG,
                'post_title' => 'New Course',
                'post_content' => '',
                'post_excerpt' => '',
                'post_status' => 'draft',
                'post_author' => 1,
            ];
        };
    }

    protected function tearDown(): void
    {
        $_POST = [];
        unset(
            $GLOBALS['mock_current_user_can'],
            $GLOBALS['mock_wp_post_meta'],
            $GLOBALS['mock_post_mime_types'],
            $GLOBALS['mock_set_post_thumbnails'],
            $GLOBALS['mock_deleted_post_thumbnails'],
            $GLOBALS['mock_attachment_image_urls'],
            $GLOBALS['mock_get_post']
        );
        parent::tearDown();
    }

    public function testRejectsNonScalarThumbnailId(): void
    {
        $_POST['thumbnail_id'] = ['invalid'];

        try {
            $this->courseBuilderAdmin->ajaxSaveCourse();
            $this->fail('Expected ajaxSaveCourse to reject non-scalar thumbnail_id.');
        } catch (\Exception $e) {
            $this->assertSame('JSON Error: Select a valid featured image.', $e->getMessage());
        }

        $this->assertSame([], $GLOBALS['mock_set_post_thumbnails']);
    }

    public function testRejectsNonImageThumbnailAttachment(): void
    {
        $_POST['thumbnail_id'] = '55';
        $GLOBALS['mock_post_mime_types'][55] = 'application/pdf';

        try {
            $this->courseBuilderAdmin->ajaxSaveCourse();
            $this->fail('Expected ajaxSaveCourse to reject non-image thumbnail attachment.');
        } catch (\Exception $e) {
            $this->assertSame(
                'JSON Error: Select an image from the Media Library that you are allowed to use.',
                $e->getMessage()
            );
        }

        $this->assertSame([], $GLOBALS['mock_set_post_thumbnails']);
    }

    public function testSavesValidImageThumbnailForNewCourse(): void
    {
        $_POST['thumbnail_id'] = '77';
        $GLOBALS['mock_post_mime_types'][77] = 'image/webp';
        $GLOBALS['mock_attachment_image_urls'][77] = 'http://example.com/uploads/course-cover.webp';

        try {
            $this->courseBuilderAdmin->ajaxSaveCourse();
            $this->fail('Expected wp_send_json_success exception from test stub.');
        } catch (\Exception $e) {
            $this->assertStringStartsWith('JSON Success: ', $e->getMessage());
            $payload = json_decode(substr($e->getMessage(), strlen('JSON Success: ')), true);
            $this->assertSame(77, $payload['course']['thumbnail_id']);
            $this->assertSame('http://example.com/uploads/course-cover.webp', $payload['course']['thumbnail_url']);
        }

        $this->assertSame(77, $GLOBALS['mock_set_post_thumbnails'][1]);
    }

    public function testClearsThumbnailWhenThumbnailIdIsZero(): void
    {
        $_POST['course_id'] = '1';
        $_POST['thumbnail_id'] = '0';
        $GLOBALS['mock_set_post_thumbnails'][1] = 77;

        try {
            $this->courseBuilderAdmin->ajaxSaveCourse();
            $this->fail('Expected wp_send_json_success exception from test stub.');
        } catch (\Exception $e) {
            $this->assertStringStartsWith('JSON Success: ', $e->getMessage());
            $payload = json_decode(substr($e->getMessage(), strlen('JSON Success: ')), true);
            $this->assertSame(0, $payload['course']['thumbnail_id']);
            $this->assertSame('', $payload['course']['thumbnail_url']);
        }

        $this->assertSame([1], $GLOBALS['mock_deleted_post_thumbnails']);
    }
}
