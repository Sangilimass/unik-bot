<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\TelegramService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ApifyWebhookTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();

        // Mock the Telegram API calls
        Http::fake([
            'https://api.telegram.org/bot*' => Http::response([
                'ok' => true,
                'result' => [
                    'message_id' => 12345,
                    'chat' => ['id' => -1001234567890]
                ]
            ], 200),
        ]);
    }

    public function testApifyWebhookProcessesItemCorrectly()
    {
        // Sample Apify webhook payload
        $payload = [
            'resource' => [
                'id' => 'dataset123',
                'actId' => 'actor123'
            ],
            'data' => [
                'items' => [
                    [
                        'asin' => 'B000EXAMPLE',
                        'title' => 'Sample Product',
                        'image' => 'https://example.com/image.jpg',
                        'price_original' => '₹6,999',
                        'price_discount' => '₹3,149',
                        'currency' => '₹',
                        'url' => 'https://www.amazon.in/dp/B000EXAMPLE',
                    ]
                ]
            ]
        ];

        // Send webhook request
        $response = $this->postJson('/webhook/apify', $payload);

        // Assert response is successful
        $response->assertStatus(200);

        // Assert product was saved to database
        $this->assertDatabaseHas('products', [
            'asin' => 'B000EXAMPLE',
            'title' => 'Sample Product',
            'status' => 'queued',
        ]);

        // Get the product from database
        $product = Product::where('asin', 'B000EXAMPLE')->first();

        // Assert affiliate link was built correctly
        $this->assertStringContainsString('tag=sangili428203-21', $product->affiliate_link);

        // Assert fingerprint was generated
        $this->assertNotNull($product->fingerprint);
    }

    public function testDuplicateProductIsNotProcessedTwice()
    {
        // Create a product that's already been sent
        $existingProduct = Product::create([
            'asin' => 'B000EXAMPLE',
            'title' => 'Sample Product',
            'image_url' => 'https://example.com/image.jpg',
            'price_original' => '₹6,999',
            'price_discount' => '₹3,149',
            'currency' => '₹',
            'affiliate_link' => 'https://www.amazon.in/dp/B000EXAMPLE?tag=sangili428203-21',
            'fingerprint' => hash('sha256', 'B000EXAMPLE|₹3,149|₹'),
            'apify_item_id' => 'item123',
            'status' => 'sent',
            'sent_at' => now(),
            'telegram_message_id' => 12345
        ]);

        // Sample Apify webhook payload with same product
        $payload = [
            'resource' => [
                'id' => 'dataset123',
                'actId' => 'actor123'
            ],
            'data' => [
                'items' => [
                    [
                        'asin' => 'B000EXAMPLE',
                        'title' => 'Sample Product',
                        'image' => 'https://example.com/image.jpg',
                        'price_original' => '₹6,999',
                        'price_discount' => '₹3,149',
                        'currency' => '₹',
                        'url' => 'https://www.amazon.in/dp/B000EXAMPLE',
                    ]
                ]
            ]
        ];

        // Send webhook request
        $response = $this->postJson('/webhook/apify', $payload);

        // Assert response is successful
        $response->assertStatus(200);

        // Assert no new product was created
        $this->assertEquals(1, Product::count());

        // Assert the existing product wasn't updated to queued
        $this->assertEquals('sent', Product::first()->status);
    }

    public function testPriceChangeDetection()
    {
        // Create a product that's already been sent
        $existingProduct = Product::create([
            'asin' => 'B000EXAMPLE',
            'title' => 'Sample Product',
            'image_url' => 'https://example.com/image.jpg',
            'price_original' => '₹6,999',
            'price_discount' => '₹3,149',
            'currency' => '₹',
            'affiliate_link' => 'https://www.amazon.in/dp/B000EXAMPLE?tag=sangili428203-21',
            'fingerprint' => hash('sha256', 'B000EXAMPLE|₹3,149|₹'),
            'apify_item_id' => 'item123',
            'status' => 'sent',
            'sent_at' => now(),
            'telegram_message_id' => 12345
        ]);

        // Sample Apify webhook payload with same product but different price
        $payload = [
            'resource' => [
                'id' => 'dataset123',
                'actId' => 'actor123'
            ],
            'data' => [
                'items' => [
                    [
                        'asin' => 'B000EXAMPLE',
                        'title' => 'Sample Product',
                        'image' => 'https://example.com/image.jpg',
                        'price_original' => '₹6,999',
                        'price_discount' => '₹2,999', // Lower price
                        'currency' => '₹',
                        'url' => 'https://www.amazon.in/dp/B000EXAMPLE',
                    ]
                ]
            ]
        ];

        // Send webhook request
        $response = $this->postJson('/webhook/apify', $payload);

        // Assert response is successful
        $response->assertStatus(200);

        // Assert product was updated with new price
        $this->assertDatabaseHas('products', [
            'asin' => 'B000EXAMPLE',
            'price_discount' => '₹2,999',
            'status' => 'queued', // Should be queued for sending again
        ]);

        // Assert HTTP request was made to Telegram API
        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.telegram.org/bot'.config('services.telegram.bot_token').'/sendPhoto' &&
                   str_contains($request['caption'], 'PRICE DROP');
        });
    }
}