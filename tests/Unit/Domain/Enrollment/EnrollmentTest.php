<?php
/**
 * Enrollment Domain Test.
 *
 * @package WPAcademy\Tests\Unit\Domain\Enrollment
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Domain\Enrollment;

use PHPUnit\Framework\TestCase;
use WPAcademy\Domain\Enrollment\Enrollment;
use InvalidArgumentException;

class EnrollmentTest extends TestCase
{
    public function testValidConstruction()
    {
        $enrollment = new Enrollment(10, 20, 'active');
        $this->assertEquals(10, $enrollment->getUserId());
        $this->assertEquals(20, $enrollment->getCourseId());
        $this->assertEquals('active', $enrollment->getStatus());
    }

    public function testInvalidUserIdThrowsException()
    {
        $this->expectException(InvalidArgumentException::class);
        new Enrollment(0, 20, 'active');
    }

    public function testInvalidCourseIdThrowsException()
    {
        $this->expectException(InvalidArgumentException::class);
        new Enrollment(10, -1, 'active');
    }

    public function testEmptyStatusDefaultsToActive()
    {
        $enrollment = new Enrollment(10, 20, '');
        $this->assertEquals('active', $enrollment->getStatus());
    }

    public function testSetStatus()
    {
        $enrollment = new Enrollment(10, 20, 'active');
        $enrollment->setStatus('suspended');
        $this->assertEquals('suspended', $enrollment->getStatus());
    }

    public function testSetEmptyStatusThrowsException()
    {
        $enrollment = new Enrollment(10, 20, 'active');
        $this->expectException(InvalidArgumentException::class);
        $enrollment->setStatus('   ');
    }
}
