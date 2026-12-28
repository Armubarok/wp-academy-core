<?php
/**
 * Payment Fulfillment Service.
 * Orchestrates creating a purchase record and granting entitlements.
 *
 * @package WPAcademy\Application\Purchase
 */

declare(strict_types=1);

namespace WPAcademy\Application\Purchase;

use WPAcademy\Application\Entitlement\EntitlementService;
use WPAcademy\Domain\Purchase\Purchase;

class PaymentFulfillmentService
{
    private PurchaseService $purchaseService;
    private EntitlementService $entitlementService;

    public function __construct(
        PurchaseService $purchaseService,
        EntitlementService $entitlementService
    ) {
        $this->purchaseService = $purchaseService;
        $this->entitlementService = $entitlementService;
    }

    /**
     * Fulfill an order by creating a purchase and granting an entitlement.
     *
     * @param int $userId
     * @param string $productType 'course' or 'lesson'
     * @param int $productId
     * @param int $amountMinorUnits
     * @param string $currency
     * @param string $provider
     * @param string $providerReference
     * @return Purchase
     * @throws \Exception
     */
    public function fulfillOrder(
        int $userId,
        string $productType,
        int $productId,
        int $amountMinorUnits,
        string $currency,
        string $provider,
        string $providerReference
    ): Purchase {
        // 1. Idempotency Check: Does this purchase already exist?
        $existingPurchases = $this->purchaseService->findByProviderReference($provider, $providerReference);
        
        if (!empty($existingPurchases)) {
            $purchase = $existingPurchases[0];
        } else {
            // 2. Create the completed purchase record
            $purchase = $this->purchaseService->createPurchase(
                $userId,
                $productType,
                $productId,
                $amountMinorUnits,
                $currency,
                'completed',
                $provider,
                $providerReference
            );
        }

        // 3. Grant the entitlement based on product type
        $this->entitlementService->grantFromPurchase($purchase);

        return $purchase;
    }
}
