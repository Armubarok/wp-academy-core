<?php
/**
 * Wpdb Progress Repository Test.
 *
 * @package WPAcademy\Tests\Unit\Infrastructure\Progress
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Infrastructure\Progress;

use PHPUnit\Framework\TestCase;
use WPAcademy\Infrastructure\Progress\WpdbProgressRepository;
use WPAcademy\Domain\Progress\Progress;

class WpdbProgressRepositoryTest extends TestCase
{
    private $wpdbMock;
    private $repository;

    protected function setUp(): void
    {
        $this->wpdbMock = $this->createMock(\wpdb::class);
        $this->wpdbMock->prefix = 'wp_';
        $this->repository = new WpdbProgressRepository($this->wpdbMock);
    }

    public function testFindByUserAndLessonsReturnsEmptyForEmptyArray()
    {
        $result = $this->repository->findByUserAndLessons(1, []);
        $this->assertEquals([], $result);
    }

    public function testFindByUserAndLessonsExecutesQueryAndMapsResults()
    {
        $this->wpdbMock->expects($this->once())
            ->method('prepare')
            ->willReturnCallback(function($query, ...$args) {
                $this->assertStringContainsString('lesson_id IN (%d,%d)', $query);
                $this->assertEquals(1, $args[0]); // userId
                $this->assertEquals(10, $args[1]); // lessonId 1
                $this->assertEquals(20, $args[2]); // lessonId 2
                return "prepared_query";
            });

        $this->wpdbMock->expects($this->once())
            ->method('get_results')
            ->with("prepared_query", ARRAY_A)
            ->willReturn([
                [
                    'user_id' => 1,
                    'lesson_id' => 10,
                    'progress_percent' => 50,
                    'started_at' => '2023-01-01 10:00:00',
                    'last_accessed_at' => '2023-01-02 10:00:00',
                    'completed_at' => null,
                    'created_at' => '2023-01-01 10:00:00',
                    'updated_at' => '2023-01-02 10:00:00',
                    'id' => 100
                ]
            ]);

        $results = $this->repository->findByUserAndLessons(1, [10, 20]);
        
        $this->assertCount(1, $results);
        $this->assertEquals(1, $results[0]->getUserId());
        $this->assertEquals(10, $results[0]->getLessonId());
        $this->assertEquals(50, $results[0]->getProgressPercent());
    }
}
