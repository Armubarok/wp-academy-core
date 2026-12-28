<?php
/**
 * Entitlement Entity.
 *
 * @package WPAcademy\Domain\Entitlement
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Entitlement;

class Entitlement
{
    private ?int $id;
    private int $userId;
    private string $resourceType;
    private int $resourceId;
    private string $source;
    private ?int $purchaseId;
    private string $status;
    private \DateTimeImmutable $grantedAt;
    private ?\DateTimeImmutable $expiresAt;
    private ?\DateTimeImmutable $revokedAt;
    private \DateTimeImmutable $createdAt;
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        int $userId,
        string $resourceType,
        int $resourceId,
        string $source,
        ?int $purchaseId,
        string $status,
        ?\DateTimeImmutable $grantedAt = null,
        ?\DateTimeImmutable $expiresAt = null,
        ?\DateTimeImmutable $revokedAt = null,
        ?\DateTimeImmutable $createdAt = null,
        ?\DateTimeImmutable $updatedAt = null,
        ?int $id = null
    ) {
        $this->userId = $userId;
        $this->resourceType = $resourceType;
        $this->resourceId = $resourceId;
        $this->source = $source;
        $this->purchaseId = $purchaseId;
        $this->status = $status;
        $this->grantedAt = $grantedAt ?? new \DateTimeImmutable();
        $this->expiresAt = $expiresAt;
        $this->revokedAt = $revokedAt;
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
        $this->updatedAt = $updatedAt ?? clone $this->createdAt;
        $this->id = $id;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getResourceType(): string
    {
        return $this->resourceType;
    }

    public function getResourceId(): int
    {
        return $this->resourceId;
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function getPurchaseId(): ?int
    {
        return $this->purchaseId;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getGrantedAt(): \DateTimeImmutable
    {
        return $this->grantedAt;
    }

    public function getExpiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function getRevokedAt(): ?\DateTimeImmutable
    {
        return $this->revokedAt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function revoke(): void
    {
        $this->status = 'revoked';
        $this->revokedAt = new \DateTimeImmutable();
        $this->markUpdated();
    }

    public function suspend(): void
    {
        $this->status = 'suspended';
        $this->markUpdated();
    }

    public function isActive(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->expiresAt !== null && $this->expiresAt <= new \DateTimeImmutable()) {
            return false;
        }

        return true;
    }

    private function markUpdated(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
