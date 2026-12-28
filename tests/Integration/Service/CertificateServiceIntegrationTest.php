<?php
declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Service;

use WP_UnitTestCase;
use WPAcademy\Application\Certificate\CertificateService;
use WPAcademy\Infrastructure\Completion\WpdbCompletionRepository;
use WPAcademy\Infrastructure\Certificate\WpdbCertificateRepository;
use WPAcademy\Domain\Completion\Completion;
use WPAcademy\Content\CoursePostType;
use InvalidArgumentException;

class CertificateServiceIntegrationTest extends WP_UnitTestCase
{
    private CertificateService $service;
    private WpdbCompletionRepository $completionRepo;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;

        $this->completionRepo = new WpdbCompletionRepository($wpdb);
        $certificateRepo = new WpdbCertificateRepository($wpdb);

        $this->service = new CertificateService(
            $this->completionRepo,
            $certificateRepo
        );
    }

    private function createValidCourseAndCompletion(int $userId): array
    {
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);
        update_post_meta($courseId, '_wp_academy_certificate_enabled', '1');

        $completion = Completion::createNew($userId, $courseId);
        $persistedCompletion = $this->completionRepo->create($completion);

        return [$courseId, $persistedCompletion->getId()];
    }

    public function test_issue_certificate_creates_record(): void
    {
        $userId = $this->factory->user->create();
        [$courseId, $completionId] = $this->createValidCourseAndCompletion($userId);

        $certificate = $this->service->issueCertificate($completionId, $userId, $courseId);

        $this->assertGreaterThan(0, $certificate->getId());
        $this->assertNotEmpty($certificate->getCertificateUuid());
        $this->assertEquals($userId, $certificate->getUserId());
        $this->assertEquals($courseId, $certificate->getCourseId());
        $this->assertEquals($completionId, $certificate->getCompletionId());
    }

    public function test_idempotency_does_not_create_duplicates(): void
    {
        $userId = $this->factory->user->create();
        [$courseId, $completionId] = $this->createValidCourseAndCompletion($userId);

        $cert1 = $this->service->issueCertificate($completionId, $userId, $courseId);
        $cert2 = $this->service->issueCertificate($completionId, $userId, $courseId);

        $this->assertEquals($cert1->getId(), $cert2->getId(), 'Idempotent calls should return the same certificate.');
        $this->assertEquals($cert1->getCertificateUuid(), $cert2->getCertificateUuid());
    }

    public function test_cross_user_idor_fails_issuance(): void
    {
        $userA = $this->factory->user->create();
        $userB = $this->factory->user->create();
        [$courseId, $completionId] = $this->createValidCourseAndCompletion($userA);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Completion belongs to another user.");

        // User B attempts to issue a certificate for User A's completion
        $this->service->issueCertificate($completionId, $userB, $courseId);
    }
}
