<?php
/**
 * Course Service Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Course
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Course;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Course\CourseService;
use WPAcademy\Domain\Course\Course;
use WPAcademy\Domain\Course\CourseRepositoryInterface;

class CourseServiceTest extends TestCase
{
    private $repositoryMock;
    private $courseService;

    protected function setUp(): void
    {
        $this->repositoryMock = $this->createMock(CourseRepositoryInterface::class);
        $this->courseService = new CourseService($this->repositoryMock);
    }

    public function testGetCourseSuccess()
    {
        $course = new Course(1, 'Title', 'Content', 42, true);
        $this->repositoryMock->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($course);

        $result = $this->courseService->getCourse(1);
        $this->assertSame($course, $result);
    }

    public function testGetCoursesByIdsSuccess()
    {
        $course1 = new Course(1, 'Title 1', 'Content', 42, true);
        $course2 = new Course(2, 'Title 2', 'Content', 42, true);
        $courses = [$course1, $course2];

        $this->repositoryMock->expects($this->once())
            ->method('findByIds')
            ->with([1, 2])
            ->willReturn($courses);

        $result = $this->courseService->getCoursesByIds([1, 2]);
        $this->assertSame($courses, $result);
    }

    public function testGetCourseNotFoundThrowsException()
    {
        $this->repositoryMock->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn(null);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Course not found.");
        $this->courseService->getCourse(1);
    }

    public function testCreateCourseSuccess()
    {
        $this->repositoryMock->expects($this->once())
            ->method('create')
            ->willReturnArgument(0);

        $result = $this->courseService->createCourse('Title', 'Content', 42, true);
        
        $this->assertEquals('Title', $result->getTitle());
        $this->assertEquals(42, $result->getInstructorId());
        $this->assertTrue($result->isCertificateEnabled());
    }

    public function testCreateCourseEmptyTitleThrowsException()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->courseService->createCourse('   ', 'Content', 42, true);
    }
}
