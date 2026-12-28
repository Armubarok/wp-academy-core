<?php
/**
 * WpdbProgressRepository Integration Test.
 *
 * @package WPAcademy\Tests\Integration\Repository
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Repository;

use WP_UnitTestCase;
use WPAcademy\Infrastructure\Progress\WpdbProgressRepository;
use WPAcademy\Domain\Progress\Progress;

class WpdbProgressRepositoryIntegrationTest extends WP_UnitTestCase
{
    private WpdbProgressRepository $repository;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;
        $this->repository = new WpdbProgressRepository($wpdb);
    }

    public function testSaveCreatesNewRecordWhenIdIsNull()
    {
        $progress = new Progress(
            1, // user Id
            2, // lesson Id
            50, // percent
            new \DateTimeImmutable(), // startedAt
            new \DateTimeImmutable(), // lastAccessedAt
            null // completedAt
        );

        $savedProgress = $this->repository->save($progress);
        
        $this->assertGreaterThan(0, $savedProgress->getId());

        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}academy_progress WHERE id = %d", $savedProgress->getId()));
        
        $this->assertNotNull($row);
        $this->assertEquals(1, $row->user_id);
        $this->assertEquals(2, $row->lesson_id);
        $this->assertEquals(50, $row->progress_percent);
    }

    public function testSaveUpdatesExistingRecordWhenIdIsNotNull()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_progress";
        
        $wpdb->insert($table, [
            'user_id' => 3,
            'lesson_id' => 4,
            'progress_percent' => 20,
            'started_at' => current_time('mysql'),
            'last_accessed_at' => current_time('mysql'),
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $progress = new Progress(
            3,
            4,
            100,
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            $id
        );
        
        $savedProgress = $this->repository->save($progress);
        
        $this->assertSame($id, $savedProgress->getId());

        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
        $this->assertEquals(100, $row->progress_percent);
        $this->assertNotNull($row->completed_at);
    }
    
    public function testFindByUserAndLessonReturnsProgress()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_progress";
        
        $wpdb->insert($table, [
            'user_id' => 10,
            'lesson_id' => 20,
            'progress_percent' => 75,
            'started_at' => current_time('mysql'),
            'last_accessed_at' => current_time('mysql'),
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $progress = $this->repository->findByUserAndLesson(10, 20);
        
        $this->assertNotNull($progress);
        $this->assertSame($id, $progress->getId());
        $this->assertSame(10, $progress->getUserId());
        $this->assertSame(20, $progress->getLessonId());
        $this->assertSame(75, $progress->getProgressPercent());
    }

    public function testFindByUserAndLessonsReturnsRecords()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_progress";
        
        $wpdb->insert($table, ['user_id' => 5, 'lesson_id' => 10, 'progress_percent' => 10, 'started_at' => current_time('mysql'), 'last_accessed_at' => current_time('mysql'), 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $id1 = $wpdb->insert_id;
        
        $wpdb->insert($table, ['user_id' => 5, 'lesson_id' => 11, 'progress_percent' => 20, 'started_at' => current_time('mysql'), 'last_accessed_at' => current_time('mysql'), 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $id2 = $wpdb->insert_id;
        
        $wpdb->insert($table, ['user_id' => 5, 'lesson_id' => 12, 'progress_percent' => 30, 'started_at' => current_time('mysql'), 'last_accessed_at' => current_time('mysql'), 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        
        $records = $this->repository->findByUserAndLessons(5, [10, 11]);
        
        $this->assertCount(2, $records);
        $ids = array_map(fn($r) => $r->getId(), $records);
        $this->assertContains($id1, $ids);
        $this->assertContains($id2, $ids);
    }
}
