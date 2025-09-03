<?php

namespace App\Services;

use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ApifyService
{
    protected $client;
    protected $apiToken;
    protected $datasetId;
    protected $actorId;

    /**
     * Create a new service instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->client = new Client([
            'base_uri' => 'https://api.apify.com/v2/',
            'timeout' => 30,
        ]);
        
        $this->apiToken = config('services.apify.token');
        $this->datasetId = config('services.apify.dataset_id');
        $this->actorId = config('services.apify.actor_id');
    }

    /**
     * Validate the incoming webhook request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    public function validateWebhook(Request $request)
    {
        // In a production environment, you would validate the HMAC signature
        // For now, we'll just check if the request has the expected structure
        return $request->has('resource') && $request->has('resource.defaultData');
    }

    /**
     * Normalize the Apify item data.
     *
     * @param  array  $item
     * @return array|null
     */
    public function normalizeItem(array $item)
    {
        // Define field mappings with fallbacks
        $mappings = [
            'asin' => ['asin', 'ASIN', 'productId', 'product_id', 'id'],
            'title' => ['title', 'name', 'productName', 'product_name'],
            'image' => ['image', 'imageUrl', 'image_url', 'productImage', 'product_image'],
            'price_original' => ['price_original', 'originalPrice', 'original_price', 'regularPrice', 'regular_price', 'mrp'],
            'price_discount' => ['price_discount', 'discountPrice', 'discount_price', 'salePrice', 'sale_price', 'price'],
            'currency' => ['currency', 'currencySymbol', 'currency_symbol'],
            'url' => ['url', 'productUrl', 'product_url', 'link'],
        ];

        $normalized = [];

        // Apply mappings with fallbacks
        foreach ($mappings as $targetField => $sourceFields) {
            $normalized[$targetField] = null;
            
            foreach ($sourceFields as $sourceField) {
                if (isset($item[$sourceField]) && !empty($item[$sourceField])) {
                    $normalized[$targetField] = $item[$sourceField];
                    break;
                }
            }
            
            // Skip if required field is missing
            if ($normalized[$targetField] === null && in_array($targetField, ['asin', 'title', 'url'])) {
                Log::warning('Required field missing in Apify item', [
                    'field' => $targetField,
                    'item' => $item,
                ]);
                return null;
            }
        }

        // Set default currency if missing
        if (empty($normalized['currency'])) {
            $normalized['currency'] = '₹'; // Default to Indian Rupee
        }

        // Ensure price fields are properly formatted
        if (empty($normalized['price_original'])) {
            $normalized['price_original'] = $normalized['price_discount'];
        }

        return $normalized;
    }

    /**
     * Generate a fingerprint for the product.
     *
     * @param  string  $asin
     * @param  string  $priceDiscount
     * @param  string  $currency
     * @return string
     */
    public function generateFingerprint($asin, $priceDiscount, $currency)
    {
        // Normalize inputs to ensure consistent fingerprints
        $asin = trim($asin);
        $priceDiscount = preg_replace('/[^0-9.]/', '', $priceDiscount);
        $currency = trim($currency);
        
        // Generate fingerprint
        return hash('sha256', $asin . '|' . $priceDiscount . '|' . $currency);
    }

    /**
     * Poll for new items from Apify dataset.
     *
     * @param  int  $limit
     * @param  int  $offset
     * @return array
     */
    public function pollItems($limit = 10, $offset = 0)
    {
        try {
            // If dataset ID is provided, use it
            if ($this->datasetId) {
                $response = $this->client->get("datasets/{$this->datasetId}/items", [
                    'query' => [
                        'token' => $this->apiToken,
                        'limit' => $limit,
                        'offset' => $offset,
                        'desc' => true,
                    ],
                ]);
                
                return json_decode($response->getBody(), true);
            }
            
            // If actor ID is provided, use the latest run's dataset
            if ($this->actorId) {
                // Get the latest run
                $runsResponse = $this->client->get("acts/{$this->actorId}/runs", [
                    'query' => [
                        'token' => $this->apiToken,
                        'limit' => 1,
                        'desc' => true,
                    ],
                ]);
                
                $runs = json_decode($runsResponse->getBody(), true);
                
                if (empty($runs['data']['items'])) {
                    return [];
                }
                
                $latestRun = $runs['data']['items'][0];
                $datasetId = $latestRun['defaultDatasetId'];
                
                // Get items from the dataset
                $response = $this->client->get("datasets/{$datasetId}/items", [
                    'query' => [
                        'token' => $this->apiToken,
                        'limit' => $limit,
                        'offset' => $offset,
                        'desc' => true,
                    ],
                ]);
                
                return json_decode($response->getBody(), true);
            }
            
            return [];
        } catch (\Exception $e) {
            Log::error('Error polling Apify items', [
                'error' => $e->getMessage(),
            ]);
            
            return [];
        }
    }
}