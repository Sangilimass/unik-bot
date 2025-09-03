<?php

namespace Tests\Unit;

use App\Services\AffiliateLinkBuilder;
use PHPUnit\Framework\TestCase;

class AffiliateLinkBuilderTest extends TestCase
{
    private $builder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->builder = new AffiliateLinkBuilder();
    }

    public function testBuildAddsAffiliateTag()
    {
        $url = 'https://www.amazon.in/dp/B000EXAMPLE';
        $result = $this->builder->build($url);

        $this->assertStringContainsString('tag=sangili428203-21', $result);
    }

    public function testBuildReplacesExistingAffiliateTag()
    {
        $url = 'https://www.amazon.in/dp/B000EXAMPLE?tag=existing-tag';
        $result = $this->builder->build($url);

        $this->assertStringContainsString('tag=sangili428203-21', $result);
        $this->assertStringNotContainsString('tag=existing-tag', $result);
    }

    public function testBuildPreservesOtherQueryParameters()
    {
        $url = 'https://www.amazon.in/dp/B000EXAMPLE?param1=value1&param2=value2';
        $result = $this->builder->build($url);

        $this->assertStringContainsString('param1=value1', $result);
        $this->assertStringContainsString('param2=value2', $result);
        $this->assertStringContainsString('tag=sangili428203-21', $result);
    }

    public function testBuildHandlesUrlsWithoutQueryParameters()
    {
        $url = 'https://www.amazon.in/dp/B000EXAMPLE';
        $result = $this->builder->build($url);

        $this->assertEquals('https://www.amazon.in/dp/B000EXAMPLE?tag=sangili428203-21', $result);
    }

    public function testBuildHandlesUrlsWithFragments()
    {
        $url = 'https://www.amazon.in/dp/B000EXAMPLE#section';
        $result = $this->builder->build($url);

        $this->assertStringContainsString('tag=sangili428203-21', $result);
        $this->assertStringContainsString('#section', $result);
    }
}