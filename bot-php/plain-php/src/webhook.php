<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Models\Product;
use App\Services\AffiliateLinkBuilder;
use App\Services\ApifyService;
use App\Services\TelegramService;

// Load environment variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

// Initialize services
$apifyService = new ApifyService();
$affiliateLinkBuilder = new AffiliateLinkBuilder();
$telegramService = new TelegramService();

// Get the raw POST data
$rawData = file_get_contents('php://input');

// Decode JSON
$payload = json_decode($rawData, true);

// Validate webhook request
if (!$apifyService->validateWebhookRequest($payload)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid webhook request']);
    exit;
}

// Process items
$items = $payload['data']['items'] ?? [];
$processedCount = 0;

foreach ($items as $item) {
    // Normalize item data
    $normalizedItem = $apifyService->normalizeItem($item);
    
    if (!$normalizedItem) {
        continue; // Skip invalid items
    }
    
    // Build affiliate link
    $normalizedItem['affiliate_link'] = $affiliateLinkBuilder->build($normalizedItem['url']);
    
    // Generate fingerprint
    $fingerprint = $apifyService->generateFingerprint(
        $normalizedItem['asin'],
        $normalizedItem['price_discount'],
        $normalizedItem['currency']
    );
    
    // Check if product already exists
    $existingProduct = Product::findByFingerprint($fingerprint);
    
    if ($existingProduct && $existingProduct->status === 'sent') {
        // Product already sent, skip
        continue;
    }
    
    // Check if product with same ASIN exists but price changed
    $sameAsinProduct = $existingProduct ?: Product::findByAsin($normalizedItem['asin']);
    $priceChanged = false;
    $oldPrice = null;
    
    if ($sameAsinProduct && $sameAsinProduct->price_discount !== $normalizedItem['price_discount']) {
        $priceChanged = true;
        $oldPrice = $sameAsinProduct->price_discount;
    }
    
    // Create or update product
    $product = $existingProduct ?: new Product();
    $product->asin = $normalizedItem['asin'];
    $product->title = $normalizedItem['title'];
    $product->image_url = $normalizedItem['image'];
    $product->price_original = $normalizedItem['price_original'];
    $product->price_discount = $normalizedItem['price_discount'];
    $product->currency = $normalizedItem['currency'];
    $product->affiliate_link = $normalizedItem['affiliate_link'];
    $product->fingerprint = $fingerprint;
    $product->apify_item_id = $normalizedItem['id'] ?? null;
    $product->status = 'queued';
    
    // Save product
    $product->save();
    
    // Send to Telegram
    $telegramService->sendProductMessage($product, $priceChanged, $oldPrice);
    
    $processedCount++;
}

// Return success response
http_response_code(200);
echo json_encode([
    'success' => true,
    'message' => "Processed {$processedCount} items"
]);