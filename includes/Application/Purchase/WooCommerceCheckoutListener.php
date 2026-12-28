<?php
/**
 * WooCommerce Checkout Listener.
 *
 * @package WPAcademy\Application\Purchase
 */

declare(strict_types=1);

namespace WPAcademy\Application\Purchase;

class WooCommerceCheckoutListener
{
    private PaymentFulfillmentService $fulfillmentService;

    public function __construct(PaymentFulfillmentService $fulfillmentService)
    {
        $this->fulfillmentService = $fulfillmentService;
    }

    public function init(): void
    {
        // Hook into WooCommerce order completion
        add_action('woocommerce_order_status_completed', [$this, 'handleCompletedOrder']);
    }

    /**
     * Handle when a WooCommerce order is marked as completed.
     *
     * @param int $orderId
     * @return void
     */
    public function handleCompletedOrder(int $orderId): void
    {
        if (!function_exists('wc_get_order')) {
            return;
        }

        $order = wc_get_order($orderId);
        if (!$order) {
            return;
        }

        $userId = $order->get_user_id();
        if ($userId <= 0) {
            // Guest checkout not supported for academy courses currently,
            // or we'd need to create a user account. 
            // Assuming WooCommerce is configured to require accounts.
            return;
        }

        // Loop through order items and find linked courses/lessons
        foreach ($order->get_items() as $item) {
            /** @var \WC_Order_Item_Product $item */
            $wcProductId = $item->get_product_id();
            
            // Support canonical WooCommerceAdapter meta keys with legacy linked-key fallback.
            $academyCourseId = (int) get_post_meta($wcProductId, '_wp_academy_course_id', true);
            if ($academyCourseId <= 0) {
                $academyCourseId = (int) get_post_meta($wcProductId, '_wp_academy_linked_course_id', true);
            }
            $academyLessonId = (int) get_post_meta($wcProductId, '_wp_academy_lesson_id', true);
            if ($academyLessonId <= 0) {
                $academyLessonId = (int) get_post_meta($wcProductId, '_wp_academy_linked_lesson_id', true);
            }

            $productId = 0;
            $productType = '';

            if ($academyLessonId > 0) {
                $productId = $academyLessonId;
                $productType = 'lesson';
            } elseif ($academyCourseId > 0) {
                $productId = $academyCourseId;
                $productType = 'course';
            }

            if ($productId > 0) {
                $amountMinorUnits = (int) round(((float)$item->get_total()) * 100);
                $currency = $order->get_currency();

                try {
                    $this->fulfillmentService->fulfillOrder(
                        $userId,
                        $productType,
                        $productId,
                        $amountMinorUnits,
                        $currency,
                        'woocommerce',
                        (string) $orderId
                    );
                } catch (\Exception $e) {
                    // Log error but continue with other items
                    error_log('Failed to fulfill WP Academy product via WC Order ' . $orderId . ': ' . $e->getMessage());
                }
            }
        }
    }
}
