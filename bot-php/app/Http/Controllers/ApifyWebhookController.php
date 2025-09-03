<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\AffiliateLinkBuilder;
use App\Services\ApifyService;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ApifyWebhookController extends Controller
{
    protected $apifyService;
    protected $affiliateLinkBuilder;
    protected $telegramService;

    /**
     * Create a new controller instance.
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
        $this->apifyService = $apifyService;
        $this->affiliateLinkBuilder = $affiliateLinkBuilder;
        $this->telegramService = $telegramService;
    }

    /**
     * Handle the incoming Apify webhook request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function handle(Request $request)
    {
        // Validate webhook request
        if (!$this->apifyService->validateWebhook($request)) {
            Log::warning('Invalid Apify webhook request', ['ip' => $request->ip()]);
            return response()->json(['error' => 'Invalid webhook request'], 403);
        }

        // Validate the payload
        $validator = Validator::make($request->all(), [
            'resource' => 'required|array',
            'resource.defaultData' => 'required|array',
            'resource.defaultData.items' => 'required|array',
        ]);

        if ($validator->fails()) {
            Log::error('Invalid Apify webhook payload', ['errors' => $validator->errors()]);
            return response()->json(['error' => 'Invalid payload format'], 400);
        }

        // Process items
        $items = $request->input('resource.defaultData.items', []);
        $processedCount = 0;

        foreach ($items as $item) {
            try {
                // Normalize the item data
                $normalizedItem = $this->apifyService->normalizeItem($item);
                
                // Skip if required fields are missing
                if (!$normalizedItem) {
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
                
                $processedCount++;
            } catch (\Exception $e) {
                Log::error('Error processing Apify item', [
                    'error' => $e->getMessage(),
                    'item' => $item,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'processed' => $processedCount,
            'total' => count($items),
        ]);
    }
}