<?php

namespace App\Services;

class AffiliateLinkBuilder
{
    private $affiliateTag;
    
    public function __construct()
    {
        $this->affiliateTag = $_ENV['AMAZON_AFFILIATE_TAG'] ?? 'sangili428203-21';
    }
    
    /**
     * Build an affiliate link from a product URL
     *
     * @param string $url The product URL
     * @return string The affiliate link
     */
    public function build(string $url): string
    {
        // Parse URL
        $parsedUrl = parse_url($url);
        
        // Extract query parameters if they exist
        $queryParams = [];
        if (isset($parsedUrl['query'])) {
            parse_str($parsedUrl['query'], $queryParams);
        }
        
        // Set or replace the affiliate tag
        $queryParams['tag'] = $this->affiliateTag;
        
        // Rebuild query string
        $newQuery = http_build_query($queryParams);
        
        // Rebuild URL
        $scheme = isset($parsedUrl['scheme']) ? $parsedUrl['scheme'] : 'https';
        $host = $parsedUrl['host'];
        $path = $parsedUrl['path'] ?? '';
        $fragment = isset($parsedUrl['fragment']) ? "#{$parsedUrl['fragment']}" : '';
        
        return "{$scheme}://{$host}{$path}?{$newQuery}{$fragment}";
    }
    
    /**
     * Set the affiliate tag
     *
     * @param string $tag The affiliate tag
     * @return self
     */
    public function setAffiliateTag(string $tag): self
    {
        $this->affiliateTag = $tag;
        return $this;
    }
    
    /**
     * Get the current affiliate tag
     *
     * @return string The affiliate tag
     */
    public function getAffiliateTag(): string
    {
        return $this->affiliateTag;
    }
}