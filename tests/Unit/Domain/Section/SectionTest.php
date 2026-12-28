<?php
/**
 * Section Domain Test.
 *
 * @package WPAcademy\Tests\Unit\Domain\Section
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Domain\Section;

use PHPUnit\Framework\TestCase;
use WPAcademy\Domain\Section\Section;

class SectionTest extends TestCase
{
    public function testValidConstruction()
    {
        $section = new Section(10, 'Test Section', 'Desc', 1);
        $this->assertEquals(10, $section->getCourseId());
        $this->assertEquals('Test Section', $section->getTitle());
        $this->assertEquals('Desc', $section->getDescription());
        $this->assertEquals(1, $section->getSortOrder());
    }

    public function testUpdateFields()
    {
        $section = new Section(10, 'Test Section', 'Desc', 1);
        $section->setTitle('New Title');
        $section->setDescription('New Desc');
        $section->setSortOrder(2);
        
        $this->assertEquals('New Title', $section->getTitle());
        $this->assertEquals('New Desc', $section->getDescription());
        $this->assertEquals(2, $section->getSortOrder());
    }

    public function testMediaAndMeetingFieldsCanBeUpdated()
    {
        $section = new Section(10, 'Test Section', 'Desc', 1);
        $section->setMedia(21, 'self_hosted', '', 34);
        $section->setMeeting('google', 'event-9', 'https://meet.google.com/abc-defg-hij', '2026-06-01T10:30', 45, 'UTC');

        $this->assertSame(21, $section->getFeaturedImageId());
        $this->assertSame('self_hosted', $section->getPreviewVideoProvider());
        $this->assertSame(34, $section->getPreviewVideoAttachmentId());
        $this->assertSame('google', $section->getMeetingProvider());
        $this->assertSame('event-9', $section->getMeetingExternalId());
        $this->assertSame('https://meet.google.com/abc-defg-hij', $section->getMeetingUrl());
        $this->assertSame('2026-06-01T10:30', $section->getMeetingStartAt());
        $this->assertSame(45, $section->getMeetingDuration());
        $this->assertSame('UTC', $section->getMeetingTimezone());
    }
}
