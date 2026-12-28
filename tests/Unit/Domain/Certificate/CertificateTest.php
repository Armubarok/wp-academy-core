<?php
/**
 * Certificate Domain Test.
 *
 * @package WPAcademy\Tests\Unit\Domain\Certificate
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Domain\Certificate;

use PHPUnit\Framework\TestCase;
use WPAcademy\Domain\Certificate\Certificate;

class CertificateTest extends TestCase
{
    public function testValidConstruction()
    {
        $issuedAt = new \DateTimeImmutable();
        $cert = new Certificate(
            1,
            '123e4567-e89b-12d3-a456-426614174000',
            10, // userId
            20, // courseId
            30, // completionId
            95, // score
            $issuedAt
        );

        $this->assertEquals(1, $cert->getId());
        $this->assertEquals('123e4567-e89b-12d3-a456-426614174000', $cert->getCertificateUuid());
        $this->assertEquals(10, $cert->getUserId());
        $this->assertEquals(20, $cert->getCourseId());
        $this->assertEquals(30, $cert->getCompletionId());
        $this->assertEquals(95, $cert->getScorePercent());
        $this->assertEquals($issuedAt, $cert->getIssuedAt());
    }

    public function testUserIdValidation()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("User ID must be positive.");
        
        new Certificate(
            1,
            '123e4567-e89b-12d3-a456-426614174000',
            0, // Invalid user ID
            20,
            30,
            95,
            new \DateTimeImmutable()
        );
    }

    public function testCourseIdValidation()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Course ID must be positive.");
        
        new Certificate(
            1,
            '123e4567-e89b-12d3-a456-426614174000',
            10,
            0, // Invalid course ID
            30,
            95,
            new \DateTimeImmutable()
        );
    }

    public function testCompletionIdValidation()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Completion ID must be positive.");
        
        new Certificate(
            1,
            '123e4567-e89b-12d3-a456-426614174000',
            10,
            20,
            0, // Invalid completion ID
            95,
            new \DateTimeImmutable()
        );
    }

    public function testEmptyUuidValidation()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Certificate UUID cannot be empty.");
        
        new Certificate(
            1,
            '   ', // Invalid empty UUID
            10,
            20,
            30,
            95,
            new \DateTimeImmutable()
        );
    }

    public function testMalformedUuidValidation()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Invalid Certificate UUID format.");
        
        new Certificate(
            1,
            'invalid-uuid', // Malformed UUID
            10,
            20,
            30,
            95,
            new \DateTimeImmutable()
        );
    }

    public function testScoreValidationNullAccepted()
    {
        $cert = new Certificate(
            1,
            '123e4567-e89b-12d3-a456-426614174000',
            10,
            20,
            30,
            null, // Valid null score
            new \DateTimeImmutable()
        );

        $this->assertNull($cert->getScorePercent());
    }

    public function testScoreValidationZeroAccepted()
    {
        $cert = new Certificate(
            1,
            '123e4567-e89b-12d3-a456-426614174000',
            10,
            20,
            30,
            0, // Valid 0 score
            new \DateTimeImmutable()
        );

        $this->assertEquals(0, $cert->getScorePercent());
    }

    public function testScoreValidation100Accepted()
    {
        $cert = new Certificate(
            1,
            '123e4567-e89b-12d3-a456-426614174000',
            10,
            20,
            30,
            100, // Valid 100 score
            new \DateTimeImmutable()
        );

        $this->assertEquals(100, $cert->getScorePercent());
    }

    public function testScoreValidationNegativeRejected()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Score percentage must be between 0 and 100.");
        
        new Certificate(
            1,
            '123e4567-e89b-12d3-a456-426614174000',
            10,
            20,
            30,
            -5, // Invalid score
            new \DateTimeImmutable()
        );
    }

    public function testScoreValidationAbove100Rejected()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Score percentage must be between 0 and 100.");
        
        new Certificate(
            1,
            '123e4567-e89b-12d3-a456-426614174000',
            10,
            20,
            30,
            105, // Invalid score
            new \DateTimeImmutable()
        );
    }

    public function testImmutability()
    {
        $cert = new Certificate(
            1,
            '123e4567-e89b-12d3-a456-426614174000',
            10,
            20,
            30,
            95,
            new \DateTimeImmutable()
        );

        $this->assertFalse(method_exists($cert, 'setScorePercent'));
        $this->assertFalse(method_exists($cert, 'setUserId'));
        $this->assertFalse(method_exists($cert, 'setCourseId'));
        $this->assertFalse(method_exists($cert, 'setCompletionId'));
    }
}
