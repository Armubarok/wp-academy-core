<?php
/**
 * Purchase Repository Interface.
 *
 * @package WPAcademy\Domain\Purchase
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Purchase;

interface PurchaseRepositoryInterface
{
    /**
     * Create a new purchase record.
     *
     * @param Purchase $purchase The purchase to create.
     * @return Purchase The created purchase with populated ID.
     */
    public function create(Purchase $purchase): Purchase;

    /**
     * Find a purchase by ID.
     *
     * @param int $id The purchase ID.
     * @return Purchase|null
     */
    public function findById(int $id): ?Purchase;

    /**
     * Find purchases by user.
     *
     * @param int $userId The user ID.
     * @return Purchase[]
     */
    public function findByUser(int $userId): array;

    /**
     * Find purchases by provider reference.
     *
     * @param string $provider The provider.
     * @param string $reference The provider reference.
     * @return Purchase[]
     */
    public function findByProviderReference(string $provider, string $reference): array;

    /**
     * Find purchases by product.
     *
     * @param string $productType The product type.
     * @param int $productId The product ID.
     * @return Purchase[]
     */
    public function findByProduct(string $productType, int $productId): array;

    /**
     * Find all purchases with pagination.
     *
     * @param int $limit
     * @param int $offset
     * @return Purchase[]
     */
    public function findAll(int $limit, int $offset): array;

    /**
     * Count all purchases.
     *
     * @return int
     */
    public function countAll(): int;
}
