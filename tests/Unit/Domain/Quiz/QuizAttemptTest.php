<?php
/**
 * Quiz Attempt Domain Test.
 *
 * @package WPAcademy\Tests\Unit\Domain\Quiz
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Domain\Quiz;

use PHPUnit\Framework\TestCase;
use WPAcademy\Domain\Quiz\QuizAttempt;

class QuizAttemptTest extends TestCase
{
    public function testInitialState()
    {
        $startedAt = new \DateTimeImmutable();
        $attempt = new QuizAttempt(1, 10, 20, QuizAttempt::STATUS_IN_PROGRESS, null, null, $startedAt, null);

        $this->assertEquals(1, $attempt->getId());
        $this->assertEquals(10, $attempt->getUserId());
        $this->assertEquals(20, $attempt->getQuizId());
        $this->assertEquals(QuizAttempt::STATUS_IN_PROGRESS, $attempt->getStatus());
        $this->assertNull($attempt->getScorePercent());
        $this->assertNull($attempt->isPassed());
        $this->assertEquals($startedAt, $attempt->getStartedAt());
        $this->assertNull($attempt->getSubmittedAt());
        
        $this->assertTrue($attempt->isInProgress());
        $this->assertFalse($attempt->isSubmitted());
    }

    public function testSubmissionUpdatesState()
    {
        $startedAt = new \DateTimeImmutable();
        $attempt = new QuizAttempt(1, 10, 20, QuizAttempt::STATUS_IN_PROGRESS, null, null, $startedAt, null);

        $submittedAt = new \DateTimeImmutable();
        $attempt->submit(85, true, $submittedAt);

        $this->assertEquals(QuizAttempt::STATUS_SUBMITTED, $attempt->getStatus());
        $this->assertEquals(85, $attempt->getScorePercent());
        $this->assertTrue($attempt->isPassed());
        $this->assertEquals($submittedAt, $attempt->getSubmittedAt());
        
        $this->assertFalse($attempt->isInProgress());
        $this->assertTrue($attempt->isSubmitted());
    }

    public function testSubmitAlreadySubmittedThrows()
    {
        $startedAt = new \DateTimeImmutable();
        $submittedAt = new \DateTimeImmutable();
        $attempt = new QuizAttempt(1, 10, 20, QuizAttempt::STATUS_SUBMITTED, 85, true, $startedAt, $submittedAt);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage("Attempt has already been submitted and is immutable.");

        $attempt->submit(90, true, new \DateTimeImmutable());
    }

    public function testInvalidScorePercentThrows()
    {
        $startedAt = new \DateTimeImmutable();
        $attempt = new QuizAttempt(1, 10, 20, QuizAttempt::STATUS_IN_PROGRESS, null, null, $startedAt, null);

        $this->expectException(\InvalidArgumentException::class);
        $attempt->submit(-1, false, new \DateTimeImmutable());
    }
}
