<?php
/**
 * Certificate Application Service.
 *
 * @package WPAcademy\Application\Certificate
 */

declare(strict_types=1);

namespace WPAcademy\Application\Certificate;

use WPAcademy\Domain\Certificate\Certificate;
use WPAcademy\Domain\Certificate\CertificateRepositoryInterface;
use WPAcademy\Domain\Completion\CompletionRepositoryInterface;

class CertificateService
{
    private CompletionRepositoryInterface $completionRepository;
    private CertificateRepositoryInterface $certificateRepository;

    public function __construct(
        CompletionRepositoryInterface $completionRepository,
        CertificateRepositoryInterface $certificateRepository
    ) {
        $this->completionRepository = $completionRepository;
        $this->certificateRepository = $certificateRepository;
    }

    /**
     * Issue a certificate for a given completion context.
     *
     * @param int $completionId
     * @param int $userId
     * @param int $courseId
     * @return Certificate
     * @throws \RuntimeException|\InvalidArgumentException
     */
    public function issueCertificate(int $completionId, int $userId, int $courseId): Certificate
    {
        // 1. Validate Completion
        $completion = $this->completionRepository->findById($completionId);
        if (!$completion) {
            throw new \InvalidArgumentException("Invalid Completion ID.");
        }

        // 2. Validate Completion ownership
        if ($completion->getUserId() !== $userId) {
            throw new \InvalidArgumentException("Completion belongs to another user.");
        }

        // 3. Validate Course relationship
        if ($completion->getCourseId() !== $courseId) {
            throw new \InvalidArgumentException("Completion belongs to another Course.");
        }

        // 4. Validate Course existence
        $coursePost = get_post($courseId);
        if (!$coursePost || $coursePost->post_type !== 'wp_academy_course') {
            throw new \InvalidArgumentException("Invalid Course ID.");
        }

        // 5. Validate certificate_enabled
        $certificateEnabled = get_post_meta($courseId, '_wp_academy_certificate_enabled', true);
        if (empty($certificateEnabled)) {
            throw new \RuntimeException("Course is not configured to issue certificates.");
        }

        // 6. Check existing Certificate
        $existingCertificate = $this->certificateRepository->findByCompletionId($completionId);
        if ($existingCertificate !== null) {
            return $existingCertificate;
        }

        // 7. Resolve Certificate data
        $scorePercent = null; // Completion does not currently expose a score

        // 8. Generate UUID v4
        $uuid = wp_generate_uuid4();

        // 9. Construct immutable Certificate
        $certificate = new Certificate(
            null,
            $uuid,
            $userId,
            $courseId,
            $completionId,
            $scorePercent,
            new \DateTimeImmutable()
        );

        // 10. Persist Certificate
        try {
            $certificateId = $this->certificateRepository->create($certificate);
        } catch (\RuntimeException $e) {
            // 7 (Concurrent Issuance / Race Condition). If race condition caused unique constraint failure, re-query.
            $existingCertificate = $this->certificateRepository->findByCompletionId($completionId);
            if ($existingCertificate !== null) {
                return $existingCertificate;
            }
            throw $e;
        }

        // Re-read newly created certificate to return complete object
        $persistedCertificate = clone cloneCertificateWithId($certificate, $certificateId);

        // 11. Associate Certificate ID with Completion
        $this->completionRepository->associateCertificate($completionId, $certificateId);

        // 12. Return Certificate
        return cloneCertificateWithId($certificate, $certificateId);
    }

    /**
     * Find certificates for a user.
     *
     * @param int $userId
     * @return Certificate[]
     */
    public function findByUserId(int $userId): array
    {
        return $this->certificateRepository->findByUserId($userId);
    }

    /**
     * Find all certificates with pagination.
     *
     * @param int $limit
     * @param int $offset
     * @return Certificate[]
     */
    public function findAll(int $limit = 20, int $offset = 0): array
    {
        return $this->certificateRepository->findAll($limit, $offset);
    }

    /**
     * Count all certificates.
     *
     * @return int
     */
    public function countAll(): int
    {
        return $this->certificateRepository->countAll();
    }
}

/**
 * Helper to clone a certificate with an ID since it is strictly immutable and has no setters.
 */
function cloneCertificateWithId(Certificate $certificate, int $id): Certificate {
    return new Certificate(
        $id,
        $certificate->getCertificateUuid(),
        $certificate->getUserId(),
        $certificate->getCourseId(),
        $certificate->getCompletionId(),
        $certificate->getScorePercent(),
        $certificate->getIssuedAt(),
        $certificate->getCreatedAt(),
        $certificate->getUpdatedAt()
    );
}
