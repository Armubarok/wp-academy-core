<?php
/**
 * Question Domain Test.
 *
 * @package WPAcademy\Tests\Unit\Domain\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Domain\Quiz;

use PHPUnit\Framework\TestCase;
use WPAcademy\Domain\Quiz\Question;

class QuestionTest extends TestCase
{
    public function testValidConstruction()
    {
        $question = new Question(1, 10, 'multiple_choice', 'Test?', 5, 0);

        $this->assertEquals(1, $question->getId());
        $this->assertEquals(10, $question->getQuizId());
        $this->assertEquals('multiple_choice', $question->getQuestionType());
        $this->assertEquals('Test?', $question->getQuestionText());
        $this->assertEquals(5, $question->getPoints());
        $this->assertEquals(0, $question->getSortOrder());
    }

    public function testZeroPointsIsValid()
    {
        $question = new Question(1, 10, 'text', 'Test?', 0, 0);
        $this->assertEquals(0, $question->getPoints());
    }

    public function testNegativePointsThrows()
    {
        $this->expectException(\InvalidArgumentException::class);
        new Question(1, 10, 'multiple_choice', 'Test?', -1, 0);
    }
}
