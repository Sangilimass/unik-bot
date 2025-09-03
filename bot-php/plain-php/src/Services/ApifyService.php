<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;

class ApifyService
{
    private $client;
    private $token;
    private $logger;
    
    public function __construct()
    {
        $this->client = new Client([
            'base_uri' => 'https://api.apify.com/v2/',
            'timeout' => 30.0,
        ]);
        
        $this->token = $_ENV['APIFY_TOKEN'];
        
        $this->logger = new Logger('apify');
        $this->logger->pushHandler(new StreamHandler(__DIR__ . '/../../logs/apify.log', Logger::INFO));
    }
    
    /**
     * Validate an Apify webhook request
     *
     * @param array $payload The webhook payload
     * @return bool Whether the request is valid
     */
    public function validateWebhookRequest(array $payload): bool
    {
        // Check if payload has required structure
        if (!isset($payload['resource']) || !isset($payload['data']) || !isset($payload['data']['items'])) {
            $this->logger->warning('Invalid webhook payload structure');
            return false;
        }
        
        return true;
    }
    
    /**
     * Normalize an Apify item to a standard format
     *
     * @param array $item The raw Apify item
     * @return array|null The normalized item or null if invalid
     */
    public function normalizeItem(array $item): ?array
    {
        // Define field mappings with fallbacks
        $fieldMappings = [
            'asin' => ['asin', 'ASIN', 'productId', 'product_id'],
            'title' => ['title', 'productName', 'product_name', 'name'],
            'image' => ['image', 'imageUrl', 'image_url', 'productImage', 'product_image'],
            'price_original' => ['price_original', 'originalPrice', 'original_price', 'listPrice', 'list_price', 'mrp'],
            'price_discount' => ['price_discount', 'salePrice', 'sale_price', 'currentPrice', 'current_price', 'price'],
            'currency' => ['currency', 'currencySymbol', 'currency_symbol'],
            'url' => ['url', 'productUrl', 'product_url', 'link']
        ];
        
        $normalized = [];
        
        // Apply field mappings
        foreach ($fieldMappings as $normalizedField => $possibleFields) {
            $normalized[$normalizedField] = null;
            
            foreach ($possibleFields as $field) {
                if (isset($item[$field]) && !empty($item[$field])) {
                    $normalized[$normalizedField] = $item[$field];
                    break;
                }
            }
        }
        
        // Validate required fields
        $requiredFields = ['asin', 'title', 'url'];
        foreach ($requiredFields as $field) {
            if (empty($normalized[$field])) {
                $this->logger->warning('Missing required field in item', ['field' => $field]);
                return null;
            }
        }
        
        return $normalized;
    }
    
    /**
     * Generate a fingerprint for a product
     *
     * @param string $asin The product ASIN
     * @param string $priceDiscount The discounted price
     * @param string $currency The currency symbol
     * @return string The fingerprint
     */
    public function generateFingerprint(string $asin, string $priceDiscount, string $currency): string
    {
        // Create a consistent string to hash
        $fingerprintData = "{$asin}|{$priceDiscount}|{$currency}";
        
        // Generate SHA-256 hash
        return hash('sha256', $fingerprintData);
    }
    
    /**
     * Poll an Apify dataset for new items
     *
     * @param string $datasetId The Apify dataset ID
     * @return array The items from the dataset
     * @throws \Exception If the API request fails
     */
    public function pollDataset(string $datasetId): array
    {
        try {
            $response = $this->client->get("datasets/{$datasetId}/items", [
                'query' => [
                    'token' => $this->token,
                    'format' => 'json',
                    'clean' => 1,
                ]
            ]);
            
            $data = json_decode($response->getBody(), true);
            
            if (!is_array($data)) {
                $this->logger->error('Invalid response from Apify dataset API', [
                    'dataset_id' => $datasetId
                ]);
                return [];
            }
            
            return $data;
            
        } catch (GuzzleException $e) {
            $this->logger->error('Error polling Apify dataset', [
                'dataset_id' => $datasetId,
                'message' => $e->getMessage()
            ]);
            
            throw new \Exception("Failed to poll Apify dataset: {$e->getMessage()}");
        }
    }
    
    /**
     * Poll the latest run of an Apify actor for new items
     *
     * @param string $actorId The Apify actor ID
     * @return array The items from the latest run's dataset
     * @throws \Exception If the API request fails
     */
    public function pollActorLatestRun(string $actorId): array
    {
        try {
            // Get the latest run
            $runsResponse = $this->client->get("acts/{$actorId}/runs", [
                'query' => [
                    'token' => $this->token,
                    'desc' => 1,
                    'limit' => 1
                ]
            ]);
            
            $runsData = json_decode($runsResponse->getBody(), true);
            
            if (!isset($runsData['data'][0]['defaultDatasetId'])) {
                $this->logger->error('No dataset found in latest actor run', [
                    'actor_id' => $actorId
                ]);
                return [];
            }
            
            $datasetId = $runsData['data'][0]['defaultDatasetId'];
            
            // Poll the dataset
            return $this->pollDataset($datasetId);
            
        } catch (GuzzleException $e) {
            $this->logger->error('Error polling Apify actor latest run', [
                'actor_id' => $actorId,
                'message' => $e->getMessage()
            ]);
            
            throw new \Exception("Failed to poll Apify actor latest run: {$e->getMessage()}");
        }
    }
}