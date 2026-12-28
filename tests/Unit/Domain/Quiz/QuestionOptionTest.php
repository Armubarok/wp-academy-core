<?php
/**
 * Question Option Domain Test.
 *
 * @package WPAcademy\Tests\Unit\Domain\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Domain\Quiz;

use PHPUnit\Framework\TestCase;
use WPAcademy\Domain\Quiz\QuestionOption;

class QuestionOptionTest extends TestCase
{
    public function testValidConstruction()
    {
        $option = new QuestionOption(1, 10, 'Answer A', true, 0);

        $this->assertEquals(1, $option->getId());
        $this->assertEquals(10, $option->getQuestionId());
        $this->assertEquals('Answer A', $option->getOptionText());
        $this->assertTrue($option->isCorrect());
        $this->assertEquals(0, $option->getSortOrder());
    }

    public function testIncorrectState()
    {
        $option = new QuestionOption(1, 10, 'Answer B', false, 0);
        $this->assertFalse($option->isCorrect());
    }
}
