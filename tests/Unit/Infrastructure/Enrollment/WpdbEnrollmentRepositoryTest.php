<?php
/**
 * Wpdb Enrollment Repository Test.
 *
 * @package WPAcademy\Tests\Unit\Infrastructure\Enrollment
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Infrastructure\Enrollment;

use PHPUnit\Framework\TestCase;
use WPAcademy\Infrastructure\Enrollment\WpdbEnrollmentRepository;
use WPAcademy\Domain\Enrollment\Enrollment;

class WpdbEnrollmentRepositoryTest extends TestCase
{
    private $wpdbMock;
    private $repository;

    protected function setUp(): void
    {
        $this->wpdbMock = $this->createMock(\wpdb::class);
        $this->wpdbMock->prefix = 'wp_';
        
        $this->repository = new WpdbEnrollmentRepository($this->wpdbMock);
    }

    public function testFindByIdSuccess()
    {
        $this->wpdbMock->expects($this->once())
            ->method('prepare')
            ->willReturn("SELECT * FROM wp_academy_enrollments WHERE id = 1");

        $this->wpdbMock->expects($this->once())
            ->method('get_row')
            ->willReturn([
                'id' => 1,
                'user_id' => 10,
                'course_id' => 20,
                'status' => 'active',
                'enrolled_at' => '2023-01-01 10:00:00',
                'created_at' => '2023-01-01 10:00:00',
                'updated_at' => '2023-01-01 10:00:00',
            ]);

        $enrollment = $this->repository->findById(1);

        $this->assertInstanceOf(Enrollment::class, $enrollment);
        $this->assertEquals(1, $enrollment->getId());
        $this->assertEquals(10, $enrollment->getUserId());
        $this->assertEquals(20, $enrollment->getCourseId());
        $this->assertEquals('active', $enrollment->getStatus());
    }

    public function testFindByIdNotFound()
    {
        $this->wpdbMock->expects($this->once())
            ->method('prepare')
            ->willReturn("SELECT * FROM wp_academy_enrollments WHERE id = 1");

        $this->wpdbMock->expects($this->once())
            ->method('get_row')
            ->willReturn(null);

        $this->assertNull($this->repository->findById(1));
    }

    public function testCreateSuccess()
    {
        $enrollment = new Enrollment(10, 20, 'active');

        $this->wpdbMock->expects($this->once())
            ->method('insert')
            ->willReturn(1); // 1 row inserted

        $this->wpdbMock->insert_id = 5;

        $id = $this->repository->create($enrollment);
        $this->assertEquals(5, $id);
    }

    public function testCreateFailureThrowsException()
    {
        $enrollment = new Enrollment(10, 20, 'active');

        $this->wpdbMock->expects($this->once())
            ->method('insert')
            ->willReturn(false);

        $this->wpdbMock->last_error = "Duplicate entry";

        $this->expectException(\RuntimeException::class);
        $this->repository->create($enrollment);
    }

    public function testUpdateSuccess()
    {
        $enrollment = new Enrollment(10, 20, 'suspended', null, null, null, 1);

        $this->wpdbMock->expects($this->once())
            ->method('update')
            ->willReturn(1);

        $this->repository->update($enrollment);
        // Expect no exception
    }
}
