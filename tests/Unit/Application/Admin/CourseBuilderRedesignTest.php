<?php
/**
 * Tests for the 3-step Course Builder backend fields, validation, and serialization.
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

class CourseBuilderRedesignTest extends TestCase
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
        if (!function_exists('sanitize_title')) {
            eval('function sanitize_title($title) { return strtolower(trim(preg_replace("/[^a-zA-Z0-9-]+/", "-", (string) $title), "-")); }');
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
            'title' => 'Tafsir Surah Al-Kahf',
            'slug' => 'tafsir-al-kahf',
            'status' => 'publish',
            'visibility' => 'public',
            'pricing_mode' => 'paid',
            'price' => '80',
            'sale_price' => '60',
            'difficulty_level' => 'intermediate',
            'public_course' => '1',
            'qa_enabled' => '1',
            'drip_enabled' => '1',
            'what_will_learn' => "Understand key themes\nApply daily lessons",
            'target_audience' => 'Beginners',
            'duration_hours' => '4',
            'duration_minutes' => '35',
            'materials_included' => 'Slides PDF',
            'requirements' => 'Notebook',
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
                'post_title' => 'Tafsir Surah Al-Kahf',
                'post_name' => 'tafsir-al-kahf',
                'post_content' => '<p>Course details</p>',
                'post_excerpt' => 'Summary',
                'post_status' => 'publish',
                'post_author' => 1,
                'post_modified' => '2026-09-02 10:00:00',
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

    public function testSavesAllNewCourseOptionsAndOverviewFields(): void
    {
        try {
            $this->courseBuilderAdmin->ajaxSaveCourse();
            $this->fail('Expected JSON Success exception.');
        } catch (\Exception $e) {
            $this->assertStringStartsWith('JSON Success: ', $e->getMessage());
            $payload = json_decode(substr($e->getMessage(), strlen('JSON Success: ')), true);
            $course = $payload['course'];
            $this->assertSame('tafsir-al-kahf', $course['slug']);
            $this->assertSame('intermediate', $course['difficulty_level']);
            $this->assertTrue($course['public_course']);
            $this->assertTrue($course['qa_enabled']);
            $this->assertTrue($course['drip_enabled']);
            $this->assertSame(80.0, (float) $course['price']);
            $this->assertSame(60.0, (float) $course['sale_price']);
            $this->assertSame("Understand key themes\nApply daily lessons", $course['what_will_learn']);
            $this->assertSame('Beginners', $course['target_audience']);
            $this->assertSame(4, $course['duration_hours']);
            $this->assertSame(35, $course['duration_minutes']);
            $this->assertSame('Slides PDF', $course['materials_included']);
            $this->assertSame('Notebook', $course['requirements']);
            $this->assertSame('2nd September, 2026', $course['last_updated']);
            $this->assertSame('$', $payload['currency_symbol']);
        }
    }

    public function testRejectsSalePriceGreaterThanOrEqualRegularPrice(): void
    {
        $_POST['price'] = '80';
        $_POST['sale_price'] = '95';

        try {
            $this->courseBuilderAdmin->ajaxSaveCourse();
            $this->fail('Expected ajaxSaveCourse to reject invalid sale price.');
        } catch (\Exception $e) {
            $this->assertSame('JSON Error: Sale price must be lower than the regular price.', $e->getMessage());
        }
    }

    public function testRejectsPasswordProtectedVisibilityWithoutPassword(): void
    {
        $_POST['visibility'] = 'password';
        $_POST['post_password'] = '';

        try {
            $this->courseBuilderAdmin->ajaxSaveCourse();
            $this->fail('Expected ajaxSaveCourse to require a password.');
        } catch (\Exception $e) {
            $this->assertSame('JSON Error: Enter a password for a password-protected course.', $e->getMessage());
        }
    }

    public function testNormalizesInvalidDifficultyLevelToAll(): void
    {
        $_POST['difficulty_level'] = 'legendary';

        try {
            $this->courseBuilderAdmin->ajaxSaveCourse();
            $this->fail('Expected JSON Success exception.');
        } catch (\Exception $e) {
            $payload = json_decode(substr($e->getMessage(), strlen('JSON Success: ')), true);
            $this->assertSame('all', $payload['course']['difficulty_level']);
        }
    }
}
