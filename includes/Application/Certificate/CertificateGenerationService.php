<?php
/**
 * Certificate Generation Service.
 *
 * @package WPAcademy\Application\Certificate
 */

declare(strict_types=1);

namespace WPAcademy\Application\Certificate;

use WPAcademy\Domain\Certificate\Certificate;
use WPAcademy\Domain\Certificate\CertificateGeneratorInterface;

class CertificateGenerationService
{
    private CertificateService $certificateService;
    private CertificateTemplateService $templateService;
    private CertificateGeneratorInterface $generator;

    public function __construct(
        CertificateService $certificateService,
        CertificateTemplateService $templateService,
        CertificateGeneratorInterface $generator
    ) {
        $this->certificateService = $certificateService;
        $this->templateService = $templateService;
        $this->generator = $generator;
    }

    /**
     * Generate a certificate for a completed course.
     *
     * @param int $completionId
     * @param int $userId
     * @param int $courseId
     * @return Certificate|null
     */
    public function generateForCompletion(int $completionId, int $userId, int $courseId): ?Certificate
    {
        // 1. Fetch template for course
        $template = $this->templateService->getActiveTemplateForCourse($courseId);
        if (!$template) {
            // No template assigned, cannot generate certificate.
            // Depending on business rules, we might throw or gracefully return.
            // For now, return null as we can't generate it.
            return null;
        }

        // 2. Issue the immutable database record
        $certificate = $this->certificateService->issueCertificate($completionId, $userId, $courseId);

        // 3. Resolve dynamic data
        $dynamicData = $this->resolveDynamicData($certificate, $userId, $courseId);

        // 4. Generate the PDF
        // The generator saves it to a static path based on UUID.
        try {
            $this->generator->generate($certificate, $template, $dynamicData);
        } catch (\Throwable $e) {
            // Ideally we log this. The certificate record exists, but PDF is missing.
            // We could introduce a status field on Certificate, but for now we let it surface or log it.
            error_log("Failed to generate PDF for Certificate UUID {$certificate->getCertificateUuid()}: " . $e->getMessage());
        }

        return $certificate;
    }

    private function resolveDynamicData(Certificate $certificate, int $userId, int $courseId): array
    {
        $userData = get_userdata($userId);
        $studentName = $userData ? trim($userData->first_name . ' ' . $userData->last_name) : '';
        if (empty($studentName) && $userData) {
            $studentName = $userData->display_name;
        }

        $coursePost = get_post($courseId);
        $courseName = $coursePost ? $coursePost->post_title : '';

        return [
            'student_name'       => $studentName,
            'course_name'        => $courseName,
            'completion_date'    => current_time('F j, Y'), // Uses current time for issuance
            'certificate_number' => $certificate->getCertificateUuid(),
        ];
    }
}
