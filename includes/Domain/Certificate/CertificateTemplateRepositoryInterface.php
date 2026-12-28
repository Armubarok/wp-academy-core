<?php
/**
 * Certificate Template Repository Interface.
 *
 * @package WPAcademy\Domain\Certificate
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Certificate;

interface CertificateTemplateRepositoryInterface
{
    /**
     * Find a certificate template by ID.
     *
     * @param int $id
     * @return CertificateTemplate|null
     */
    public function findById(int $id): ?CertificateTemplate;

    /**
     * Create a new certificate template.
     *
     * @param CertificateTemplate $template
     * @return int The ID of the newly created template
     * @throws \RuntimeException
     */
    public function create(CertificateTemplate $template): int;

    /**
     * Update an existing certificate template.
     *
     * @param CertificateTemplate $template
     * @return void
     * @throws \RuntimeException
     */
    public function update(CertificateTemplate $template): void;

    /**
     * Delete a certificate template.
     *
     * @param int $id
     * @return void
     */
    public function delete(int $id): void;

    /**
     * Find all templates with pagination.
     *
     * @param int $limit
     * @param int $offset
     * @return CertificateTemplate[]
     */
    public function findAll(int $limit, int $offset): array;

    /**
     * Count all templates.
     *
     * @return int
     */
    public function countAll(): int;
}
