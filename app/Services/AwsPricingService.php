<?php

namespace App\Services;

use Aws\Pricing\PricingClient;
use Aws\SavingsPlans\SavingsPlansClient;
use Illuminate\Support\Facades\Cache;

class AwsPricingService
{
    private PricingClient $pricingClient;
    private SavingsPlansClient $savingsPlansClient;

    public function __construct(PricingClient $pricingClient, SavingsPlansClient $savingsPlansClient)
    {
        $this->pricingClient = $pricingClient;
        $this->savingsPlansClient = $savingsPlansClient;
    }

    // ─── SERVICES ────────────────────────────────────────────────────────────────

    /**
     * Get all available AWS service codes with their attribute names.
     */
    public function getServices(): array
    {
        return Cache::remember('aws:services:all', 3600, function () {
            $services = [];
            $nextToken = null;

            do {
                $params = [];
                if ($nextToken) {
                    $params['NextToken'] = $nextToken;
                }

                $result = $this->pricingClient->describeServices($params);
                foreach ($result['Services'] as $service) {
                    $services[] = [
                        'serviceCode' => $service['ServiceCode'],
                        'attributeNames' => $service['AttributeNames'] ?? [],
                    ];
                }
                $nextToken = $result['NextToken'] ?? null;
            } while ($nextToken);

            usort($services, fn($a, $b) => strcmp($a['serviceCode'], $b['serviceCode']));
            return $services;
        });
    }

    /**
     * Get just the service code strings.
     */
    public function getServiceCodes(): array
    {
        return array_map(fn($s) => $s['serviceCode'], $this->getServices());
    }

    // ─── ATTRIBUTE VALUES ────────────────────────────────────────────────────────

    /**
     * Get available values for a specific attribute of a service.
     * Useful for building filter dropdowns (e.g., instanceType, operatingSystem).
     */
    public function getAttributeValues(string $serviceCode, string $attributeName): array
    {
        $cacheKey = "aws:attrs:{$serviceCode}:{$attributeName}";

        return Cache::remember($cacheKey, config('aws.cache_ttl'), function () use ($serviceCode, $attributeName) {
            $values = [];
            $nextToken = null;

            do {
                $params = [
                    'ServiceCode' => $serviceCode,
                    'AttributeName' => $attributeName,
                ];
                if ($nextToken) {
                    $params['NextToken'] = $nextToken;
                }

                $result = $this->pricingClient->getAttributeValues($params);
                foreach ($result['AttributeValues'] as $attr) {
                    $values[] = $attr['Value'];
                }
                $nextToken = $result['NextToken'] ?? null;
            } while ($nextToken);

            sort($values);
            return $values;
        });
    }

    // ─── PRODUCTS (ON-DEMAND + RESERVED) ─────────────────────────────────────────

    /**
     * Fetch pricing products with multiple filters.
     * Supports filtering by: regionCode, productFamily, instanceType, operatingSystem, etc.
     */
    public function search(string $serviceCode, array $filters = [], int $limit = 20): array
    {
        $filterKey = md5(json_encode($filters));
        $cacheKey = "aws:products:{$serviceCode}:{$filterKey}:{$limit}";

        return Cache::remember($cacheKey, config('aws.cache_ttl'), function () use ($serviceCode, $filters, $limit) {
            $awsFilters = [];
            foreach ($filters as $field => $value) {
                if (empty($value)) continue;
                $awsFilters[] = [
                    'Type'  => 'TERM_MATCH',
                    'Field' => $field,
                    'Value' => $value,
                ];
            }

            $params = [
                'ServiceCode' => $serviceCode,
                'MaxResults' => min($limit, 100),
            ];
            if (!empty($awsFilters)) {
                $params['Filters'] = $awsFilters;
            }

            $result = $this->pricingClient->getProducts($params);

            return array_map(
                fn(string $item) => json_decode($item, true),
                $result['PriceList'] ?? []
            );
        });
    }

    /**
     * Fetch a single product by SKU.
     */
    public function findBySku(string $sku, string $serviceCode = 'AmazonEC2'): array
    {
        $cacheKey = "aws:sku:{$serviceCode}:{$sku}";

        return Cache::remember($cacheKey, config('aws.cache_ttl'), function () use ($sku, $serviceCode) {
            $result = $this->pricingClient->getProducts([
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

    // ─── SAVINGS PLANS ───────────────────────────────────────────────────────────

    /**
     * Get available Savings Plan offerings for a service.
     */
    public function getSavingsPlansOfferings(
        ?string $planType = null,
        ?string $paymentOption = null,
        ?int $durationSeconds = null
    ): array {
        $cacheKey = "aws:sp:offerings:{$planType}:{$paymentOption}:{$durationSeconds}";

        return Cache::remember($cacheKey, config('aws.cache_ttl'), function () use ($planType, $paymentOption, $durationSeconds) {
            $params = [];

            if ($planType) {
                $params['savingsPlanTypes'] = [$planType];
            }
            if ($paymentOption) {
                $params['paymentOptions'] = [$paymentOption];
            }
            if ($durationSeconds) {
                $params['durations'] = [$durationSeconds];
            }

            $offerings = [];
            $nextToken = null;

            do {
                if ($nextToken) {
                    $params['nextToken'] = $nextToken;
                }

                $result = $this->savingsPlansClient->describeSavingsPlansOfferings($params);
                foreach ($result['searchResults'] ?? [] as $offering) {
                    $offerings[] = $offering;
                }
                $nextToken = $result['nextToken'] ?? null;
            } while ($nextToken && count($offerings) < 100);

            return $offerings;
        });
    }

    /**
     * Get Savings Plan offering rates (the actual discounted prices).
     */
    public function getSavingsPlansRates(
        ?string $planType = null,
        ?string $serviceCode = null,
        ?string $region = null,
        ?string $instanceType = null
    ): array {
        $cacheKey = "aws:sp:rates:{$planType}:{$serviceCode}:{$region}:{$instanceType}";

        return Cache::remember($cacheKey, config('aws.cache_ttl'), function () use ($planType, $serviceCode, $region, $instanceType) {
            $params = [];
            $filters = [];

            if ($planType) {
                $params['savingsPlanTypes'] = [$planType];
            }
            if ($serviceCode) {
                $filters[] = ['name' => 'serviceCode', 'values' => [$serviceCode]];
            }
            if ($region) {
                $filters[] = ['name' => 'region', 'values' => [$region]];
            }
            if ($instanceType) {
                $filters[] = ['name' => 'instanceType', 'values' => [$instanceType]];
            }
            if (!empty($filters)) {
                $params['filters'] = $filters;
            }

            $rates = [];
            $nextToken = null;

            do {
                if ($nextToken) {
                    $params['nextToken'] = $nextToken;
                }

                $result = $this->savingsPlansClient->describeSavingsPlansOfferingRates($params);
                foreach ($result['searchResults'] ?? [] as $rate) {
                    $rates[] = $rate;
                }
                $nextToken = $result['nextToken'] ?? null;
            } while ($nextToken && count($rates) < 100);

            return $rates;
        });
    }
}
