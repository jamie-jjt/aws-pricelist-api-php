<?php

namespace App\Http\Controllers;

use App\Services\AwsPricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PricingController extends Controller
{
    public function __construct(
        private AwsPricingService $pricingService
    ) {}

    /**
     * Fetch pricing records by service and region.
     *
     * GET /aws/pricelist/api?service=AmazonEC2&region=us-west-2&limit=5
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'service' => ['required', 'string', 'max:100'],
            'region' => ['required', 'string', 'max:50'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        try {
            $results = $this->pricingService->search(
                $request->input('service'),
                $request->input('region'),
                $request->input('limit', 20)
            );

            return response()->json($results);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch pricing data.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Fetch a single product by SKU.
     *
     * GET /aws/pricelist/api/{sku}?service=AmazonEC2
     */
    public function show(Request $request, string $sku): JsonResponse
    {
        $serviceCode = $request->query('service', 'AmazonEC2');

        try {
            $results = $this->pricingService->findBySku($sku, $serviceCode);
            return response()->json($results);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch product.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * List all available AWS service codes.
     *
     * GET /aws/pricelist/api/services
     */
    public function services(): JsonResponse
    {
        try {
            $services = $this->pricingService->getServiceCodes();
            return response()->json($services);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch services.',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
