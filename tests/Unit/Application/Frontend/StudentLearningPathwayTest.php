<?php
/**
 * Student Learning Pathway Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Frontend
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Frontend;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Frontend\StudentLearningPathway;
use WPAcademy\Application\Course\CourseService;
use WPAcademy\Application\Lesson\LessonService;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Application\Enrollment\EnrollmentService;
use WPAcademy\Application\Access\AccessManager;
use WPAcademy\Application\Content\ContentStructureResolver;
use WPAcademy\Application\Completion\CourseCompletionService;
use WPAcademy\Domain\Enrollment\Enrollment;
use WPAcademy\Domain\Course\Course;
use WPAcademy\Domain\Lesson\Lesson;
use WPAcademy\Domain\Section\Section;
use WPAcademy\Domain\Completion\Completion;

class StudentLearningPathwayTest extends TestCase
{
    private $enrollmentService;
    private $courseService;
    private $lessonService;
    private $progressService;
    private $accessManager;
    private $structureResolver;
    private $completionService;
    private $quizService;
    private $quizAttemptService;
    private $questionService;
    private $questionOptionService;
    private $pathway;

    protected function setUp(): void
    {
        $this->enrollmentService = $this->createMock(EnrollmentService::class);
        $this->courseService = $this->createMock(CourseService::class);
        $this->lessonService = $this->createMock(LessonService::class);
        $this->progressService = $this->createMock(ProgressService::class);
        $this->accessManager = $this->createMock(AccessManager::class);
        $this->structureResolver = $this->createMock(ContentStructureResolver::class);
        $this->completionService = $this->createMock(CourseCompletionService::class);
        $this->quizService = $this->createMock(\WPAcademy\Application\Quiz\QuizService::class);
        $this->quizAttemptService = $this->createMock(\WPAcademy\Application\Quiz\QuizAttemptService::class);
        $this->questionService = $this->createMock(\WPAcademy\Application\Quiz\QuestionService::class);
        $this->questionOptionService = $this->createMock(\WPAcademy\Application\Quiz\QuestionOptionService::class);

        $this->pathway = new StudentLearningPathway(
            $this->enrollmentService,
            $this->courseService,
            $this->lessonService,
            $this->progressService,
            $this->accessManager,
            $this->structureResolver,
            $this->completionService,
            $this->quizService,
            $this->quizAttemptService,
            $this->questionService,
            $this->questionOptionService
        );

        if (!function_exists('get_current_user_id')) {
            eval('function get_current_user_id() { global $mock_get_current_user_id; return $mock_get_current_user_id; }');
        }
        if (!function_exists('absint')) {
            eval('function absint($v) { return (int)$v; }');
        }
        if (!function_exists('esc_html')) {
            eval('function esc_html($s) { return htmlspecialchars((string)$s, ENT_QUOTES); }');
        }
        if (!function_exists('esc_html__')) {
            eval('function esc_html__($s, $d) { return htmlspecialchars((string)$s, ENT_QUOTES); }');
        }
        if (!function_exists('esc_url')) {
            eval('function esc_url($s) { return $s; }');
        }
        if (!function_exists('wp_kses_post')) {
            eval('function wp_kses_post($s) { return $s; }');
        }
        if (!function_exists('add_query_arg')) {
            eval('
                function add_query_arg() { 
                    $args = func_get_args(); 
                    if (is_array($args[0])) { return "?".http_build_query($args[0]); }
                    return "?".$args[0]."=".$args[1]; 
                }
            ');
        }
        if (!function_exists('remove_query_arg')) {
            eval('function remove_query_arg($key) { return ""; }');
        }

        global $mock_logged_in, $mock_get_current_user_id;
        $mock_logged_in = true;
        $mock_get_current_user_id = 1;
        $_GET = [];
        $GLOBALS['mock_wp_post_meta'] = [];
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['mock_wp_post_meta']);
        parent::tearDown();
    }

    public function testUnauthenticatedStudentIsRejected()
    {
        global $mock_logged_in;
        $mock_logged_in = false;

        $html = $this->pathway->renderShortcode([]);
        $this->assertStringContainsString('You must be logged in', $html);
    }

    public function testStudentCourseListUsesBulkCourseResolution()
    {
        $enrollment1 = new Enrollment(1, 10, 'active', new \DateTimeImmutable(), new \DateTimeImmutable(), new \DateTimeImmutable(), 1);
        $enrollment2 = new Enrollment(1, 20, 'active', new \DateTimeImmutable(), new \DateTimeImmutable(), new \DateTimeImmutable(), 2);

        $this->enrollmentService->expects($this->once())
            ->method('getEnrollmentsForStudent')
            ->with(1)
            ->willReturn([$enrollment1, $enrollment2]);

        $course1 = new Course(10, 'Course 1', 'Content 1', 99, false);
        $course2 = new Course(20, 'Course 2', 'Content 2', 99, false);

        // Assert no singular course lookup occurs
        $this->courseService->expects($this->never())->method('getCourse');
        
        $this->courseService->expects($this->once())
            ->method('getCoursesByIds')
            ->with([10, 20])
            ->willReturn([$course1, $course2]);

        $this->completionService->expects($this->once())
            ->method('getCompletionsForCourses')
            ->with(1, [10, 20])
            ->willReturn([]);

        $html = $this->pathway->renderShortcode([]);
        $this->assertStringContainsString('Course 1', $html);
        $this->assertStringContainsString('Course 2', $html);
    }

    public function testUnauthorizedCourseIsRejected()
    {
        $_GET['course_id'] = 10;
        
        $this->accessManager->expects($this->once())
            ->method('canAccessCourse')
            ->with(1, 10)
            ->willReturn(false);

        $html = $this->pathway->renderShortcode([]);
        $this->assertStringContainsString('ACCESS DENIED', $html);
    }

    public function testAuthorizedCourseLoadsAndUsesBulkLessonResolution()
    {
        $_GET['course_id'] = 10;
        
        $this->accessManager->expects($this->once())
            ->method('canAccessCourse')
            ->with(1, 10)
            ->willReturn(true);

        $course = new Course(10, 'Course 1', 'Content', 99, false);
        $this->courseService->expects($this->once())
            ->method('getCourse')
            ->with(10)
            ->willReturn($course);

        $section = new Section(10, 'Section 1', null, 1, null, null, 100);
        $this->structureResolver->expects($this->once())
            ->method('getSectionsForCourse')
            ->with(10)
            ->willReturn([$section]);

        $this->structureResolver->expects($this->once())
            ->method('getLessonsForSections')
            ->with([100])
            ->willReturn([100 => [201, 202]]);

        // Assert bulk Lesson retrieval is used, NOT singular getLesson inside loops
        $this->lessonService->expects($this->never())->method('getLesson');
        
        $lesson1 = new Lesson(201, 10, 'Lesson 201', 'Content', 99);
        $lesson2 = new Lesson(202, 10, 'Lesson 202', 'Content', 99);
        
        $this->lessonService->expects($this->once())
            ->method('getLessonsByIds')
            ->with([201, 202])
            ->willReturn([$lesson1, $lesson2]);

        $this->progressService->expects($this->once())
            ->method('getProgressForLessons')
            ->with(1, [201, 202])
            ->willReturn([]);

        $this->completionService->expects($this->once())
            ->method('getCompletionsForCourses')
            ->with(1, [10])
            ->willReturn([]);

        $html = $this->pathway->renderShortcode([]);
        
        $this->assertStringContainsString('Course 1', $html);
        $this->assertStringContainsString('Section 1', $html);
        $this->assertStringContainsString('Lesson 201', $html);
        $this->assertStringContainsString('Lesson 202', $html);
    }

    public function testIDORCourseAccessIsRejected()
    {
        // Testing that a user manipulating $_GET['course_id'] without actual access fails.
        // Already covered essentially by testUnauthorizedCourseIsRejected, but explicit.
        $_GET['course_id'] = 999;
        
        $this->accessManager->expects($this->once())
            ->method('canAccessCourse')
            ->with(1, 999)
            ->willReturn(false);

        $html = $this->pathway->renderShortcode([]);
        $this->assertStringContainsString('ACCESS DENIED', $html);
    }

    public function testRenderLessonProvidesNavigationAndContextWithoutNPlusOne()
    {
        $_GET['course_id'] = 10;
        $_GET['lesson_id'] = 202; // Current lesson is the middle one

        $this->structureResolver->expects($this->once())
            ->method('resolveCourseForLesson')
            ->with(202)
            ->willReturn(10);

        $this->accessManager->expects($this->any())
            ->method('canAccessLesson')
            ->willReturn(true);

        $course = new Course(10, 'Course Title', 'Content', 99, false);
        $this->courseService->expects($this->once())
            ->method('getCourse')
            ->with(10)
            ->willReturn($course);

        $section = new Section(10, 'Section Title', null, 1, null, null, 100);
        $this->structureResolver->expects($this->once())
            ->method('resolveSectionForLesson')
            ->with(202)
            ->willReturn($section);

        $currentLesson = new Lesson(202, 10, 'Current Lesson', 'Content', 99);
        $this->lessonService->expects($this->once())
            ->method('getLesson')
            ->with(202)
            ->willReturn($currentLesson);

        $this->progressService->expects($this->once())
            ->method('getProgressForLesson')
            ->with(1, 202)
            ->willReturn(null);

        $this->completionService->expects($this->once())
            ->method('getCompletionsForCourses')
            ->with(1, [10])
            ->willReturn([]);

        // Context structural fetch
        $this->structureResolver->expects($this->once())
            ->method('getSectionsForCourse')
            ->with(10)
            ->willReturn([$section]);

        // Bulk lesson resolution for navigation
        $this->structureResolver->expects($this->once())
            ->method('getLessonsForSections')
            ->with([100])
            ->willReturn([100 => [201, 202, 203]]);

        $prevLesson = new Lesson(201, 10, 'Previous Lesson', 'Content', 99);
        $nextLesson = new Lesson(203, 10, 'Next Lesson', 'Content', 99);

        $this->lessonService->expects($this->once())
            ->method('getLessonsByIds')
            ->with([201, 203])
            ->willReturn([$prevLesson, $nextLesson]);

        $html = $this->pathway->renderShortcode([]);
        
        $this->assertStringContainsString('Back to Course', $html); // Course Context
        $this->assertStringContainsString('Section Title', $html); // Section Context
        $this->assertStringContainsString('Current Lesson', $html); // Current Lesson
        $this->assertStringContainsString('Previous Lesson', $html); // Prev Navigation
        $this->assertStringContainsString('Next Lesson', $html); // Next Navigation
        $this->assertStringContainsString('wpa-progress-btn', $html); // Progress button class
        $this->assertStringContainsString('role="progressbar"', $html);
        $this->assertStringContainsString('0 of 3 lessons completed', $html);
    }

    public function testCourseViewShowsProgressBarAndSidebarVideoDuration(): void
    {
        $_GET['course_id'] = 10;

        $this->accessManager->method('canAccessCourse')->with(1, 10)->willReturn(true);
        $this->accessManager->method('canAccessLesson')->willReturn(true);

        $course = new Course(10, 'Course 1', 'Content', 99, false);
        $this->courseService->method('getCourse')->with(10)->willReturn($course);

        $section = new Section(10, 'Section 1', null, 1, null, null, 100);
        $this->structureResolver->method('getSectionsForCourse')->with(10)->willReturn([$section]);
        $this->structureResolver->method('getLessonsForSections')->with([100])->willReturn([100 => [201, 202]]);

        $lesson1 = new Lesson(201, 10, 'Intro Video', 'Content', 99);
        $lesson2 = new Lesson(202, 10, 'Reading Notes', 'Content', 99);
        $this->lessonService->method('getLessonsByIds')->with([201, 202])->willReturn([$lesson1, $lesson2]);

        $now = new \DateTimeImmutable();
        $completedProgress = new \WPAcademy\Domain\Progress\Progress(1, 201, 100, $now, $now, $now);
        $this->progressService->method('getProgressForLessons')->with(1, [201, 202])->willReturn([$completedProgress]);
        $this->completionService->method('getCompletionsForCourses')->with(1, [10])->willReturn([]);

        $GLOBALS['mock_wp_post_meta'][201]['_wp_academy_video_duration_seconds'] = [4520]; // 1h 15m 20s
        $GLOBALS['mock_wp_post_meta'][202]['_wp_academy_video_duration_seconds'] = [0];

        $html = $this->pathway->renderShortcode([]);

        $this->assertStringContainsString('aria-valuenow="50"', $html);
        $this->assertStringContainsString('50%', $html);
        $this->assertStringContainsString('1 of 2 lessons completed', $html);
        $this->assertStringContainsString('1h 15m 20s', $html);
        $this->assertStringContainsString('class="wpa-lesson-meta"', $html);
        $this->assertSame(1, substr_count($html, 'class="wpa-lesson-meta"'));
    }

    public function testLessonViewShowsVideoDurationUnderTitleAndCourseProgress(): void
    {
        $_GET['course_id'] = 10;
        $_GET['lesson_id'] = 202;

        $this->structureResolver->method('resolveCourseForLesson')->with(202)->willReturn(10);
        $this->accessManager->method('canAccessLesson')->willReturn(true);

        $course = new Course(10, 'Course Title', 'Content', 99, false);
        $this->courseService->method('getCourse')->with(10)->willReturn($course);

        $section = new Section(10, 'Section Title', null, 1, null, null, 100);
        $this->structureResolver->method('resolveSectionForLesson')->with(202)->willReturn($section);
        $this->structureResolver->method('getSectionsForCourse')->with(10)->willReturn([$section]);
        $this->structureResolver->method('getLessonsForSections')->with([100])->willReturn([100 => [201, 202, 203]]);

        $currentLesson = new Lesson(202, 10, 'Deep Dive Lesson', 'Content', 99);
        $this->lessonService->method('getLesson')->with(202)->willReturn($currentLesson);
        $this->lessonService->method('getLessonsByIds')->willReturn([
            new Lesson(201, 10, 'Previous Lesson', 'Content', 99),
            new Lesson(203, 10, 'Next Lesson', 'Content', 99),
        ]);

        $this->progressService->method('getProgressForLesson')->with(1, 202)->willReturn(null);
        $now = new \DateTimeImmutable();
        $done = new \WPAcademy\Domain\Progress\Progress(1, 201, 100, $now, $now, $now);
        $this->progressService->method('getProgressForLessons')->with(1, [201, 202, 203])->willReturn([$done]);
        $this->completionService->method('getCompletionsForCourses')->with(1, [10])->willReturn([]);

        $GLOBALS['mock_wp_post_meta'][202]['_wp_academy_video_duration_seconds'] = [750]; // 12m 30s

        $html = $this->pathway->renderShortcode([]);

        $this->assertStringContainsString('Video duration: 12m 30s', $html);
        $this->assertStringContainsString('class="wpa-lesson-duration"', $html);
        $this->assertStringContainsString('aria-valuenow="33"', $html);
        $this->assertStringContainsString('1 of 3 lessons completed', $html);
        $this->assertStringNotContainsString('▶️', $html);
        $this->assertStringNotContainsString('📄', $html);
        $this->assertStringNotContainsString('🔒', $html);
    }
}
