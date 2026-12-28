<?php
/**
 * Student Progress Controller Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Frontend
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Frontend;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Frontend\StudentProgressController;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Application\Access\AccessManager;
use WPAcademy\Application\Completion\CourseCompletionService;
use WPAcademy\Application\Content\ContentStructureResolver;
use WPAcademy\Domain\Progress\Progress;
use WPAcademy\Domain\Completion\Completion;

class StudentProgressControllerTest extends TestCase
{
    private $progressService;
    private $accessManager;
    private $completionService;
    private $structureResolver;
    private $controller;

    protected function setUp(): void
    {
        $this->progressService = $this->createMock(ProgressService::class);
        $this->accessManager = $this->createMock(AccessManager::class);
        $this->completionService = $this->createMock(CourseCompletionService::class);
        $this->structureResolver = $this->createMock(ContentStructureResolver::class);

        $this->controller = new StudentProgressController(
            $this->progressService,
            $this->accessManager,
            $this->completionService,
            $this->structureResolver
        );

        if (!function_exists('add_action')) {
            eval('function add_action() {}');
        }
        if (!function_exists('is_user_logged_in')) {
            eval('function is_user_logged_in() { global $mock_logged_in; return $mock_logged_in; }');
        }
        if (!function_exists('wp_verify_nonce')) {
            eval('function wp_verify_nonce($nonce, $action) { return $nonce === "valid_nonce"; }');
        }
        if (!function_exists('absint')) {
            eval('function absint($v) { return (int)$v; }');
        }
        if (!function_exists('get_current_user_id')) {
            eval('function get_current_user_id() { return 1; }');
        }
        if (!function_exists('wp_send_json_error')) {
            eval('function wp_send_json_error($data, $code) { throw new \Exception("JSON Error: " . $data["message"]); }');
        }
        if (!function_exists('wp_send_json_success')) {
            eval('function wp_send_json_success($data) { throw new \Exception("JSON Success: " . json_encode($data)); }');
        }

        global $mock_logged_in;
        $mock_logged_in = true;
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['nonce' => 'valid_nonce', 'lesson_id' => 10, 'percent' => 100];
    }

    public function testUnauthenticatedRequestIsRejected()
    {
        global $mock_logged_in;
        $mock_logged_in = false;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('JSON Error: Unauthenticated.');

        $this->controller->handleUpdateProgress();
    }

    public function testGetRequestIsRejected()
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('JSON Error: Method not allowed.');

        $this->controller->handleUpdateProgress();
    }

    public function testInvalidNonceIsRejected()
    {
        $_POST['nonce'] = 'invalid_nonce';

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('JSON Error: Invalid or missing nonce.');

        $this->controller->handleUpdateProgress();
    }

    public function testUnauthorizedLessonIsRejected()
    {
        $this->accessManager->expects($this->once())
            ->method('canAccessLesson')
            ->with(1, 10)
            ->willReturn(false);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('JSON Error: ACCESS DENIED.');

        $this->controller->handleUpdateProgress();
    }

    public function testSuccessfulProgressUpdate()
    {
        $this->accessManager->expects($this->once())
            ->method('canAccessLesson')
            ->with(1, 10)
            ->willReturn(true);

        $progress = $this->createMock(Progress::class);
        $progress->method('getProgressPercent')->willReturn(100);

        $this->progressService->expects($this->once())
            ->method('updateProgress')
            ->with(1, 10, 100)
            ->willReturn($progress);

        $this->structureResolver->expects($this->once())
            ->method('resolveCourseForLesson')
            ->with(10)
            ->willReturn(5);

        $completion = $this->createMock(Completion::class);
        $this->completionService->expects($this->once())
            ->method('evaluateCourseCompletion')
            ->with(1, 5)
            ->willReturn($completion);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('JSON Success: {"progress":100,"course_completed":true}');

        $this->controller->handleUpdateProgress();
    }
}
