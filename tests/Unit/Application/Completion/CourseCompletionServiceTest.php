<?php
/**
 * Course Completion Service Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Completion
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Completion;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Completion\CourseCompletionService;
use WPAcademy\Application\Content\ContentStructureResolver;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Domain\Completion\CompletionRepositoryInterface;
use WPAcademy\Domain\Completion\Completion;
use WPAcademy\Domain\Section\Section;
use WPAcademy\Domain\Progress\Progress;

class CourseCompletionServiceTest extends TestCase
{
    private $structureResolver;
    private $progressService;
    private $completionRepository;
    private $completionService;

    protected function setUp(): void
    {
        $this->structureResolver = $this->createMock(ContentStructureResolver::class);
        $this->progressService = $this->createMock(ProgressService::class);
        $this->completionRepository = $this->createMock(CompletionRepositoryInterface::class);

        $this->completionService = new CourseCompletionService(
            $this->structureResolver,
            $this->progressService,
            $this->completionRepository
        );
    }

    public function testEvaluateCourseCompletionUsesBulkResolutionAndEliminatesNPlusOne()
    {
        $userId = 1;
        $courseId = 10;

        $section1 = new Section($courseId, 'Sec 1', null, 1, null, null, 100);
        $section2 = new Section($courseId, 'Sec 2', null, 2, null, null, 101);

        $this->structureResolver->expects($this->once())
            ->method('getSectionsForCourse')
            ->with($courseId)
            ->willReturn([$section1, $section2]);

        $this->structureResolver->expects($this->once())
            ->method('getLessonsForSections')
            ->with([100, 101])
            ->willReturn([
                100 => [201, 202],
                101 => [203]
            ]);

        $p1 = Progress::createNew($userId, 201);
        $p1->updateProgress(100);
        $p2 = Progress::createNew($userId, 202);
        $p2->updateProgress(100);
        $p3 = Progress::createNew($userId, 203);
        $p3->updateProgress(100);

        // Assert it uses bulk progress lookup ONCE, not in a loop
        $this->progressService->expects($this->once())
            ->method('getProgressForLessons')
            ->with($userId, [201, 202, 203])
            ->willReturn([$p1, $p2, $p3]);

        $this->completionRepository->expects($this->once())
            ->method('findByUserAndCourse')
            ->with($userId, $courseId)
            ->willReturn(null);

        $this->completionRepository->expects($this->once())
            ->method('create')
            ->willReturnArgument(0);

        $completion = $this->completionService->evaluateCourseCompletion($userId, $courseId);
        $this->assertNotNull($completion);
        $this->assertEquals($courseId, $completion->getCourseId());
    }

    public function testEvaluateCourseCompletionReturnsNullWhenIncomplete()
    {
        $userId = 1;
        $courseId = 10;

        $section = new Section($courseId, 'Sec 1', null, 1, null, null, 100);
        $this->structureResolver->method('getSectionsForCourse')->willReturn([$section]);
        $this->structureResolver->method('getLessonsForSections')->willReturn([100 => [201, 202]]);

        $p1 = Progress::createNew($userId, 201);
        $p1->updateProgress(100);
        
        $p2 = Progress::createNew($userId, 202);
        $p2->updateProgress(50); // Incomplete

        $this->progressService->method('getProgressForLessons')->willReturn([$p1, $p2]);

        $this->completionRepository->expects($this->never())->method('create');

        $completion = $this->completionService->evaluateCourseCompletion($userId, $courseId);
        $this->assertNull($completion);
    }
}
