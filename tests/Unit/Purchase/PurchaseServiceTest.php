<?php
/**
 * Purchase Service Test.
 *
 * @package WPAcademy\Tests\Unit\Purchase
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Purchase;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Purchase\PurchaseService;
use WPAcademy\Domain\Purchase\PurchaseRepositoryInterface;
use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;

class PurchaseServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $GLOBALS['mock_get_post'] = function($id) {
            global $mockPosts;
            return $mockPosts[$id] ?? null;
        };

        global $mockPosts;
        $mockPosts = [
            100 => (object) ['ID' => 100, 'post_type' => CoursePostType::SLUG],
            200 => (object) ['ID' => 200, 'post_type' => LessonPostType::SLUG],
            300 => (object) ['ID' => 300, 'post_type' => 'post'], // Invalid
        ];
    }

    public function testCreatePurchaseValidCourse()
    {
        $repo = $this->createMock(PurchaseRepositoryInterface::class);
        $repo->expects($this->once())->method('create')->willReturnArgument(0);
        
        $service = new PurchaseService($repo);
        
        $purchase = $service->createPurchase(1, 'course', 100, 5000, 'USD', 'completed', 'stripe', 'ch_123');
        
        $this->assertEquals(1, $purchase->getUserId());
        $this->assertEquals('course', $purchase->getProductType());
        $this->assertEquals(100, $purchase->getProductId());
        $this->assertEquals(5000, $purchase->getAmountMinorUnits());
        $this->assertEquals('USD', $purchase->getCurrency());
    }

    public function testCreatePurchaseInvalidProductType()
    {
        $repo = $this->createMock(PurchaseRepositoryInterface::class);
        $service = new PurchaseService($repo);
        
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Invalid product type");
        $service->createPurchase(1, 'ebook', 100, 5000, 'USD', 'completed', 'stripe');
    }

    public function testCreatePurchaseInvalidProductId()
    {
        $repo = $this->createMock(PurchaseRepositoryInterface::class);
        $service = new PurchaseService($repo);
        
        $this->expectException(\InvalidArgumentException::class);
        $service->createPurchase(1, 'course', 999, 5000, 'USD', 'completed', 'stripe');
    }

    public function testCreatePurchaseMismatchProductType()
    {
        $repo = $this->createMock(PurchaseRepositoryInterface::class);
        $service = new PurchaseService($repo);
        
        $this->expectException(\InvalidArgumentException::class);
        $service->createPurchase(1, 'course', 200, 5000, 'USD', 'completed', 'stripe'); // 200 is lesson
    }

    public function testCreatePurchaseNegativeAmount()
    {
        $repo = $this->createMock(PurchaseRepositoryInterface::class);
        $service = new PurchaseService($repo);
        
        $this->expectException(\InvalidArgumentException::class);
        $service->createPurchase(1, 'course', 100, -500, 'USD', 'completed', 'stripe');
    }

    public function testCreatePurchaseInvalidCurrency()
    {
        $repo = $this->createMock(PurchaseRepositoryInterface::class);
        $service = new PurchaseService($repo);
        
        $this->expectException(\InvalidArgumentException::class);
        $service->createPurchase(1, 'course', 100, 5000, 'US', 'completed', 'stripe'); // 2 chars
    }
}
