<?php
/**
 * Purchase Service.
 *
 * @package WPAcademy\Application\Purchase
 */

declare(strict_types=1);

namespace WPAcademy\Application\Purchase;

use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;
use WPAcademy\Domain\Purchase\Purchase;
use WPAcademy\Domain\Purchase\PurchaseRepositoryInterface;

class PurchaseService
{
    private PurchaseRepositoryInterface $purchaseRepository;

    public function __construct(PurchaseRepositoryInterface $purchaseRepository)
    {
        $this->purchaseRepository = $purchaseRepository;
    }

    /**
     * Create a new immutable purchase.
     *
     * @param int $userId
     * @param string $productType 'course' or 'lesson'
     * @param int $productId
     * @param int $amountMinorUnits
     * @param string $currency
     * @param string $status
     * @param string $provider
     * @param string|null $providerReference
     * @return Purchase
     * @throws \InvalidArgumentException If validation fails.
     */
    public function createPurchase(
        int $userId,
        string $productType,
        int $productId,
        int $amountMinorUnits,
        string $currency,
        string $status,
        string $provider,
        ?string $providerReference = null
    ): Purchase {
        if ($userId <= 0) {
            throw new \InvalidArgumentException("Invalid User ID.");
        }

        if (!in_array($productType, ['course', 'lesson'], true)) {
            throw new \InvalidArgumentException("Invalid product type. Must be 'course' or 'lesson'.");
        }

        if ($amountMinorUnits < 0) {
            throw new \InvalidArgumentException("Amount must be >= 0.");
        }

        if (strlen($currency) !== 3) {
            throw new \InvalidArgumentException("Currency must be a 3-character ISO code.");
        }

        if (empty($status) || empty($provider)) {
            throw new \InvalidArgumentException("Status and provider are required.");
        }

        $this->validateProductExists($productType, $productId);

        $purchase = new Purchase(
            $userId,
            $productType,
            $productId,
            $amountMinorUnits,
            strtoupper($currency),
            $status,
            $provider,
            $providerReference
        );

        return $this->purchaseRepository->create($purchase);
    }

    private function validateProductExists(string $productType, int $productId): void
    {
        $post = get_post($productId);
        if (!$post) {
            throw new \InvalidArgumentException("Product ID {$productId} does not exist.");
        }

        $expectedType = $productType === 'course' ? CoursePostType::SLUG : LessonPostType::SLUG;
        if ($post->post_type !== $expectedType) {
            throw new \InvalidArgumentException("Product ID {$productId} is not a valid {$productType}.");
        }
    }

    /**
     * Find purchases by user.
     *
     * @param int $userId
     * @return Purchase[]
     */
    public function findByUserId(int $userId): array
    {
        return $this->purchaseRepository->findByUser($userId);
    }

    /**
     * Find all purchases with pagination.
     *
     * @param int $limit
     * @param int $offset
     * @return Purchase[]
     */
    public function findAll(int $limit = 20, int $offset = 0): array
    {
        return $this->purchaseRepository->findAll($limit, $offset);
    }

    /**
     * Find purchases by provider reference.
     *
     * @param string $provider
     * @param string $reference
     * @return Purchase[]
     */
    public function findByProviderReference(string $provider, string $reference): array
    {
        return $this->purchaseRepository->findByProviderReference($provider, $reference);
    }

    /**
     * Count all purchases.
     *
     * @return int
     */
    public function countAll(): int
    {
        return $this->purchaseRepository->countAll();
    }
}
