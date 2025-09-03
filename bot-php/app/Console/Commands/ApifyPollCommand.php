<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\AffiliateLinkBuilder;
use App\Services\ApifyService;
use App\Services\TelegramService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ApifyPollCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'apify:poll {--limit=10 : Number of items to fetch} {--offset=0 : Offset for pagination}'; 

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Poll for new items from Apify dataset';

    /**
     * The Apify service instance.
     *
     * @var \App\Services\ApifyService
     */
    protected $apifyService;

    /**
     * The affiliate link builder instance.
     *
     * @var \App\Services\AffiliateLinkBuilder
     */
    protected $affiliateLinkBuilder;

    /**
     * The Telegram service instance.
     *
     * @var \App\Services\TelegramService
     */
    protected $telegramService;

    /**
     * Create a new command instance.
     *
     * @param  \App\Services\ApifyService  $apifyService
     * @param  \App\Services\AffiliateLinkBuilder  $affiliateLinkBuilder
     * @param  \App\Services\TelegramService  $telegramService
     * @return void
     */
    public function __construct(
        ApifyService $apifyService,
        AffiliateLinkBuilder $affiliateLinkBuilder,
        TelegramService $telegramService
    ) {
        parent::__construct();
        
        $this->apifyService = $apifyService;
        $this->affiliateLinkBuilder = $affiliateLinkBuilder;
        $this->telegramService = $telegramService;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $limit = $this->option('limit');
        $offset = $this->option('offset');
        
        $this->info("Polling Apify for new items (limit: {$limit}, offset: {$offset})...");
        
        try {
            // Poll for items
            $items = $this->apifyService->pollItems($limit, $offset);
            
            if (empty($items)) {
                $this->info('No items found.');
                return 0;
            }
            
            $this->info('Found ' . count($items) . ' items.');
            
            $processedCount = 0;
            $newCount = 0;
            $duplicateCount = 0;
            $priceChangeCount = 0;
            
            foreach ($items as $item) {
                try {
                    // Normalize the item data
                    $normalizedItem = $this->apifyService->normalizeItem($item);
                    
                    // Skip if required fields are missing
                    if (!$normalizedItem) {
                        $this->warn('Skipping item due to missing required fields.');
                        continue;
                    }
                    
                    // Build affiliate link
                    $affiliateLink = $this->affiliateLinkBuilder->build($normalizedItem['url']);
                    
                    // Generate fingerprint
                    $fingerprint = $this->apifyService->generateFingerprint(
                        $normalizedItem['asin'],
                        $normalizedItem['price_discount'],
                        $normalizedItem['currency']
                    );
                    
                    // Check if product with same fingerprint exists
                    $existingProduct = Product::where('fingerprint', $fingerprint)->first();
                    
                    if ($existingProduct && $existingProduct->sent_at) {
                        // Skip if already sent with same fingerprint
                        $duplicateCount++;
                        continue;
                    }
                    
                    // Check if product with same ASIN but different price exists
                    $priceChangedProduct = null;
                    if (!$existingProduct) {
                        $priceChangedProduct = Product::where('asin', $normalizedItem['asin'])
                            ->whereNotNull('sent_at')
                            ->latest()
                            ->first();
                    }
                    
                    // Create or update product
                    $product = $existingProduct ?: new Product();
                    $product->fill([
                        'asin' => $normalizedItem['asin'],
                        'title' => $normalizedItem['title'],
                        'image_url' => $normalizedItem['image'],
                        'price_original' => $normalizedItem['price_original'],
                        'price_discount' => $normalizedItem['price_discount'],
                        'currency' => $normalizedItem['currency'],
                        'affiliate_link' => $affiliateLink,
                        'fingerprint' => $fingerprint,
                        'apify_item_id' => $normalizedItem['id'] ?? null,
                        'status' => 'queued',
                    ]);
                    $product->save();
                    
                    // Queue the product for sending to Telegram
                    $isPriceChange = $priceChangedProduct !== null;
                    $this->telegramService->queueProductMessage($product, $isPriceChange);
                    
                    if ($isPriceChange) {
                        $priceChangeCount++;
                    } else {
                        $newCount++;
                    }
                    
                    $processedCount++;
                } catch (\Exception $e) {
                    $this->error('Error processing item: ' . $e->getMessage());
                    Log::error('Error processing Apify item', [
                        'error' => $e->getMessage(),
                        'item' => $item,
                    ]);
                }
            }
            
            $this->info("Processed {$processedCount} items: {$newCount} new, {$priceChangeCount} price changes, {$duplicateCount} duplicates.");
            
            return 0;
        } catch (\Exception $e) {
            $this->error('Error polling Apify: ' . $e->getMessage());
            Log::error('Error polling Apify', [
                'error' => $e->getMessage(),
            ]);
            
            return 1;
        }
    }
}