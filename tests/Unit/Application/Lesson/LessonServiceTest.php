<?php
/**
 * Lesson Service Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Lesson
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Lesson;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Lesson\LessonService;
use WPAcademy\Application\Course\CourseService;
use WPAcademy\Domain\Lesson\Lesson;
use WPAcademy\Domain\Course\Course;
use WPAcademy\Domain\Lesson\LessonRepositoryInterface;

class LessonServiceTest extends TestCase
{
    private $repositoryMock;
    private $courseServiceMock;
    private $lessonService;

    protected function setUp(): void
    {
        $this->repositoryMock = $this->createMock(LessonRepositoryInterface::class);
        $this->courseServiceMock = $this->createMock(CourseService::class);
        $this->lessonService = new LessonService($this->repositoryMock, $this->courseServiceMock);
    }

    public function testGetLessonSuccess()
    {
        $lesson = new Lesson(1, 10, 'Title', 'Content', 42);
        $this->repositoryMock->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($lesson);

        $result = $this->lessonService->getLesson(1);
        $this->assertSame($lesson, $result);
    }

    public function testGetLessonsByIdsDelegatesToRepository()
    {
        $lesson1 = new Lesson(1, 10, 'Title 1', 'Content', 42);
        $lesson2 = new Lesson(2, 10, 'Title 2', 'Content', 42);
        $lessons = [$lesson1, $lesson2];
        
        $this->repositoryMock->expects($this->once())
            ->method('findByIds')
            ->with([1, 2])
            ->willReturn($lessons);

        $result = $this->lessonService->getLessonsByIds([1, 2]);
        $this->assertSame($lessons, $result);
    }

    public function testGetLessonNotFoundThrowsException()
    {
        $this->repositoryMock->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn(null);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Lesson not found.");
        $this->lessonService->getLesson(1);
    }

    public function testCreateLessonSuccess()
    {
        $course = new Course(10, 'Course Title', 'Content', 42, false);
        
        $this->courseServiceMock->expects($this->once())
            ->method('getCourse')
            ->with(10)
            ->willReturn($course);

        $this->repositoryMock->expects($this->once())
            ->method('create')
            ->willReturnArgument(0);

        $result = $this->lessonService->createLesson(10, 'Lesson Title', 'Content');
        
        $this->assertEquals(10, $result->getCourseId());
        $this->assertEquals('Lesson Title', $result->getTitle());
        // Verify ownership inheritance
        $this->assertEquals(42, $result->getInstructorId());
    }

    public function testCreateLessonEmptyTitleThrowsException()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->lessonService->createLesson(10, '   ', 'Content');
    }
}
