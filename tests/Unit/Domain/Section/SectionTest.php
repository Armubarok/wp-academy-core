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
}
