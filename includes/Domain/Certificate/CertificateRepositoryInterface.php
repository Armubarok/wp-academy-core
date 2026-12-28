<?php
/**
 * Certificate Repository Interface.
 *
 * @package WPAcademy\Domain\Certificate
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Certificate;

interface CertificateRepositoryInterface
{
    /**
     * Find a certificate by numeric ID.
     *
     * @param int $id
     * @return Certificate|null
     */
    public function findById(int $id): ?Certificate;

    /**
     * Find a certificate by its public UUID.
     *
     * @param string $uuid
     * @return Certificate|null
     */
    public function findByUuid(string $uuid): ?Certificate;

    /**
     * Find a certificate by the completion ID.
     *
     * @param int $completionId
     * @return Certificate|null
     */
    public function findByCompletionId(int $completionId): ?Certificate;

    /**
     * Create a new immutable Certificate.
     *
     * @param Certificate $certificate
     * @return int The ID of the created certificate.
     */
    public function create(Certificate $certificate): int;

    /**
     * Find certificates by user ID.
     *
     * @param int $userId
     * @return Certificate[]
     */
    public function findByUserId(int $userId): array;

    /**
     * Find all certificates with pagination.
     *
     * @param int $limit
     * @param int $offset
     * @return Certificate[]
     */
    public function findAll(int $limit, int $offset): array;

    /**
     * Count all certificates.
     *
     * @return int
     */
    public function countAll(): int;
}
