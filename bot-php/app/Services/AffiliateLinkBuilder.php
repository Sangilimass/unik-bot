<?php

namespace App\Services;

class AffiliateLinkBuilder
{
    protected $affiliateTag;

    /**
     * Create a new service instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->affiliateTag = config('services.amazon.affiliate_tag', 'sangili428203-21');
    }

    /**
     * Build an affiliate link from an Amazon product URL.
     *
     * @param  string  $url
     * @return string
     */
    public function build($url)
    {
        // Parse the URL
        $parsedUrl = parse_url($url);
        
        // If URL parsing fails, return the original URL
        if ($parsedUrl === false) {
            return $url;
        }
        
        // Extract query parameters if they exist
        $queryParams = [];
        if (isset($parsedUrl['query'])) {
            parse_str($parsedUrl['query'], $queryParams);
        }
        
        // Set or replace the affiliate tag
        $queryParams['tag'] = $this->affiliateTag;
        
        // Rebuild the URL
        $scheme = isset($parsedUrl['scheme']) ? $parsedUrl['scheme'] : 'https';
        $host = isset($parsedUrl['host']) ? $parsedUrl['host'] : '';
        $path = isset($parsedUrl['path']) ? $parsedUrl['path'] : '';
        $fragment = isset($parsedUrl['fragment']) ? '#' . $parsedUrl['fragment'] : '';
        
        // Build the query string
        $queryString = http_build_query($queryParams);
        
        // Combine all parts
        return $scheme . '://' . $host . $path . '?' . $queryString . $fragment;
    }

    /**
     * Set a custom affiliate tag.
     *
     * @param  string  $tag
     * @return $this
     */
    public function setAffiliateTag($tag)
    {
        $this->affiliateTag = $tag;
        
        return $this;
    }

    /**
     * Get the current affiliate tag.
     *
     * @return string
     */
    public function getAffiliateTag()
    {
        return $this->affiliateTag;
    }
}