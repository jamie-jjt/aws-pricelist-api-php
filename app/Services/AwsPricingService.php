<?php

namespace App\Services;

use Aws\Pricing\PricingClient;
use Illuminate\Support\Facades\Cache;

class AwsPricingService
{
    public function __construct(
        private PricingClient $client
    ) {}

    /**
     * Fetch pricing products by service and region.
     *
     * @param string $serviceCode  AWS service identifier (e.g., "AmazonEC2", "AmazonS3", "AmazonRDS")
     * @param string $regionCode   Target region for pricing (e.g., "us-east-1", "ap-southeast-1")
     * @param int    $limit        Max results to return (AWS max is 100)
     * @return array
     */
    public function search(string $serviceCode, string $regionCode, int $limit = 20): array
    {
        $cacheKey = "aws_pricing:{$serviceCode}:{$regionCode}:{$limit}";

        return Cache::remember($cacheKey, config('aws.cache_ttl'), function () use ($serviceCode, $regionCode, $limit) {
            $result = $this->client->getProducts([
                'ServiceCode' => $serviceCode,
                'Filters' => [
                    [
                        'Type'  => 'TERM_MATCH',
                        'Field' => 'regionCode',
                        'Value' => $regionCode,
                    ],
                ],
                'MaxResults' => min($limit, 100),
            ]);

            return array_map(
                fn(string $item) => json_decode($item, true),
                $result['PriceList'] ?? []
            );
        });
    }

    /**
     * Fetch a single product by its SKU.
     *
     * @param string $sku          The product SKU
     * @param string $serviceCode  The service to search within
     * @return array
     */
    public function findBySku(string $sku, string $serviceCode = 'AmazonEC2'): array
    {
        $cacheKey = "aws_pricing:sku:{$serviceCode}:{$sku}";

        return Cache::remember($cacheKey, config('aws.cache_ttl'), function () use ($sku, $serviceCode) {
            $result = $this->client->getProducts([
                'ServiceCode' => $serviceCode,
                'Filters' => [
                    [
                        'Type'  => 'TERM_MATCH',
                        'Field' => 'sku',
                        'Value' => $sku,
                    ],
                ],
            ]);

            return array_map(
                fn(string $item) => json_decode($item, true),
                $result['PriceList'] ?? []
            );
        });
    }

    /**
     * Get available AWS service codes.
     *
     * @return array
     */
    public function getServiceCodes(): array
    {
        return Cache::remember('aws_pricing:services', 3600, function () {
            $services = [];
            $nextToken = null;

            do {
                $params = [];
                if ($nextToken) {
                    $params['NextToken'] = $nextToken;
                }

                $result = $this->client->describeServices($params);
                foreach ($result['Services'] as $service) {
                    $services[] = $service['ServiceCode'];
                }
                $nextToken = $result['NextToken'] ?? null;
            } while ($nextToken);

            sort($services);
            return $services;
        });
    }
}
