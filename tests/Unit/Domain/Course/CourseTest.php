<?php
/**
 * Course Entity Test.
 *
 * @package WPAcademy\Tests\Unit\Domain\Course
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Domain\Course;

use PHPUnit\Framework\TestCase;
use WPAcademy\Domain\Course\Course;

class CourseTest extends TestCase
{
    public function testValidConstruction()
    {
        $course = new Course(1, 'Title', 'Content', 42, true);
        $this->assertEquals(1, $course->getId());
        $this->assertEquals('Title', $course->getTitle());
        $this->assertEquals('Content', $course->getContent());
        $this->assertEquals(42, $course->getInstructorId());
        $this->assertTrue($course->isCertificateEnabled());
    }

    public function testInvalidIdThrowsException()
    {
        $this->expectException(\InvalidArgumentException::class);
        new Course(0, 'Title', 'Content', 42, true);
    }

    public function testInvalidInstructorIdThrowsException()
    {
        $this->expectException(\InvalidArgumentException::class);
        new Course(1, 'Title', 'Content', 0, true);
    }
}
