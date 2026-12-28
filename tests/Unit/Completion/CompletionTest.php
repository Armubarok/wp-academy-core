<?php
/**
 * Completion Test.
 *
 * @package WPAcademy\Tests\Unit\Completion
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Completion;

use PHPUnit\Framework\TestCase;
use WPAcademy\Domain\Completion\Completion;
use WPAcademy\Application\Completion\CourseCompletionService;
use WPAcademy\Application\Content\ContentStructureResolver;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Domain\Completion\CompletionRepositoryInterface;
use WPAcademy\Domain\Progress\Progress;
use WPAcademy\Domain\Section\Section;

class CompletionTest extends TestCase
{
    public function testCompletionEntity()
    {
        $completion = Completion::createNew(1, 20);
        $this->assertEquals(1, $completion->getUserId());
        $this->assertEquals(20, $completion->getCourseId());
        $this->assertNotNull($completion->getCompletedAt());
        $this->assertNull($completion->getCertificateId());
    }

    public function testEmptyCourseDoesNotComplete()
    {
        $resolver = $this->createMock(ContentStructureResolver::class);
        $resolver->method('getSectionsForCourse')->willReturn([]);
        
        $progressService = $this->createMock(ProgressService::class);
        $completionRepo = $this->createMock(CompletionRepositoryInterface::class);
        
        $service = new CourseCompletionService($resolver, $progressService, $completionRepo);
        
        $result = $service->evaluateCourseCompletion(1, 100);
        $this->assertNull($result);
    }

    public function testPartialCourseDoesNotComplete()
    {
        $resolver = $this->createMock(ContentStructureResolver::class);
        $section = new Section(100, 'Section 1', null, 1, null, null, 100);
        $resolver->method('getSectionsForCourse')->willReturn([$section]);
        
        $resolver->method('getLessonsForSections')->willReturn([100 => [201, 202]]);
        
        $progressService = $this->createMock(ProgressService::class);
        
        $progress1 = Progress::createNew(1, 201);
        $progress1->complete(); // Completed
        
        $progress2 = Progress::createNew(1, 202);
        $progress2->updateProgress(50); // Not completed
        
        $progressService->method('getProgressForLessons')->willReturn([$progress1, $progress2]);
        
        $completionRepo = $this->createMock(CompletionRepositoryInterface::class);
        
        $service = new CourseCompletionService($resolver, $progressService, $completionRepo);
        
        $result = $service->evaluateCourseCompletion(1, 100);
        $this->assertNull($result);
    }

    public function testFullCourseCompletes()
    {
        $resolver = $this->createMock(ContentStructureResolver::class);
        $section = new Section(100, 'Section 1', null, 1, null, null, 100);
        $resolver->method('getSectionsForCourse')->willReturn([$section]);
        
        $resolver->method('getLessonsForSections')->willReturn([100 => [201, 202]]);
        
        $progressService = $this->createMock(ProgressService::class);
        
        $progress1 = Progress::createNew(1, 201);
        $progress1->complete();
        
        $progress2 = Progress::createNew(1, 202);
        $progress2->complete();
        
        $progressService->method('getProgressForLessons')->willReturn([$progress1, $progress2]);
        
        $completionRepo = $this->createMock(CompletionRepositoryInterface::class);
        $completionRepo->method('findByUserAndCourse')->willReturn(null); // No existing
        $completionRepo->expects($this->once())->method('create')->willReturnArgument(0);
        
        $service = new CourseCompletionService($resolver, $progressService, $completionRepo);
        
        $result = $service->evaluateCourseCompletion(1, 100);
        $this->assertNotNull($result);
        $this->assertEquals(1, $result->getUserId());
        $this->assertEquals(100, $result->getCourseId());
    }

    public function testFullCourseIdempotent()
    {
        $resolver = $this->createMock(ContentStructureResolver::class);
        $section = new Section(100, 'Section 1', null, 1, null, null, 100);
        $resolver->method('getSectionsForCourse')->willReturn([$section]);
        
        $resolver->method('getLessonsForSections')->willReturn([100 => [201]]);
        
        $progressService = $this->createMock(ProgressService::class);
        $progress1 = Progress::createNew(1, 201);
        $progress1->complete();
        $progressService->method('getProgressForLessons')->willReturn([$progress1]);
        
        $existingCompletion = Completion::createNew(1, 100);
        
        $completionRepo = $this->createMock(CompletionRepositoryInterface::class);
        $completionRepo->method('findByUserAndCourse')->willReturn($existingCompletion);
        $completionRepo->expects($this->never())->method('create');
        
        $service = new CourseCompletionService($resolver, $progressService, $completionRepo);
        
        $result = $service->evaluateCourseCompletion(1, 100);
        $this->assertSame($existingCompletion, $result);
    }
}
