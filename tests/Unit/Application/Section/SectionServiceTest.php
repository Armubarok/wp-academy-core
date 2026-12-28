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

    public function testDeleteSection()
    {
        $this->repositoryMock->expects($this->once())->method('delete')->with(42);
        $this->service->deleteSection(42);
    }
}
