<?php
/**
 * Certificate Application Service Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Certificate
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Certificate;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Certificate\CertificateService;
use WPAcademy\Domain\Certificate\Certificate;
use WPAcademy\Domain\Certificate\CertificateRepositoryInterface;
use WPAcademy\Domain\Completion\Completion;
use WPAcademy\Domain\Completion\CompletionRepositoryInterface;

class CertificateServiceTest extends TestCase
{
    private $completionRepository;
    private $certificateRepository;
    private $service;

    protected function setUp(): void
    {
        $this->completionRepository = $this->createMock(CompletionRepositoryInterface::class);
        $this->certificateRepository = $this->createMock(CertificateRepositoryInterface::class);

        $this->service = new CertificateService(
            $this->completionRepository,
            $this->certificateRepository
        );
        
        // Mock WordPress functions
        if (!function_exists('get_post')) {
            eval('
                function get_post($id) {
                    global $mocked_get_post;
                    return $mocked_get_post($id);
                }
            ');
        }
        
        if (!function_exists('get_post_meta')) {
            eval('
                function get_post_meta($post_id, $key, $single) {
                    global $mocked_get_post_meta;
                    return $mocked_get_post_meta($post_id, $key, $single);
                }
            ');
        }

        if (!function_exists('wp_generate_uuid4')) {
            eval('
                function wp_generate_uuid4() {
                    return "123e4567-e89b-12d3-a456-426614174000";
                }
            ');
        }
    }

    public function testMissingCompletionIsRejected()
    {
        $this->completionRepository->method('findById')->willReturn(null);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Invalid Completion ID.");

        $this->service->issueCertificate(1, 10, 20);
    }

    public function testCompletionBelongingToAnotherUserIsRejected()
    {
        $completion = new Completion(99, 20, new \DateTimeImmutable(), null, null, null, 1);
        $this->completionRepository->method('findById')->willReturn($completion);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Completion belongs to another user.");

        $this->service->issueCertificate(1, 10, 20);
    }

    public function testCompletionBelongingToAnotherCourseIsRejected()
    {
        $completion = new Completion(10, 99, new \DateTimeImmutable(), null, null, null, 1);
        $this->completionRepository->method('findById')->willReturn($completion);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Completion belongs to another Course.");

        $this->service->issueCertificate(1, 10, 20);
    }

    public function testMissingCourseIsRejected()
    {
        $completion = new Completion(10, 20, new \DateTimeImmutable(), null, null, null, 1);
        $this->completionRepository->method('findById')->willReturn($completion);

        global $mocked_get_post;
        $mocked_get_post = function($id) { return null; };

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Invalid Course ID.");

        $this->service->issueCertificate(1, 10, 20);
    }

    public function testCertificateEnabledFalseBlocksIssuance()
    {
        $completion = new Completion(10, 20, new \DateTimeImmutable(), null, null, null, 1);
        $this->completionRepository->method('findById')->willReturn($completion);

        global $mock_get_post, $mock_get_post_meta;
        $mock_get_post = function($id) { return new \WP_Post(['post_type' => 'wp_academy_course']); };
        $mock_get_post_meta = function($id, $key, $single) { return false; };

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Course is not configured to issue certificates.");

        $this->service->issueCertificate(1, 10, 20);
    }

    public function testExistingCertificateIsReturned()
    {
        $completion = new Completion(10, 20, new \DateTimeImmutable(), null, null, null, 1);
        $this->completionRepository->method('findById')->willReturn($completion);

        global $mock_get_post;
        $mock_get_post = function($id) { return new \WP_Post(['post_type' => 'wp_academy_course']); };
        $GLOBALS['mock_wp_post_meta'][20]['_wp_academy_certificate_enabled'] = ['1'];

        $existingCertificate = new Certificate(100, '123e4567-e89b-12d3-a456-426614174000', 10, 20, 1, null, new \DateTimeImmutable());
        $this->certificateRepository->method('findByCompletionId')->willReturn($existingCertificate);

        $result = $this->service->issueCertificate(1, 10, 20);
        $this->assertSame($existingCertificate, $result);
    }

    public function testValidCompletionCreatesCertificateAndAssociates()
    {
        $completion = new Completion(10, 20, new \DateTimeImmutable(), null, null, null, 1);
        $this->completionRepository->method('findById')->willReturn($completion);

        global $mock_get_post;
        $mock_get_post = function($id) { return new \WP_Post(['post_type' => 'wp_academy_course']); };
        $GLOBALS['mock_wp_post_meta'][20]['_wp_academy_certificate_enabled'] = ['1'];

        $this->certificateRepository->method('findByCompletionId')->willReturn(null);
        
        $this->certificateRepository->expects($this->once())
             ->method('create')
             ->willReturn(100);

        $this->completionRepository->expects($this->once())
             ->method('associateCertificate')
             ->with(1, 100);

        $result = $this->service->issueCertificate(1, 10, 20);

        $this->assertEquals(100, $result->getId());
        $this->assertEquals(10, $result->getUserId());
        $this->assertEquals(20, $result->getCourseId());
        $this->assertEquals(1, $result->getCompletionId());
        $this->assertNull($result->getScorePercent());
        $this->assertEquals("123e4567-e89b-12d3-a456-426614174000", $result->getCertificateUuid());
    }

    public function testDatabaseUniquenessRaceIsHandledByReReading()
    {
        $completion = new Completion(10, 20, new \DateTimeImmutable(), null, null, null, 1);
        $this->completionRepository->method('findById')->willReturn($completion);

        global $mock_get_post;
        $mock_get_post = function($id) { return new \WP_Post(['post_type' => 'wp_academy_course']); };
        $GLOBALS['mock_wp_post_meta'][20]['_wp_academy_certificate_enabled'] = ['1'];

        // First check returns null, simulating empty before creation
        $existingCertificate = new Certificate(100, '123e4567-e89b-12d3-a456-426614174000', 10, 20, 1, null, new \DateTimeImmutable());
        $this->certificateRepository->method('findByCompletionId')->willReturnOnConsecutiveCalls(null, $existingCertificate);
        
        $this->certificateRepository->expects($this->once())
             ->method('create')
             ->willThrowException(new \RuntimeException("Duplicate entry"));

        $result = $this->service->issueCertificate(1, 10, 20);
        $this->assertSame($existingCertificate, $result);
    }
}
