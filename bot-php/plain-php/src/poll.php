<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Models\Product;
use App\Services\AffiliateLinkBuilder;
use App\Services\ApifyService;
use App\Services\TelegramService;

// Load environment variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

// Initialize logger
$logger = new Monolog\Logger('apify-poll');
$logger->pushHandler(new Monolog\Handler\StreamHandler(__DIR__ . '/../logs/poll.log', Monolog\Logger::INFO));

// Initialize services
$apifyService = new ApifyService();
$affiliateLinkBuilder = new AffiliateLinkBuilder();
$telegramService = new TelegramService();

$logger->info('Starting Apify polling');

// Get configuration
$datasetId = $_ENV['APIFY_DATASET_ID'] ?? null;
$actorId = $_ENV['APIFY_ACTOR_ID'] ?? null;

if (!$datasetId && !$actorId) {
    $logger->error('No dataset ID or actor ID configured');
    exit(1);
}

try {
    // Poll for new items
    $items = $datasetId 
        ? $apifyService->pollDataset($datasetId) 
        : $apifyService->pollActorLatestRun($actorId);
    
    $logger->info('Retrieved ' . count($items) . ' items from Apify');
    
    $processedCount = 0;
    
    foreach ($items as $item) {
        // Normalize item data
        $normalizedItem = $apifyService->normalizeItem($item);
        
        if (!$normalizedItem) {
            $logger->warning('Invalid item data', ['item' => $item]);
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
            $logger->info('Product already sent, skipping', ['asin' => $normalizedItem['asin']]);
            continue;
        }
        
        // Check if product with same ASIN exists but price changed
        $sameAsinProduct = $existingProduct ?: Product::findByAsin($normalizedItem['asin']);
        $priceChanged = false;
        $oldPrice = null;
        
        if ($sameAsinProduct && $sameAsinProduct->price_discount !== $normalizedItem['price_discount']) {
            $priceChanged = true;
            $oldPrice = $sameAsinProduct->price_discount;
            $logger->info('Price changed for product', [
                'asin' => $normalizedItem['asin'],
                'old_price' => $oldPrice,
                'new_price' => $normalizedItem['price_discount']
            ]);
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
        $logger->info('Saved product', ['asin' => $product->asin, 'id' => $product->id]);
        
        // Send to Telegram
        $telegramService->sendProductMessage($product, $priceChanged, $oldPrice);
        
        $processedCount++;
    }
    
    $logger->info("Processed {$processedCount} items");
    
} catch (Exception $e) {
    $logger->error('Error polling Apify: ' . $e->getMessage(), ['exception' => $e]);
    exit(1);
}

$logger->info('Finished Apify polling');