<?php

namespace App\Services;

use App\Models\Product;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;

class TelegramService
{
    private $client;
    private $botToken;
    private $channelId;
    private $maxRetries;
    private $logger;
    
    public function __construct()
    {
        $this->client = new Client([
            'base_uri' => 'https://api.telegram.org/',
            'timeout' => 10.0,
        ]);
        
        $this->botToken = $_ENV['TELEGRAM_BOT_TOKEN'];
        $this->channelId = $_ENV['TELEGRAM_CHANNEL_ID'];
        $this->maxRetries = (int) ($_ENV['TELEGRAM_MAX_RETRIES'] ?? 3);
        
        $this->logger = new Logger('telegram');
        $this->logger->pushHandler(new StreamHandler(__DIR__ . '/../../logs/telegram.log', Logger::INFO));
    }
    
    /**
     * Send a product message to the Telegram channel
     *
     * @param Product $product The product to send
     * @param bool $priceChanged Whether the price has changed
     * @param string|null $oldPrice The old price if changed
     * @return bool Success status
     */
    public function sendProductMessage(Product $product, bool $priceChanged = false, ?string $oldPrice = null): bool
    {
        $this->logger->info('Sending product message', ['asin' => $product->asin]);
        
        // Format caption
        $caption = $this->formatCaption($product, $priceChanged, $oldPrice);
        
        // Create inline keyboard with Buy Now button
        $inlineKeyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '🛒 Buy Now', 'url' => $product->affiliate_link]
                ]
            ]
        ];
        
        $params = [
            'chat_id' => $this->channelId,
            'photo' => $product->image_url,
            'caption' => $caption,
            'parse_mode' => 'HTML',
            'reply_markup' => json_encode($inlineKeyboard)
        ];
        
        return $this->sendWithRetry('sendPhoto', $params, $product);
    }
    
    /**
     * Format the message caption
     *
     * @param Product $product The product
     * @param bool $priceChanged Whether the price has changed
     * @param string|null $oldPrice The old price if changed
     * @return string Formatted caption
     */
    private function formatCaption(Product $product, bool $priceChanged, ?string $oldPrice): string
    {
        $caption = '';
        
        // Add price drop alert if price changed
        if ($priceChanged) {
            $caption .= "<b>🔥 PRICE DROP! 🔥</b>\n\n";
        }
        
        // Add product title
        $caption .= "<b>{$product->title}</b>\n\n";
        
        // Add price information
        $caption .= "<s>{$product->price_original}</s> ➜ <b>{$product->price_discount}</b>";
        
        // Add old price if price changed
        if ($priceChanged && $oldPrice) {
            $caption .= " (was {$oldPrice})";
        }
        
        return $caption;
    }
    
    /**
     * Send a Telegram API request with retry logic
     *
     * @param string $method The Telegram API method
     * @param array $params The request parameters
     * @param Product $product The product being sent
     * @param int $retryCount Current retry count
     * @return bool Success status
     */
    private function sendWithRetry(string $method, array $params, Product $product, int $retryCount = 0): bool
    {
        try {
            $response = $this->client->post(
                "bot{$this->botToken}/{$method}",
                ['json' => $params]
            );
            
            $result = json_decode($response->getBody(), true);
            
            if ($result['ok']) {
                // Update product status to sent
                $product->telegram_message_id = $result['result']['message_id'] ?? null;
                $product->sent_at = date('Y-m-d H:i:s');
                $product->status = 'sent';
                $product->save();
                
                $this->logger->info('Message sent successfully', [
                    'asin' => $product->asin,
                    'message_id' => $product->telegram_message_id
                ]);
                
                return true;
            }
            
            $this->logger->error('Telegram API error', [
                'asin' => $product->asin,
                'error' => $result['description'] ?? 'Unknown error'
            ]);
            
            // Mark product as failed
            $product->status = 'failed';
            $product->save();
            
            return false;
            
        } catch (ClientException $e) {
            $statusCode = $e->getResponse()->getStatusCode();
            
            // Handle rate limiting (429 Too Many Requests)
            if ($statusCode === 429 && $retryCount < $this->maxRetries) {
                $retryAfter = $e->getResponse()->getHeader('Retry-After')[0] ?? 1;
                $this->logger->warning('Rate limited, retrying after delay', [
                    'asin' => $product->asin,
                    'retry_after' => $retryAfter,
                    'retry_count' => $retryCount + 1
                ]);
                
                // Wait before retrying
                sleep((int) $retryAfter);
                
                // Exponential backoff
                $backoffTime = pow(2, $retryCount);
                sleep($backoffTime);
                
                // Retry
                return $this->sendWithRetry($method, $params, $product, $retryCount + 1);
            }
            
            $this->logger->error('Telegram API exception', [
                'asin' => $product->asin,
                'status_code' => $statusCode,
                'message' => $e->getMessage()
            ]);
            
            // Mark product as failed
            $product->status = 'failed';
            $product->save();
            
            return false;
            
        } catch (\Exception $e) {
            $this->logger->error('General exception', [
                'asin' => $product->asin,
                'message' => $e->getMessage()
            ]);
            
            // If we haven't exceeded max retries, try again
            if ($retryCount < $this->maxRetries) {
                $this->logger->info('Retrying after general exception', [
                    'asin' => $product->asin,
                    'retry_count' => $retryCount + 1
                ]);
                
                // Exponential backoff
                $backoffTime = pow(2, $retryCount);
                sleep($backoffTime);
                
                // Retry
                return $this->sendWithRetry($method, $params, $product, $retryCount + 1);
            }
            
            // Mark product as failed
            $product->status = 'failed';
            $product->save();
            
            return false;
        }
    }
}