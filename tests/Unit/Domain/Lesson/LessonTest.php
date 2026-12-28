<?php
/**
 * Lesson Entity Test.
 *
 * @package WPAcademy\Tests\Unit\Domain\Lesson
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Domain\Lesson;

use PHPUnit\Framework\TestCase;
use WPAcademy\Domain\Lesson\Lesson;

class LessonTest extends TestCase
{
    public function testValidConstruction()
    {
        $lesson = new Lesson(1, 10, 'Title', 'Content', 42);
        $this->assertEquals(1, $lesson->getId());
        $this->assertEquals(10, $lesson->getCourseId());
        $this->assertEquals('Title', $lesson->getTitle());
        $this->assertEquals('Content', $lesson->getContent());
        $this->assertEquals(42, $lesson->getInstructorId());
    }

    public function testInvalidIdThrowsException()
    {
        $this->expectException(\InvalidArgumentException::class);
        new Lesson(0, 10, 'Title', 'Content', 42);
    }

    public function testInvalidCourseIdThrowsException()
    {
        $this->expectException(\InvalidArgumentException::class);
        new Lesson(1, 0, 'Title', 'Content', 42);
    }

    public function testInvalidInstructorIdThrowsException()
    {
        $this->expectException(\InvalidArgumentException::class);
        new Lesson(1, 10, 'Title', 'Content', 0);
    }
}
