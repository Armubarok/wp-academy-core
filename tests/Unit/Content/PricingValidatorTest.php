<?php
/**
 * Pricing Validator Test.
 *
 * @package WPAcademy\Tests\Unit\Content
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Content;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Content\PricingValidator;

class PricingValidatorTest extends TestCase
{
    public function testFreeMode()
    {
        $validator = new PricingValidator();
        
        $this->assertTrue($validator->isValid('free'));
        $this->assertTrue($validator->isValid('free', 1000, 'USD')); // Ignores price/currency
    }

    public function testPaidModeValid()
    {
        $validator = new PricingValidator();
        
        $this->assertTrue($validator->isValid('paid', 5000, 'USD'));
        $this->assertTrue($validator->isValid('paid', 0, 'EUR')); // 0 is valid for paid if needed, though rare
    }

    public function testPaidModeMissingPriceOrCurrency()
    {
        $validator = new PricingValidator();
        
        $this->assertFalse($validator->isValid('paid'));
        $this->assertFalse($validator->isValid('paid', 5000));
        $this->assertFalse($validator->isValid('paid', null, 'USD'));
    }

    public function testPaidModeInvalidPrice()
    {
        $validator = new PricingValidator();
        
        $this->assertFalse($validator->isValid('paid', -100, 'USD'));
        $this->assertFalse($validator->isValid('paid', '50.50', 'USD')); // minor units only
        $this->assertFalse($validator->isValid('paid', 'abc', 'USD'));
    }

    public function testPaidModeInvalidCurrency()
    {
        $validator = new PricingValidator();
        
        $this->assertFalse($validator->isValid('paid', 5000, 'US')); // 2 chars
        $this->assertFalse($validator->isValid('paid', 5000, 'USDD')); // 4 chars
    }
}
