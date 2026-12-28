<?php
/**
 * Entitlement Service.
 *
 * @package WPAcademy\Application\Entitlement
 */

declare(strict_types=1);

namespace WPAcademy\Application\Entitlement;

use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;
use WPAcademy\Domain\Entitlement\Entitlement;
use WPAcademy\Domain\Entitlement\EntitlementRepositoryInterface;
use WPAcademy\Domain\Purchase\Purchase;

class EntitlementService
{
    private EntitlementRepositoryInterface $entitlementRepository;

    public function __construct(EntitlementRepositoryInterface $entitlementRepository)
    {
        $this->entitlementRepository = $entitlementRepository;
    }

    /**
     * Grant an entitlement based on a Purchase.
     *
     * @param Purchase $purchase
     * @return Entitlement
     * @throws \RuntimeException If the entitlement already exists (idempotency) or is invalid.
     */
    public function grantFromPurchase(Purchase $purchase): Entitlement
    {
        // 1. Idempotency check: does this exact purchase already have an entitlement?
        $existing = $this->entitlementRepository->findByPurchase((int) $purchase->getId());
        if ($existing !== null) {
            return $existing; // Idempotent success
        }

        // 2. Map Purchase to Entitlement Source
        $source = $purchase->getProductType() === 'course' ? 'course_purchase' : 'lesson_purchase';
        
        $entitlement = new Entitlement(
            $purchase->getUserId(),
            $purchase->getProductType(),
            $purchase->getProductId(),
            $source,
            $purchase->getId(),
            'active'
        );

        return $this->entitlementRepository->create($entitlement);
    }

    /**
     * Grant an entitlement administratively.
     *
     * @param int $userId
     * @param string $resourceType 'course' or 'lesson'
     * @param int $resourceId
     * @param \DateTimeImmutable|null $expiresAt
     * @return Entitlement
     * @throws \InvalidArgumentException If inputs are invalid.
     */
    public function grantAdmin(int $userId, string $resourceType, int $resourceId, ?\DateTimeImmutable $expiresAt = null): Entitlement
    {
        if ($userId <= 0) {
            throw new \InvalidArgumentException("Invalid User ID.");
        }

        if (!in_array($resourceType, ['course', 'lesson'], true)) {
            throw new \InvalidArgumentException("Invalid resource type. Must be 'course' or 'lesson'.");
        }

        $this->validateResourceExists($resourceType, $resourceId);

        $entitlement = new Entitlement(
            $userId,
            $resourceType,
            $resourceId,
            'admin_grant',
            null,
            'active',
            null,
            $expiresAt
        );

        return $this->entitlementRepository->create($entitlement);
    }

    /**
     * Revoke an entitlement.
     *
     * @param Entitlement $entitlement
     * @return void
     */
    public function revoke(Entitlement $entitlement): void
    {
        $entitlement->revoke();
        $this->entitlementRepository->update($entitlement);
    }

    /**
     * Suspend an entitlement.
     *
     * @param Entitlement $entitlement
     * @return void
     */
    public function suspend(Entitlement $entitlement): void
    {
        $entitlement->suspend();
        $this->entitlementRepository->update($entitlement);
    }

    /**
     * Find active entitlements for a given user and resource.
     *
     * @param int $userId
     * @param string $resourceType
     * @param int $resourceId
     * @return Entitlement[]
     */
    public function findActiveForResource(int $userId, string $resourceType, int $resourceId): array
    {
        return $this->entitlementRepository->findActiveForResource($userId, $resourceType, $resourceId);
    }

    /**
     * Find all entitlements for a user.
     *
     * @param int $userId
     * @return Entitlement[]
     */
    public function findByUserId(int $userId): array
    {
        return $this->entitlementRepository->findByUserId($userId);
    }

    /**
     * Find all entitlements with pagination.
     *
     * @param int $limit
     * @param int $offset
     * @return Entitlement[]
     */
    public function findAll(int $limit = 20, int $offset = 0): array
    {
        return $this->entitlementRepository->findAll($limit, $offset);
    }

    /**
     * Count all entitlements.
     *
     * @return int
     */
    public function countAll(): int
    {
        return $this->entitlementRepository->countAll();
    }

    /**
     * Find an entitlement by Purchase ID.
     *
     * @param int $purchaseId
     * @return Entitlement|null
     */
    public function findByPurchase(int $purchaseId): ?Entitlement
    {
        return $this->entitlementRepository->findByPurchase($purchaseId);
    }

    private function validateResourceExists(string $resourceType, int $resourceId): void
    {
        $post = get_post($resourceId);
        if (!$post) {
            throw new \InvalidArgumentException("Resource ID {$resourceId} does not exist.");
        }

        $expectedType = $resourceType === 'course' ? CoursePostType::SLUG : LessonPostType::SLUG;
        if ($post->post_type !== $expectedType) {
            throw new \InvalidArgumentException("Resource ID {$resourceId} is not a valid {$resourceType}.");
        }
    }
}
