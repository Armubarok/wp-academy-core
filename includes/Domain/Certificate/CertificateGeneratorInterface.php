<?php
/**
 * Certificate Generator Interface.
 *
 * @package WPAcademy\Domain\Certificate
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Certificate;

interface CertificateGeneratorInterface
{
    /**
     * Generate a PDF certificate and return its absolute file path.
     *
     * @param Certificate $certificate
     * @param CertificateTemplate $template
     * @param array $dynamicData Key-value array of dynamic data (e.g., ['student_name' => 'John Doe'])
     * @return string Absolute path to the generated PDF file.
     * @throws \RuntimeException If PDF generation fails.
     */
    public function generate(Certificate $certificate, CertificateTemplate $template, array $dynamicData): string;
}
