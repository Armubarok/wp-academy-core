<?php
/**
 * Enrollment Service Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Enrollment
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Enrollment;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Enrollment\EnrollmentService;
use WPAcademy\Domain\Enrollment\Enrollment;
use WPAcademy\Domain\Enrollment\EnrollmentRepositoryInterface;
use RuntimeException;
use InvalidArgumentException;

class EnrollmentServiceTest extends TestCase
{
    private $repositoryMock;
    private $service;

    protected function setUp(): void
    {
        $this->repositoryMock = $this->createMock(EnrollmentRepositoryInterface::class);
        $this->service = new EnrollmentService($this->repositoryMock);

        // Mock WP functions
        if (!function_exists('get_userdata')) {
            eval('
                function get_userdata($id) {
                    global $mock_get_userdata_result;
                    return $mock_get_userdata_result ?? (object)["ID" => $id];
                }
            ');
        }
        if (!function_exists('get_post')) {
            eval('
                function get_post($id) {
                    global $mock_get_post_result;
                    return $mock_get_post_result ?? (object)["ID" => $id, "post_type" => "wp_academy_course"];
                }
            ');
        }
    }

    public function testEnrollSuccess()
    {
        $GLOBALS['mock_get_userdata_result'] = (object)["ID" => 10];
        $GLOBALS['mock_get_post'] = function($id) { return (object)["ID" => $id, "post_type" => "wp_academy_course"]; };

        $this->repositoryMock->expects($this->once())
            ->method('findByStudentAndCourse')
            ->with(10, 20)
            ->willReturn(null);

        $this->repositoryMock->expects($this->once())
            ->method('create')
            ->willReturn(1);

        $enrollment = $this->service->enroll(10, 20, 'manual');
        $this->assertNotNull($enrollment);
        $this->assertEquals(10, $enrollment->getUserId());
    }

    public function testEnrollFailsDuplicate()
    {
        $GLOBALS['mock_get_userdata_result'] = (object)["ID" => 10];
        $GLOBALS['mock_get_post'] = function($id) { return (object)["ID" => $id, "post_type" => "wp_academy_course"]; };

        $this->repositoryMock->expects($this->once())
            ->method('findByStudentAndCourse')
            ->with(10, 20)
            ->willReturn(new Enrollment(10, 20, 'active', null, null, null, 1));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Student is already enrolled in this course.');
        $this->service->enroll(10, 20, 'manual');
    }

    public function testEnrollFailsMissingStudent()
    {
        $GLOBALS['mock_get_userdata_result'] = false;
        $GLOBALS['mock_get_post'] = function($id) { return (object)["ID" => $id, "post_type" => "wp_academy_course"]; };

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('WordPress user not found.');
        $this->service->enroll(999, 20, 'manual');
    }

    public function testEnrollFailsMissingCourse()
    {
        $GLOBALS['mock_get_userdata_result'] = (object)["ID" => 10];
        $GLOBALS['mock_get_post'] = function($id) { return null; };

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Course not found.');
        $this->service->enroll(10, 999, 'manual');
    }

    public function testGetEnrollmentSuccess()
    {
        $enrollment = new Enrollment(10, 20, 'active', null, null, null, 1);
        $this->repositoryMock->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($enrollment);

        $this->assertSame($enrollment, $this->service->getEnrollment(1));
    }

    public function testGetEnrollmentNotFound()
    {
        $this->repositoryMock->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn(null);

        $this->expectException(\RuntimeException::class);
        $this->service->getEnrollment(1);
    }

    public function testUpdateStatus()
    {
        $enrollment = new Enrollment(10, 20, 'active', null, null, null, 1);
        
        $this->repositoryMock->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($enrollment);

        $this->repositoryMock->expects($this->once())
            ->method('update')
            ->willReturnCallback(function($updated) {
                $this->assertEquals('suspended', $updated->getStatus());
            });

        $this->service->updateStatus(1, 'suspended');
    }

    public function testGetEnrollmentsForStudent()
    {
        $this->repositoryMock->expects($this->once())
            ->method('findByStudentId')
            ->with(10)
            ->willReturn([]);

        $result = $this->service->getEnrollmentsForStudent(10);
        $this->assertIsArray($result);
    }
}
