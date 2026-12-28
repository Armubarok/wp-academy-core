<?php
/**
 * Question Option Service Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Quiz;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Quiz\QuestionOptionService;
use WPAcademy\Domain\Quiz\QuestionOption;
use WPAcademy\Domain\Quiz\QuestionOptionRepositoryInterface;

class QuestionOptionServiceTest extends TestCase
{
    private $repositoryMock;
    private $service;

    protected function setUp(): void
    {
        $this->repositoryMock = $this->createMock(QuestionOptionRepositoryInterface::class);
        $this->service = new QuestionOptionService($this->repositoryMock);
    }

    public function testGetOptionSuccess()
    {
        $option = new QuestionOption(1, 10, 'Option A', true, 1);
        $this->repositoryMock->expects($this->once())->method('findById')->with(1)->willReturn($option);
        $this->assertSame($option, $this->service->getOption(1));
    }

    public function testCreateOption()
    {
        $this->repositoryMock->expects($this->once())->method('create')->willReturn(42);
        $result = $this->service->createOption(10, 'Text', true, 1);
        $this->assertEquals(42, $result->getId());
        $this->assertEquals(10, $result->getQuestionId());
        $this->assertEquals('Text', $result->getOptionText());
        $this->assertTrue($result->isCorrect());
    }
}
