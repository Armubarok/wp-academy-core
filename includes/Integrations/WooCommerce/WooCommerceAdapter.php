<?php
/**
 * WooCommerce Commerce Adapter.
 *
 * @package WPAcademy\Integrations\WooCommerce
 */

declare(strict_types=1);

namespace WPAcademy\Integrations\WooCommerce;

use WPAcademy\Application\Purchase\PurchaseService;
use WPAcademy\Application\Entitlement\EntitlementService;
use WPAcademy\Domain\Purchase\PurchaseRepositoryInterface;

class WooCommerceAdapter
{
    private PurchaseService $purchaseService;
    private EntitlementService $entitlementService;
    private PurchaseRepositoryInterface $purchaseRepository;
    
    public const PROVIDER_NAME = 'woocommerce';
    public const COURSE_META_KEY = '_wp_academy_course_id';
    public const LESSON_META_KEY = '_wp_academy_lesson_id';
    public const ITEM_TYPE_META_KEY = '_wp_academy_item_type';

    public function __construct(
        PurchaseService $purchaseService,
        EntitlementService $entitlementService,
        PurchaseRepositoryInterface $purchaseRepository
    ) {
        $this->purchaseService = $purchaseService;
        $this->entitlementService = $entitlementService;
        $this->purchaseRepository = $purchaseRepository;
    }

    public function init(): void
    {
        // Fail safely if WooCommerce is not active
        if (!function_exists('WC') || !class_exists('WooCommerce')) {
            return;
        }

        // Order Lifecycle Hooks
        add_action('woocommerce_order_status_processing', [$this, 'handleOrderCompleted']);
        add_action('woocommerce_order_status_completed', [$this, 'handleOrderCompleted']);
        
        add_action('woocommerce_order_status_refunded', [$this, 'handleOrderRevoked']);
        add_action('woocommerce_order_status_cancelled', [$this, 'handleOrderRevoked']);

        // Admin Product Mapping UI
        add_action('woocommerce_product_options_general_product_data', [$this, 'renderProductMetabox']);
        add_action('woocommerce_process_product_meta', [$this, 'saveProductMetabox']);
    }

    /**
     * Handle eligible order completion (processing or completed).
     *
     * @param int $orderId
     */
    public function handleOrderCompleted(int $orderId): void
    {
        $order = wc_get_order($orderId);
        if (!$order || !is_a($order, 'WC_Order')) {
            return;
        }

        $userId = $order->get_customer_id();
        if ($userId <= 0) {
            // LMS requires a valid WordPress user.
            error_log(sprintf('WP Academy WooCommerce Adapter: Guest order #%d cannot be granted LMS access.', $orderId));
            return;
        }

        $existingPurchases = $this->purchaseRepository->findByProviderReference(self::PROVIDER_NAME, (string) $orderId);
        $existingCourseIds = [];
        $existingLessonIds = [];
        foreach ($existingPurchases as $purchase) {
            if ($purchase->getProductType() === 'course') {
                $existingCourseIds[] = $purchase->getProductId();
            } elseif ($purchase->getProductType() === 'lesson') {
                $existingLessonIds[] = $purchase->getProductId();
            }
        }

        $items = $order->get_items();
        foreach ($items as $item) {
            if (!($item instanceof \WC_Order_Item_Product)) {
                continue;
            }
            $productId = $item->get_product_id();
            
            // Check if this WC product is mapped to an LMS course or lesson
            $itemType = get_post_meta($productId, self::ITEM_TYPE_META_KEY, true);
            $courseId = (int) get_post_meta($productId, self::COURSE_META_KEY, true);
            $lessonId = (int) get_post_meta($productId, self::LESSON_META_KEY, true);

            // Handle Lesson purchase
            if ($itemType === 'lesson' || ($lessonId > 0 && $courseId <= 0)) {
                if ($lessonId <= 0 || get_post_type($lessonId) !== \WPAcademy\Content\LessonPostType::SLUG) {
                    continue;
                }

                if (in_array($lessonId, $existingLessonIds, true)) {
                    // Ensure entitlement exists
                    foreach ($existingPurchases as $purchase) {
                        if ($purchase->getProductType() === 'lesson' && $purchase->getProductId() === $lessonId) {
                            try {
                                $this->entitlementService->grantFromPurchase($purchase);
                            } catch (\Throwable $e) {
                                error_log("WP Academy WooCommerce Adapter: Error re-granting entitlement for Order #$orderId: " . $e->getMessage());
                            }
                        }
                    }
                    continue;
                }

                try {
                    $purchaseAmount = (int) round((float) $item->get_total() * 100);
                    $currency = $order->get_currency() ?: 'USD';

                    $purchase = $this->purchaseService->createPurchase(
                        $userId,
                        'lesson',
                        $lessonId,
                        $purchaseAmount,
                        $currency,
                        'completed',
                        self::PROVIDER_NAME,
                        (string) $orderId
                    );

                    $this->entitlementService->grantFromPurchase($purchase);
                } catch (\Throwable $e) {
                    error_log("WP Academy WooCommerce Adapter: Error processing Order #$orderId for Lesson #$lessonId: " . $e->getMessage());
                }
                continue;
            }

            // Handle Course purchase
            if ($courseId <= 0) {
                continue; // Not an LMS course
            }

            // Verify course exists
            if (get_post_type($courseId) !== \WPAcademy\Content\CoursePostType::SLUG) {
                continue;
            }

            // Idempotency: skip if already processed for this specific course in this order
            if (in_array($courseId, $existingCourseIds, true)) {
                // Ensure entitlement is also present
                foreach ($existingPurchases as $purchase) {
                    if ($purchase->getProductType() === 'course' && $purchase->getProductId() === $courseId) {
                        try {
                            $this->entitlementService->grantFromPurchase($purchase);
                        } catch (\Throwable $e) {
                            error_log("WP Academy WooCommerce Adapter: Error re-granting entitlement for Order #$orderId: " . $e->getMessage());
                        }
                    }
                }
                continue;
            }

            try {
                // 1. Create Purchase
                $purchaseAmount = (int) round((float) $item->get_total() * 100);
                $currency = $order->get_currency() ?: 'USD';
                
                $purchase = $this->purchaseService->createPurchase(
                    $userId,
                    'course',
                    $courseId,
                    $purchaseAmount,
                    $currency,
                    'completed',
                    self::PROVIDER_NAME,
                    (string) $orderId
                );

                // 2. Grant Entitlement
                $this->entitlementService->grantFromPurchase($purchase);

            } catch (\Throwable $e) {
                error_log("WP Academy WooCommerce Adapter: Error processing Order #$orderId for Course #$courseId: " . $e->getMessage());
            }
        }
    }

    /**
     * Handle order refunds and cancellations.
     *
     * @param int $orderId
     */
    public function handleOrderRevoked(int $orderId): void
    {
        $existingPurchases = $this->purchaseRepository->findByProviderReference(self::PROVIDER_NAME, (string) $orderId);
        
        foreach ($existingPurchases as $purchase) {
            $entitlement = $this->entitlementService->findByPurchase((int) $purchase->getId());
            if ($entitlement && $entitlement->getStatus() === 'active') {
                try {
                    $this->entitlementService->revoke($entitlement);
                } catch (\Throwable $e) {
                    error_log("WP Academy WooCommerce Adapter: Error revoking entitlement for Purchase #" . $purchase->getId() . ": " . $e->getMessage());
                }
            }
        }
    }

    /**
     * Render the custom field in WooCommerce Product Data metabox.
     */
    public function renderProductMetabox(): void
    {
        global $post;

        echo '<div class="options_group">';
        
        wp_nonce_field('wpa_save_wc_product_map', 'wpa_wc_product_map_nonce');

        $currentItemType = get_post_meta($post->ID, self::ITEM_TYPE_META_KEY, true) ?: 'course';
        $currentCourseId = get_post_meta($post->ID, self::COURSE_META_KEY, true);
        $currentLessonId = get_post_meta($post->ID, self::LESSON_META_KEY, true);

        // Fetch Courses
        $courses = get_posts([
            'post_type'      => \WPAcademy\Content\CoursePostType::SLUG,
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
        ]);

        $courseOptions = ['0' => __('— Not mapped to LMS —', 'wp-academy-core')];
        foreach ($courses as $course) {
            $courseOptions[$course->ID] = $course->post_title;
        }

        // Fetch Lessons
        $lessons = get_posts([
            'post_type'      => \WPAcademy\Content\LessonPostType::SLUG,
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
        ]);

        $lessonOptions = ['0' => __('— Not mapped to LMS —', 'wp-academy-core')];
        foreach ($lessons as $lesson) {
            $cId = (int) get_post_meta($lesson->ID, '_wp_academy_course_id', true);
            $parentTitle = $cId > 0 ? get_the_title($cId) : '';
            $label = $lesson->post_title;
            if (!empty($parentTitle)) {
                $label .= ' (' . $parentTitle . ')';
            }
            $lessonOptions[$lesson->ID] = $label;
        }

        woocommerce_wp_select([
            'id'          => self::ITEM_TYPE_META_KEY,
            'label'       => __('LMS Item Type', 'wp-academy-core'),
            'description' => __('Select whether this product sells an entire Course or an individual Lesson.', 'wp-academy-core'),
            'desc_tip'    => true,
            'options'     => [
                'course' => __('Complete Course', 'wp-academy-core'),
                'lesson' => __('Individual Lesson', 'wp-academy-core'),
            ],
            'value'       => $currentItemType,
        ]);

        echo '<div id="wpa_wc_course_row" style="' . ($currentItemType === 'lesson' ? 'display:none;' : '') . '">';
        woocommerce_wp_select([
            'id'          => self::COURSE_META_KEY,
            'label'       => __('Linked LMS Course', 'wp-academy-core'),
            'description' => __('When purchased, access to this course will be granted.', 'wp-academy-core'),
            'desc_tip'    => true,
            'options'     => $courseOptions,
            'value'       => $currentCourseId,
        ]);
        echo '</div>';

        echo '<div id="wpa_wc_lesson_row" style="' . ($currentItemType === 'lesson' ? '' : 'display:none;') . '">';
        woocommerce_wp_select([
            'id'          => self::LESSON_META_KEY,
            'label'       => __('Linked LMS Lesson', 'wp-academy-core'),
            'description' => __('When purchased, individual access to this lesson will be granted.', 'wp-academy-core'),
            'desc_tip'    => true,
            'options'     => $lessonOptions,
            'value'       => $currentLessonId,
        ]);
        echo '</div>';

        echo '<script>
            (function() {
                var typeSelect = document.getElementById("' . esc_js(self::ITEM_TYPE_META_KEY) . '");
                var courseRow = document.getElementById("wpa_wc_course_row");
                var lessonRow = document.getElementById("wpa_wc_lesson_row");
                if (typeSelect && courseRow && lessonRow) {
                    typeSelect.addEventListener("change", function() {
                        if (this.value === "lesson") {
                            courseRow.style.display = "none";
                            lessonRow.style.display = "block";
                        } else {
                            courseRow.style.display = "block";
                            lessonRow.style.display = "none";
                        }
                    });
                }
            })();
        </script>';

        echo '</div>';
    }

    /**
     * Save the product mapping.
     *
     * @param int $postId
     */
    public function saveProductMetabox(int $postId): void
    {
        if (!isset($_POST['wpa_wc_product_map_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wpa_wc_product_map_nonce'])), 'wpa_save_wc_product_map')) {
            return;
        }

        if (!current_user_can('edit_post', $postId)) {
            return;
        }

        // Save Item Type
        $itemType = isset($_POST[self::ITEM_TYPE_META_KEY]) ? sanitize_text_field(wp_unslash($_POST[self::ITEM_TYPE_META_KEY])) : 'course';
        if (in_array($itemType, ['course', 'lesson'], true)) {
            update_post_meta($postId, self::ITEM_TYPE_META_KEY, $itemType);
        }

        // Save Course mapping
        if (isset($_POST[self::COURSE_META_KEY])) {
            $courseId = absint($_POST[self::COURSE_META_KEY]);
            
            if ($courseId > 0 && get_post_type($courseId) === \WPAcademy\Content\CoursePostType::SLUG) {
                update_post_meta($postId, self::COURSE_META_KEY, $courseId);
            } else {
                delete_post_meta($postId, self::COURSE_META_KEY);
            }
        }

        // Save Lesson mapping
        if (isset($_POST[self::LESSON_META_KEY])) {
            $lessonId = absint($_POST[self::LESSON_META_KEY]);
            
            if ($lessonId > 0 && get_post_type($lessonId) === \WPAcademy\Content\LessonPostType::SLUG) {
                update_post_meta($postId, self::LESSON_META_KEY, $lessonId);
            } else {
                delete_post_meta($postId, self::LESSON_META_KEY);
            }
        }
    }
}
