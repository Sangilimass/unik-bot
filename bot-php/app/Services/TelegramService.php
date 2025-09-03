<?php

namespace App\Services;

use App\Models\Product;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;

class TelegramService
{
    protected $client;
    protected $botToken;
    protected $channelId;
    protected $maxRetries;

    /**
     * Create a new service instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->client = new Client([
            'base_uri' => 'https://api.telegram.org/',
            'timeout' => 10,
        ]);
        
        $this->botToken = config('services.telegram.bot_token');
        $this->channelId = config('services.telegram.channel_id');
        $this->maxRetries = config('services.telegram.max_retries', 3);
    }

    /**
     * Queue a product message to be sent to Telegram.
     *
     * @param  \App\Models\Product  $product
     * @param  bool  $isPriceChange
     * @return void
     */
    public function queueProductMessage(Product $product, $isPriceChange = false)
    {
        Queue::push(function () use ($product, $isPriceChange) {
            $this->sendProductMessage($product, $isPriceChange);
        });
    }

    /**
     * Send a product message to Telegram.
     *
     * @param  \App\Models\Product  $product
     * @param  bool  $isPriceChange
     * @param  int  $retryCount
     * @return bool
     */
    public function sendProductMessage(Product $product, $isPriceChange = false, $retryCount = 0)
    {
        try {
            // Format the message caption
            $caption = $this->formatProductCaption($product, $isPriceChange);
            
            // Create inline keyboard
            $inlineKeyboard = [
                'inline_keyboard' => [
                    [
                        [
                            'text' => 'Buy Now',
                            'url' => $product->affiliate_link,
                        ],
                    ],
                ],
            ];
            
            // Send the message
            $response = $this->client->post("bot{$this->botToken}/sendPhoto", [
                'json' => [
                    'chat_id' => $this->channelId,
                    'photo' => $product->image_url,
                    'caption' => $caption,
                    'parse_mode' => 'HTML',
                    'reply_markup' => json_encode($inlineKeyboard),
                ],
            ]);
            
            $result = json_decode($response->getBody(), true);
            
            if ($result['ok']) {
                // Update product status
                $product->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                    'telegram_message_id' => $result['result']['message_id'] ?? null,
                ]);
                
                return true;
            }
            
            Log::error('Telegram API error', ['result' => $result]);
            return false;
        } catch (RequestException $e) {
            // Handle rate limiting
            if ($e->getResponse() && $e->getResponse()->getStatusCode() === 429) {
                $retryAfter = json_decode($e->getResponse()->getBody(), true)['parameters']['retry_after'] ?? 5;
                
                Log::warning('Telegram rate limit hit, retrying after delay', [
                    'retry_after' => $retryAfter,
                    'product_id' => $product->id,
                ]);
                
                // Wait and retry
                sleep($retryAfter + 1);
                return $this->sendProductMessage($product, $isPriceChange, $retryCount);
            }
            
            // Handle other errors with exponential backoff
            if ($retryCount < $this->maxRetries) {
                $delay = pow(2, $retryCount);
                
                Log::warning('Telegram API error, retrying', [
                    'error' => $e->getMessage(),
                    'retry_count' => $retryCount + 1,
                    'delay' => $delay,
                    'product_id' => $product->id,
                ]);
                
                sleep($delay);
                return $this->sendProductMessage($product, $isPriceChange, $retryCount + 1);
            }
            
            // Max retries reached, mark as failed
            $product->update(['status' => 'failed']);
            
            Log::error('Telegram API error, max retries reached', [
                'error' => $e->getMessage(),
                'product_id' => $product->id,
            ]);
            
            return false;
        } catch (\Exception $e) {
            // Handle unexpected errors
            $product->update(['status' => 'failed']);
            
            Log::error('Unexpected error sending Telegram message', [
                'error' => $e->getMessage(),
                'product_id' => $product->id,
            ]);
            
            return false;
        }
    }

    /**
     * Format the product caption for Telegram.
     *
     * @param  \App\Models\Product  $product
     * @param  bool  $isPriceChange
     * @return string
     */
    protected function formatProductCaption(Product $product, $isPriceChange = false)
    {
        // Start with the title
        $caption = "<b>{$product->title}</b>\n";
        
        // Add price information
        $caption .= "<s>{$product->currency}{$product->price_original}</s> ➜ <b>{$product->currency}{$product->price_discount}</b>";
        
        // Add price change notification if applicable
        if ($isPriceChange) {
            $caption .= "\n\n🔥 <b>PRICE DROP ALERT!</b> 🔥";
        }
        
        // Ensure caption is within Telegram's limit (1024 characters)
        if (mb_strlen($caption) > 1024) {
            $caption = mb_substr($caption, 0, 1020) . '...';
        }
        
        return $caption;
    }

    /**
     * Set a custom bot token.
     *
     * @param  string  $token
     * @return $this
     */
    public function setBotToken($token)
    {
        $this->botToken = $token;
        
        return $this;
    }

    /**
     * Set a custom channel ID.
     *
     * @param  string  $channelId
     * @return $this
     */
    public function setChannelId($channelId)
    {
        $this->channelId = $channelId;
        
        return $this;
    }
}