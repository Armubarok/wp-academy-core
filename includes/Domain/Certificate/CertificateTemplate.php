<?php
/**
 * Certificate Template Entity.
 *
 * @package WPAcademy\Domain\Certificate
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Certificate;

class CertificateTemplate
{
    private ?int $id;
    private string $name;
    private string $pdfFilePath;
    private string $fieldsJson;
    private \DateTimeImmutable $createdAt;
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        ?int $id,
        string $name,
        string $pdfFilePath,
        string $fieldsJson,
        \DateTimeImmutable $createdAt,
        \DateTimeImmutable $updatedAt
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->pdfFilePath = $pdfFilePath;
        $this->fieldsJson = $fieldsJson;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPdfFilePath(): string
    {
        return $this->pdfFilePath;
    }

    public function getFieldsJson(): string
    {
        return $this->fieldsJson;
    }

    public function getFields(): array
    {
        $decoded = json_decode($this->fieldsJson, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function setPdfFilePath(string $pdfFilePath): void
    {
        $this->pdfFilePath = $pdfFilePath;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function setFieldsJson(string $fieldsJson): void
    {
        $this->fieldsJson = $fieldsJson;
        $this->updatedAt = new \DateTimeImmutable();
    }
}
