<?php
/**
 * Certificate Template Service.
 *
 * @package WPAcademy\Application\Certificate
 */

declare(strict_types=1);

namespace WPAcademy\Application\Certificate;

use WPAcademy\Domain\Certificate\CertificateTemplate;
use WPAcademy\Domain\Certificate\CertificateTemplateRepositoryInterface;

class CertificateTemplateService
{
    private CertificateTemplateRepositoryInterface $repository;

    public function __construct(CertificateTemplateRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Get the active template for a specific course.
     *
     * @param int $courseId
     * @return CertificateTemplate|null
     */
    public function getActiveTemplateForCourse(int $courseId): ?CertificateTemplate
    {
        $templateId = get_post_meta($courseId, '_wp_academy_certificate_template_id', true);
        if (!$templateId) {
            return null;
        }

        return $this->repository->findById((int) $templateId);
    }

    /**
     * Assign a template to a course.
     *
     * @param int $courseId
     * @param int $templateId
     * @return void
     */
    public function assignTemplateToCourse(int $courseId, int $templateId): void
    {
        update_post_meta($courseId, '_wp_academy_certificate_template_id', $templateId);
    }

    /**
     * Create a new template.
     *
     * @param string $name
     * @param string $pdfFilePath
     * @param string $fieldsJson
     * @return CertificateTemplate
     */
    public function createTemplate(string $name, string $pdfFilePath, string $fieldsJson): CertificateTemplate
    {
        $template = new CertificateTemplate(
            null,
            $name,
            $pdfFilePath,
            $fieldsJson,
            new \DateTimeImmutable(),
            new \DateTimeImmutable()
        );

        $id = $this->repository->create($template);
        return cloneTemplateWithId($template, $id);
    }

    /**
     * Update a template.
     *
     * @param int $id
     * @param string $name
     * @param string $pdfFilePath
     * @param string $fieldsJson
     * @return CertificateTemplate
     */
    public function updateTemplate(int $id, string $name, string $pdfFilePath, string $fieldsJson): CertificateTemplate
    {
        $template = $this->repository->findById($id);
        if (!$template) {
            throw new \RuntimeException("Template not found.");
        }

        $template->setName($name);
        $template->setPdfFilePath($pdfFilePath);
        $template->setFieldsJson($fieldsJson);

        $this->repository->update($template);
        return $template;
    }

    /**
     * Delete a template and remove its PDF file when contained in the templates directory.
     *
     * @param int $id
     * @return void
     */
    public function deleteTemplate(int $id): void
    {
        $template = $this->repository->findById($id);
        if (!$template) {
            throw new \RuntimeException("Template not found.");
        }

        $filePath = $template->getPdfFilePath();
        if (!empty($filePath) && function_exists('wp_upload_dir')) {
            $uploadDir = wp_upload_dir();
            $allowedBase = realpath($uploadDir['basedir'] . '/wp-academy/templates');
            $resolvedFile = realpath($filePath);
            if ($allowedBase !== false && $resolvedFile !== false) {
                $prefix = rtrim($allowedBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
                if (str_starts_with($resolvedFile, $prefix) && is_file($resolvedFile)) {
                    @unlink($resolvedFile);
                }
            }
        }

        $this->repository->delete($id);
    }

    /**
     * Get a template by ID.
     *
     * @param int $id
     * @return CertificateTemplate|null
     */
    public function getTemplate(int $id): ?CertificateTemplate
    {
        return $this->repository->findById($id);
    }

    /**
     * Get all templates.
     *
     * @param int $limit
     * @param int $offset
     * @return CertificateTemplate[]
     */
    public function findAll(int $limit = 100, int $offset = 0): array
    {
        return $this->repository->findAll($limit, $offset);
    }
}

function cloneTemplateWithId(CertificateTemplate $t, int $id): CertificateTemplate {
    return new CertificateTemplate(
        $id,
        $t->getName(),
        $t->getPdfFilePath(),
        $t->getFieldsJson(),
        $t->getCreatedAt(),
        $t->getUpdatedAt()
    );
}
