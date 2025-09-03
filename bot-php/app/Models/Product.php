<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'asin',
        'title',
        'image_url',
        'price_original',
        'price_discount',
        'currency',
        'affiliate_link',
        'fingerprint',
        'apify_item_id',
        'sent_at',
        'telegram_message_id',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'sent_at' => 'datetime',
    ];

    /**
     * Scope a query to only include products with a specific status.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string  $status
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeWithStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to only include products that have not been sent.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeNotSent($query)
    {
        return $query->whereNull('sent_at');
    }

    /**
     * Scope a query to only include products that have been sent.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSent($query)
    {
        return $query->whereNotNull('sent_at');
    }

    /**
     * Scope a query to only include products with the same ASIN.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  string  $asin
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeWithAsin($query, $asin)
    {
        return $query->where('asin', $asin);
    }
}