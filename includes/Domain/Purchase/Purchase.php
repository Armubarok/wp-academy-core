<?php
/**
 * Purchase Entity.
 *
 * @package WPAcademy\Domain\Purchase
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Purchase;

/**
 * Represents an immutable historical purchase record.
 */
class Purchase
{
    private ?int $id;
    private int $userId;
    private string $productType;
    private int $productId;
    private int $amountMinorUnits;
    private string $currency;
    private string $status;
    private string $provider;
    private ?string $providerReference;
    private \DateTimeImmutable $createdAt;
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        int $userId,
        string $productType,
        int $productId,
        int $amountMinorUnits,
        string $currency,
        string $status,
        string $provider,
        ?string $providerReference,
        ?\DateTimeImmutable $createdAt = null,
        ?\DateTimeImmutable $updatedAt = null,
        ?int $id = null
    ) {
        $this->userId = $userId;
        $this->productType = $productType;
        $this->productId = $productId;
        $this->amountMinorUnits = $amountMinorUnits;
        $this->currency = $currency;
        $this->status = $status;
        $this->provider = $provider;
        $this->providerReference = $providerReference;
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

    public function getProductType(): string
    {
        return $this->productType;
    }

    public function getProductId(): int
    {
        return $this->productId;
    }

    public function getAmountMinorUnits(): int
    {
        return $this->amountMinorUnits;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getProvider(): string
    {
        return $this->provider;
    }

    public function getProviderReference(): ?string
    {
        return $this->providerReference;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
