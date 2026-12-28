<?php
/**
 * Section Service Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Section
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Section;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Section\SectionService;
use WPAcademy\Domain\Section\Section;
use WPAcademy\Domain\Section\SectionRepositoryInterface;

class SectionServiceTest extends TestCase
{
    private $repositoryMock;
    private $service;

    protected function setUp(): void
    {
        $this->repositoryMock = $this->createMock(SectionRepositoryInterface::class);
        $this->service = new SectionService($this->repositoryMock);
    }

    public function testGetSectionSuccess()
    {
        $section = new Section(10, 'T', 'D', 1, null, null, 1);
        $this->repositoryMock->expects($this->once())->method('find')->with(1)->willReturn($section);
        $this->assertSame($section, $this->service->getSection(1));
    }

    public function testGetSectionNotFound()
    {
        $this->repositoryMock->expects($this->once())->method('find')->with(1)->willReturn(null);
        $this->expectException(\RuntimeException::class);
        $this->service->getSection(1);
    }

    public function testCreateSection()
    {
        $this->repositoryMock->expects($this->once())->method('create')->willReturnArgument(0);
        $result = $this->service->createSection(10, 'Title', 'Desc', 1);
        $this->assertEquals(10, $result->getCourseId());
        $this->assertEquals('Title', $result->getTitle());
    }

    public function testCreateSectionPersistsMediaAndMeetingAttributes()
    {
        $this->repositoryMock->expects($this->once())->method('create')->willReturnArgument(0);
        $section = $this->service->createSection(10, 'Title', 'Desc', 1, [
            'featured_image_id' => 21,
            'preview_video_provider' => 'youtube',
            'preview_video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'preview_video_attachment_id' => 0,
            'meeting_provider' => 'zoom',
            'meeting_external_id' => 'meeting-42',
            'meeting_url' => 'https://zoom.us/j/meeting-42',
            'meeting_start_at' => '2026-06-01T10:30',
            'meeting_duration' => 60,
            'meeting_timezone' => 'UTC',
        ]);

        $this->assertSame(21, $section->getFeaturedImageId());
        $this->assertSame('youtube', $section->getPreviewVideoProvider());
        $this->assertSame('https://www.youtube.com/watch?v=dQw4w9WgXcQ', $section->getPreviewVideoUrl());
        $this->assertSame('zoom', $section->getMeetingProvider());
        $this->assertSame('meeting-42', $section->getMeetingExternalId());
        $this->assertSame('https://zoom.us/j/meeting-42', $section->getMeetingUrl());
        $this->assertSame('2026-06-01T10:30', $section->getMeetingStartAt());
        $this->assertSame(60, $section->getMeetingDuration());
        $this->assertSame('UTC', $section->getMeetingTimezone());
    }

    public function testUpdatingSectionWithoutMediaAttributesPreservesExistingValues()
    {
        $section = new Section(10, 'Old title', 'Old description', 1, null, null, 9, 21, 'vimeo', 'https://vimeo.com/123456789', 0);
        $this->repositoryMock->expects($this->once())->method('find')->with(9)->willReturn($section);
        $this->repositoryMock->expects($this->once())->method('update')->with($this->callback(
            static function (Section $updated): bool {
                return $updated->getTitle() === 'New title'
                    && $updated->getFeaturedImageId() === 21
                    && $updated->getPreviewVideoProvider() === 'vimeo';
            }
        ));

        $this->service->updateSection(9, 'New title', 'New description', 2);
    }

    public function testDeleteSection()
    {
        $this->repositoryMock->expects($this->once())->method('delete')->with(42);
        $this->service->deleteSection(42);
    }
}
