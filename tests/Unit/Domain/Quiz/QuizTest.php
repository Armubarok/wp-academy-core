<?php
/**
 * Quiz Domain Test.
 *
 * @package WPAcademy\Tests\Unit\Domain\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Domain\Quiz;

use PHPUnit\Framework\TestCase;
use WPAcademy\Domain\Quiz\Quiz;

class QuizTest extends TestCase
{
    public function testValidConstruction()
    {
        $quiz = new Quiz(1, 10, 80, 3, 0);

        $this->assertEquals(1, $quiz->getId());
        $this->assertEquals(10, $quiz->getSectionId());
        $this->assertEquals(80, $quiz->getPassPercentage());
        $this->assertEquals(3, $quiz->getAttemptLimit());
        $this->assertEquals(0, $quiz->getSortOrder());
    }

    public function testUnlimitedAttemptLimitConversion()
    {
        $quiz = new Quiz(1, 10, 80, 0, 0);
        $this->assertNull($quiz->getAttemptLimit());
    }

    public function testInvalidPassPercentageBelowZeroThrows()
    {
        $this->expectException(\InvalidArgumentException::class);
        new Quiz(1, 10, -1, 3, 0);
    }

    public function testInvalidPassPercentageAbove100Throws()
    {
        $this->expectException(\InvalidArgumentException::class);
        new Quiz(1, 10, 101, 3, 0);
    }

    public function testInvalidNegativeAttemptLimitThrows()
    {
        $this->expectException(\InvalidArgumentException::class);
        new Quiz(1, 10, 80, -1, 0);
    }
}
