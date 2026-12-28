<?php
/**
 * Entitlement Repository Interface.
 *
 * @package WPAcademy\Domain\Entitlement
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Entitlement;

interface EntitlementRepositoryInterface
{
    /**
     * Create a new entitlement record.
     *
     * @param Entitlement $entitlement
     * @return Entitlement
     */
    public function create(Entitlement $entitlement): Entitlement;

    /**
     * Update an existing entitlement record.
     *
     * @param Entitlement $entitlement
     * @return void
     */
    public function update(Entitlement $entitlement): void;

    /**
     * Find an entitlement by ID.
     *
     * @param int $id
     * @return Entitlement|null
     */
    public function findById(int $id): ?Entitlement;

    /**
     * Find active entitlements for a given user and resource.
     *
     * @param int $userId
     * @param string $resourceType
     * @param int $resourceId
     * @return Entitlement[]
     */
    public function findActiveForResource(int $userId, string $resourceType, int $resourceId): array;

    /**
     * Find an entitlement by Purchase ID.
     *
     * @param int $purchaseId
     * @return Entitlement|null
     */
    public function findByPurchase(int $purchaseId): ?Entitlement;

    /**
     * Find entitlements for a given user.
     *
     * @param int $userId
     * @return Entitlement[]
     */
    public function findByUserId(int $userId): array;

    /**
     * Find all entitlements with pagination.
     *
     * @param int $limit
     * @param int $offset
     * @return Entitlement[]
     */
    public function findAll(int $limit, int $offset): array;

    /**
     * Count all entitlements.
     *
     * @return int
     */
    public function countAll(): int;
}
