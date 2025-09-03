<?php

namespace App\Models;

use App\Database\Database;
use DateTime;

class Product
{
    private $db;
    
    public $id;
    public $asin;
    public $title;
    public $image_url;
    public $price_original;
    public $price_discount;
    public $currency;
    public $affiliate_link;
    public $fingerprint;
    public $apify_item_id;
    public $sent_at;
    public $telegram_message_id;
    public $status;
    public $created_at;
    public $updated_at;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function find($id)
    {
        $result = $this->db->fetch("SELECT * FROM products WHERE id = ?", [$id]);
        
        if ($result) {
            $this->mapProperties($result);
            return true;
        }
        
        return false;
    }

    public function findByFingerprint($fingerprint)
    {
        $result = $this->db->fetch("SELECT * FROM products WHERE fingerprint = ?", [$fingerprint]);
        
        if ($result) {
            $this->mapProperties($result);
            return true;
        }
        
        return false;
    }

    public function findByAsin($asin)
    {
        $result = $this->db->fetch(
            "SELECT * FROM products WHERE asin = ? AND sent_at IS NOT NULL ORDER BY created_at DESC LIMIT 1", 
            [$asin]
        );
        
        if ($result) {
            $this->mapProperties($result);
            return true;
        }
        
        return false;
    }

    public function save()
    {
        $now = date('Y-m-d H:i:s');
        
        if ($this->id) {
            // Update existing record
            $this->updated_at = $now;
            
            $this->db->update(
                'products',
                [
                    'asin' => $this->asin,
                    'title' => $this->title,
                    'image_url' => $this->image_url,
                    'price_original' => $this->price_original,
                    'price_discount' => $this->price_discount,
                    'currency' => $this->currency,
                    'affiliate_link' => $this->affiliate_link,
                    'fingerprint' => $this->fingerprint,
                    'apify_item_id' => $this->apify_item_id,
                    'sent_at' => $this->sent_at,
                    'telegram_message_id' => $this->telegram_message_id,
                    'status' => $this->status,
                    'updated_at' => $this->updated_at,
                ],
                'id = ?',
                [$this->id]
            );
        } else {
            // Insert new record
            $this->created_at = $now;
            $this->updated_at = $now;
            
            $this->id = $this->db->insert(
                'products',
                [
                    'asin' => $this->asin,
                    'title' => $this->title,
                    'image_url' => $this->image_url,
                    'price_original' => $this->price_original,
                    'price_discount' => $this->price_discount,
                    'currency' => $this->currency,
                    'affiliate_link' => $this->affiliate_link,
                    'fingerprint' => $this->fingerprint,
                    'apify_item_id' => $this->apify_item_id,
                    'sent_at' => $this->sent_at,
                    'telegram_message_id' => $this->telegram_message_id,
                    'status' => $this->status ?: 'queued',
                    'created_at' => $this->created_at,
                    'updated_at' => $this->updated_at,
                ]
            );
        }
        
        return $this->id;
    }

    public function getLatest($limit = 100)
    {
        return $this->db->fetchAll("SELECT * FROM products ORDER BY created_at DESC LIMIT ?", [$limit]);
    }

    public function getQueued($limit = 10)
    {
        return $this->db->fetchAll("SELECT * FROM products WHERE status = 'queued' ORDER BY created_at ASC LIMIT ?", [$limit]);
    }

    public function countByStatus($status)
    {
        $result = $this->db->fetch("SELECT COUNT(*) as count FROM products WHERE status = ?", [$status]);
        return $result['count'] ?? 0;
    }

    public function count()
    {
        $result = $this->db->fetch("SELECT COUNT(*) as count FROM products");
        return $result['count'] ?? 0;
    }

    public function markAsSent($messageId)
    {
        $this->status = 'sent';
        $this->sent_at = date('Y-m-d H:i:s');
        $this->telegram_message_id = $messageId;
        return $this->save();
    }

    public function markAsFailed()
    {
        $this->status = 'failed';
        return $this->save();
    }

    private function mapProperties($data)
    {
        $this->id = $data['id'];
        $this->asin = $data['asin'];
        $this->title = $data['title'];
        $this->image_url = $data['image_url'];
        $this->price_original = $data['price_original'];
        $this->price_discount = $data['price_discount'];
        $this->currency = $data['currency'];
        $this->affiliate_link = $data['affiliate_link'];
        $this->fingerprint = $data['fingerprint'];
        $this->apify_item_id = $data['apify_item_id'];
        $this->sent_at = $data['sent_at'];
        $this->telegram_message_id = $data['telegram_message_id'];
        $this->status = $data['status'];
        $this->created_at = $data['created_at'];
        $this->updated_at = $data['updated_at'];
    }
}