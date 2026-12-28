<?php
/**
 * Progress Test.
 *
 * @package WPAcademy\Tests\Unit\Progress
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Progress;

use PHPUnit\Framework\TestCase;
use WPAcademy\Domain\Progress\Progress;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Domain\Progress\ProgressRepositoryInterface;
use WPAcademy\Application\Access\AccessManager;

class ProgressTest extends TestCase
{
    public function testValidProgressValues()
    {
        $progress = Progress::createNew(1, 10);
        
        $this->assertEquals(0, $progress->getProgressPercent());
        $this->assertFalse($progress->isCompleted());
        $this->assertNull($progress->getCompletedAt());

        $progress->updateProgress(50);
        $this->assertEquals(50, $progress->getProgressPercent());
        $this->assertFalse($progress->isCompleted());

        $progress->updateProgress(100);
        $this->assertEquals(100, $progress->getProgressPercent());
        $this->assertTrue($progress->isCompleted());
        $this->assertNotNull($progress->getCompletedAt());
    }

    public function testInvalidProgressNegative()
    {
        $this->expectException(\InvalidArgumentException::class);
        $progress = Progress::createNew(1, 10);
        $progress->updateProgress(-10);
    }

    public function testInvalidProgressAbove100()
    {
        $this->expectException(\InvalidArgumentException::class);
        $progress = Progress::createNew(1, 10);
        $progress->updateProgress(110);
    }

    public function testServiceBlocksGuests()
    {
        $repo = $this->createMock(ProgressRepositoryInterface::class);
        $accessManager = $this->createMock(AccessManager::class);
        $service = new ProgressService($repo, $accessManager);
        
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Guests cannot persist progress.");
        $service->updateProgress(0, 10, 50);
    }

    public function testServiceBlocksWithoutAccess()
    {
        $repo = $this->createMock(ProgressRepositoryInterface::class);
        $accessManager = $this->createMock(AccessManager::class);
        $accessManager->method('canAccessLesson')->willReturn(false);
        
        $service = new ProgressService($repo, $accessManager);
        
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("User does not have access to this lesson.");
        $service->updateProgress(1, 10, 50);
    }

    public function testServiceAllowsWithAccess()
    {
        $repo = $this->createMock(ProgressRepositoryInterface::class);
        $repo->method('findByUserAndLesson')->willReturn(null);
        $repo->expects($this->once())->method('save')->willReturnArgument(0);
        
        $accessManager = $this->createMock(AccessManager::class);
        $accessManager->method('canAccessLesson')->willReturn(true);
        
        $service = new ProgressService($repo, $accessManager);
        
        $progress = $service->updateProgress(1, 10, 50);
        
        $this->assertEquals(50, $progress->getProgressPercent());
        $this->assertEquals(1, $progress->getUserId());
        $this->assertEquals(10, $progress->getLessonId());
    }

    public function testServiceGetProgressForLesson()
    {
        $repo = $this->createMock(ProgressRepositoryInterface::class);
        $progress = Progress::createNew(1, 10);
        
        $repo->expects($this->once())
             ->method('findByUserAndLesson')
             ->with(1, 10)
             ->willReturn($progress);
             
        $accessManager = $this->createMock(AccessManager::class);
        $service = new ProgressService($repo, $accessManager);
        
        $result = $service->getProgressForLesson(1, 10);
        $this->assertSame($progress, $result);
    }

    public function testGetProgressForLessonsDelegatesToRepository()
    {
        $repo = $this->createMock(ProgressRepositoryInterface::class);
        $progress1 = Progress::createNew(1, 10);
        $progress2 = Progress::createNew(1, 11);
        $progresses = [$progress1, $progress2];
        
        $repo->expects($this->once())
             ->method('findByUserAndLessons')
             ->with(1, [10, 11])
             ->willReturn($progresses);
             
        $accessManager = $this->createMock(AccessManager::class);
        $service = new ProgressService($repo, $accessManager);
        
        $result = $service->getProgressForLessons(1, [10, 11]);
        $this->assertSame($progresses, $result);
    }
}
