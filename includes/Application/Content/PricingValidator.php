<?php
/**
 * Pricing Validator.
 *
 * @package WPAcademy\Application\Content
 */

declare(strict_types=1);

namespace WPAcademy\Application\Content;

class PricingValidator
{
    /**
     * Validate pricing metadata for a Course or Lesson.
     *
     * @param string $pricingMode 'free' or 'paid'.
     * @param mixed $price The price in minor units.
     * @param string|null $currency ISO 4217 3-character code.
     * @return bool True if valid, false otherwise.
     */
    public function isValid(string $pricingMode, $price = null, ?string $currency = null): bool
    {
        if ($pricingMode === 'free') {
            return true;
        }

        if ($pricingMode === 'paid') {
            if ($price === null || !is_numeric($price)) {
                return false;
            }

            $priceInt = (int) $price;
            if ($priceInt < 0 || (string) $priceInt !== (string) $price) {
                return false; // Must be integer and >= 0
            }

            if (empty($currency) || strlen($currency) !== 3) {
                return false;
            }

            return true;
        }

        return false;
    }
}
