<?php
/**
 * WpdbEnrollmentRepository Integration Test.
 *
 * @package WPAcademy\Tests\Integration\Repository
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Repository;

use WP_UnitTestCase;
use WPAcademy\Infrastructure\Enrollment\WpdbEnrollmentRepository;
use WPAcademy\Domain\Enrollment\Enrollment;

class WpdbEnrollmentRepositoryIntegrationTest extends WP_UnitTestCase
{
    private WpdbEnrollmentRepository $repository;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;
        $this->repository = new WpdbEnrollmentRepository($wpdb);
    }

    public function testCreatePersistsToDatabase()
    {
        $enrollment = new Enrollment(
            10, // user Id
            20, // course Id
            'active',
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            new \DateTimeImmutable()
        );

        $id = $this->repository->create($enrollment);
        
        $this->assertGreaterThan(0, $id);

        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}academy_enrollments WHERE id = %d", $id));
        
        $this->assertNotNull($row);
        $this->assertEquals(10, $row->user_id);
        $this->assertEquals(20, $row->course_id);
        $this->assertSame('active', $row->status);
    }
    
    public function testFindByIdReturnsEnrollment()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_enrollments";
        
        $wpdb->insert($table, [
            'user_id' => 5,
            'course_id' => 10,
            'status' => 'completed',
            'enrolled_at' => current_time('mysql'),
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $enrollment = $this->repository->findById($id);
        
        $this->assertNotNull($enrollment);
        $this->assertSame($id, $enrollment->getId());
        $this->assertSame(5, $enrollment->getUserId());
        $this->assertSame(10, $enrollment->getCourseId());
        $this->assertSame('completed', $enrollment->getStatus());
    }

    public function testFindByStudentIdReturnsEnrollments()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_enrollments";
        
        $wpdb->insert($table, ['user_id' => 20, 'course_id' => 1, 'status' => 'active', 'enrolled_at' => current_time('mysql'), 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $id1 = $wpdb->insert_id;
        
        $wpdb->insert($table, ['user_id' => 20, 'course_id' => 2, 'status' => 'completed', 'enrolled_at' => current_time('mysql'), 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $id2 = $wpdb->insert_id;
        
        $wpdb->insert($table, ['user_id' => 99, 'course_id' => 3, 'status' => 'active', 'enrolled_at' => current_time('mysql'), 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        
        $enrollments = $this->repository->findByStudentId(20);
        
        $this->assertCount(2, $enrollments);
        $ids = array_map(fn($e) => $e->getId(), $enrollments);
        $this->assertContains($id1, $ids);
        $this->assertContains($id2, $ids);
    }
    
    public function testUpdateModifiesDatabase()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_enrollments";
        
        $wpdb->insert($table, [
            'user_id' => 1,
            'course_id' => 1,
            'status' => 'active',
            'enrolled_at' => current_time('mysql'),
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $enrollment = new Enrollment(
            1,
            1,
            'completed',
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            $id
        );
        
        $this->repository->update($enrollment);
        
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
        
        $this->assertSame('completed', $row->status);
    }
}
