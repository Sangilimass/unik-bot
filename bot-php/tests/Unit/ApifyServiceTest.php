<?php

namespace Tests\Unit;

use App\Services\ApifyService;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

class ApifyServiceTest extends TestCase
{
    private $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ApifyService();
    }

    public function testGenerateFingerprint()
    {
        $asin = 'B000EXAMPLE';
        $priceDiscount = '₹3,149';
        $currency = '₹';

        $fingerprint = $this->service->generateFingerprint($asin, $priceDiscount, $currency);

        // Verify fingerprint is a valid SHA-256 hash
        $this->assertEquals(64, strlen($fingerprint));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $fingerprint);

        // Verify same inputs produce same fingerprint
        $fingerprint2 = $this->service->generateFingerprint($asin, $priceDiscount, $currency);
        $this->assertEquals($fingerprint, $fingerprint2);

        // Verify different inputs produce different fingerprints
        $differentFingerprint = $this->service->generateFingerprint($asin, '₹3,150', $currency);
        $this->assertNotEquals($fingerprint, $differentFingerprint);
    }

    public function testNormalizeItem()
    {
        $item = [
            'asin' => 'B000EXAMPLE',
            'title' => 'Sample Product',
            'image' => 'https://example.com/image.jpg',
            'price_original' => '₹6,999',
            'price_discount' => '₹3,149',
            'currency' => '₹',
            'url' => 'https://www.amazon.in/dp/B000EXAMPLE',
        ];

        $normalized = $this->service->normalizeItem($item);

        $this->assertEquals($item['asin'], $normalized['asin']);
        $this->assertEquals($item['title'], $normalized['title']);
        $this->assertEquals($item['image'], $normalized['image']);
        $this->assertEquals($item['price_original'], $normalized['price_original']);
        $this->assertEquals($item['price_discount'], $normalized['price_discount']);
        $this->assertEquals($item['currency'], $normalized['currency']);
        $this->assertEquals($item['url'], $normalized['url']);
    }

    public function testNormalizeItemWithDifferentFieldNames()
    {
        $item = [
            'ASIN' => 'B000EXAMPLE',
            'productName' => 'Sample Product',
            'imageUrl' => 'https://example.com/image.jpg',
            'originalPrice' => '₹6,999',
            'salePrice' => '₹3,149',
            'currencySymbol' => '₹',
            'productUrl' => 'https://www.amazon.in/dp/B000EXAMPLE',
        ];

        $normalized = $this->service->normalizeItem($item);

        $this->assertEquals($item['ASIN'], $normalized['asin']);
        $this->assertEquals($item['productName'], $normalized['title']);
        $this->assertEquals($item['imageUrl'], $normalized['image']);
        $this->assertEquals($item['originalPrice'], $normalized['price_original']);
        $this->assertEquals($item['salePrice'], $normalized['price_discount']);
        $this->assertEquals($item['currencySymbol'], $normalized['currency']);
        $this->assertEquals($item['productUrl'], $normalized['url']);
    }

    public function testNormalizeItemWithMissingRequiredFields()
    {
        $item = [
            'image' => 'https://example.com/image.jpg',
            'price_original' => '₹6,999',
            'price_discount' => '₹3,149',
            'currency' => '₹',
        ];

        $normalized = $this->service->normalizeItem($item);

        $this->assertNull($normalized);
    }
}