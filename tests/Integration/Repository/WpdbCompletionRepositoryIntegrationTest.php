<?php
/**
 * WpdbCompletionRepository Integration Test.
 *
 * @package WPAcademy\Tests\Integration\Repository
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Repository;

use WP_UnitTestCase;
use WPAcademy\Infrastructure\Completion\WpdbCompletionRepository;
use WPAcademy\Domain\Completion\Completion;

class WpdbCompletionRepositoryIntegrationTest extends WP_UnitTestCase
{
    private WpdbCompletionRepository $repository;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;
        $this->repository = new WpdbCompletionRepository($wpdb);
    }

    public function testCreatePersistsToDatabase()
    {
        $completion = new Completion(
            1, // user id
            2, // course id
            new \DateTimeImmutable(), // completed at
            10 // certificate id
        );

        $savedCompletion = $this->repository->create($completion);
        
        $this->assertGreaterThan(0, $savedCompletion->getId());

        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}academy_completions WHERE id = %d", $savedCompletion->getId()));
        
        $this->assertNotNull($row);
        $this->assertEquals(1, $row->user_id);
        $this->assertEquals(2, $row->course_id);
        $this->assertEquals(10, $row->certificate_id);
    }

    public function testFindByIdReturnsCompletion()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_completions";
        
        $wpdb->insert($table, [
            'user_id' => 5,
            'course_id' => 10,
            'completed_at' => current_time('mysql'),
            'certificate_id' => null,
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $completion = $this->repository->findById($id);
        
        $this->assertNotNull($completion);
        $this->assertSame($id, $completion->getId());
        $this->assertSame(5, $completion->getUserId());
        $this->assertSame(10, $completion->getCourseId());
        $this->assertNull($completion->getCertificateId());
    }

    public function testFindByUserAndCourseReturnsCompletion()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_completions";
        
        $wpdb->insert($table, [
            'user_id' => 15,
            'course_id' => 20,
            'completed_at' => current_time('mysql'),
            'certificate_id' => 5,
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $completion = $this->repository->findByUserAndCourse(15, 20);
        
        $this->assertNotNull($completion);
        $this->assertSame($id, $completion->getId());
    }
    
    public function testAssociateCertificateModifiesDatabase()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_completions";
        
        $wpdb->insert($table, [
            'user_id' => 1,
            'course_id' => 2,
            'completed_at' => current_time('mysql'),
            'certificate_id' => null,
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $this->repository->associateCertificate($id, 99);
        
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
        
        $this->assertEquals(99, $row->certificate_id);
    }
    
    public function testFindForUserAndCoursesReturnsCompletions()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_completions";
        
        $wpdb->insert($table, ['user_id' => 1, 'course_id' => 1, 'completed_at' => current_time('mysql'), 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $id1 = $wpdb->insert_id;
        
        $wpdb->insert($table, ['user_id' => 1, 'course_id' => 2, 'completed_at' => current_time('mysql'), 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $id2 = $wpdb->insert_id;
        
        $wpdb->insert($table, ['user_id' => 2, 'course_id' => 1, 'completed_at' => current_time('mysql'), 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        
        $completions = $this->repository->findForUserAndCourses(1, [1, 2, 3]);
        
        $this->assertCount(2, $completions);
        $ids = array_map(fn($c) => $c->getId(), $completions);
        $this->assertContains($id1, $ids);
        $this->assertContains($id2, $ids);
    }
}
