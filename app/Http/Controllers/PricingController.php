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

    // ─── HEALTH CHECK ────────────────────────────────────────────────────────────

    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'message' => 'AWS Pricelist API (PHP)',
            'version' => '2.0.0',
        ]);
    }

    // ─── SERVICES ────────────────────────────────────────────────────────────────

    /**
     * GET /api/services
     * List all available AWS service codes.
     */
    public function services(): JsonResponse
    {
        try {
            $services = $this->pricingService->getServices();
            return response()->json(['data' => $services]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // ─── REGIONS ─────────────────────────────────────────────────────────────────

    /**
     * GET /api/regions
     * List all AWS regions (static, comprehensive list).
     */
    public function regions(): JsonResponse
    {
        $regions = [
            ['code' => 'us-east-1', 'name' => 'US East (N. Virginia)'],
            ['code' => 'us-east-2', 'name' => 'US East (Ohio)'],
            ['code' => 'us-west-1', 'name' => 'US West (N. California)'],
            ['code' => 'us-west-2', 'name' => 'US West (Oregon)'],
            ['code' => 'af-south-1', 'name' => 'Africa (Cape Town)'],
            ['code' => 'ap-east-1', 'name' => 'Asia Pacific (Hong Kong)'],
            ['code' => 'ap-south-1', 'name' => 'Asia Pacific (Mumbai)'],
            ['code' => 'ap-south-2', 'name' => 'Asia Pacific (Hyderabad)'],
            ['code' => 'ap-southeast-1', 'name' => 'Asia Pacific (Singapore)'],
            ['code' => 'ap-southeast-2', 'name' => 'Asia Pacific (Sydney)'],
            ['code' => 'ap-southeast-3', 'name' => 'Asia Pacific (Jakarta)'],
            ['code' => 'ap-southeast-4', 'name' => 'Asia Pacific (Melbourne)'],
            ['code' => 'ap-northeast-1', 'name' => 'Asia Pacific (Tokyo)'],
            ['code' => 'ap-northeast-2', 'name' => 'Asia Pacific (Seoul)'],
            ['code' => 'ap-northeast-3', 'name' => 'Asia Pacific (Osaka)'],
            ['code' => 'ca-central-1', 'name' => 'Canada (Central)'],
            ['code' => 'ca-west-1', 'name' => 'Canada West (Calgary)'],
            ['code' => 'eu-central-1', 'name' => 'Europe (Frankfurt)'],
            ['code' => 'eu-central-2', 'name' => 'Europe (Zurich)'],
            ['code' => 'eu-west-1', 'name' => 'Europe (Ireland)'],
            ['code' => 'eu-west-2', 'name' => 'Europe (London)'],
            ['code' => 'eu-west-3', 'name' => 'Europe (Paris)'],
            ['code' => 'eu-south-1', 'name' => 'Europe (Milan)'],
            ['code' => 'eu-south-2', 'name' => 'Europe (Spain)'],
            ['code' => 'eu-north-1', 'name' => 'Europe (Stockholm)'],
            ['code' => 'il-central-1', 'name' => 'Israel (Tel Aviv)'],
            ['code' => 'me-south-1', 'name' => 'Middle East (Bahrain)'],
            ['code' => 'me-central-1', 'name' => 'Middle East (UAE)'],
            ['code' => 'sa-east-1', 'name' => 'South America (São Paulo)'],
        ];

        return response()->json(['data' => $regions]);
    }

    // ─── PS CATEGORIES ───────────────────────────────────────────────────────────

    /**
     * GET /api/categories
     * List PS Standard categories with their mapped AWS services.
     */
    public function categories(): JsonResponse
    {
        $categories = [
            ['category' => 'Compute', 'services' => ['AmazonEC2', 'AmazonLightsail']],
            ['category' => 'Containers', 'services' => ['AmazonECS', 'AmazonEKS']],
            ['category' => 'Serverless', 'services' => ['AWSLambda']],
            ['category' => 'Storage', 'services' => ['AmazonS3', 'AmazonEFS', 'AmazonEBS', 'AmazonGlacier']],
            ['category' => 'Database', 'services' => ['AmazonRDS', 'AmazonDynamoDB', 'AmazonElastiCache', 'AmazonDocDB']],
            ['category' => 'Analytics', 'services' => ['AmazonRedshift', 'AmazonOpenSearchService', 'AmazonKinesis', 'AmazonAthena', 'AmazonEMR']],
            ['category' => 'Machine Learning', 'services' => ['AmazonSageMaker', 'AmazonBedrock', 'AmazonRekognition', 'AmazonComprehend']],
            ['category' => 'Networking & Content Delivery', 'services' => ['AmazonVPC', 'AmazonCloudFront', 'AmazonRoute53', 'AWSDirectConnect', 'AWSELB']],
            ['category' => 'Security, Identity & Compliance', 'services' => ['AWSKMS', 'AmazonGuardDuty', 'AmazonInspector', 'AWSWAF']],
            ['category' => 'Management & Governance', 'services' => ['AWSCloudTrail', 'AmazonCloudWatch', 'AWSConfig', 'AWSSystemsManager']],
            ['category' => 'Migration & Transfer', 'services' => ['AWSTransferFamily', 'AWSDatabaseMigrationService']],
            ['category' => 'Developer Tools', 'services' => ['AWSCodeBuild', 'AWSCodePipeline', 'AWSCodeCommit']],
            ['category' => 'Application Integration', 'services' => ['AmazonSNS', 'AmazonSQS', 'AmazonEventBridge', 'AWSStepFunctions']],
            ['category' => 'Media Services', 'services' => ['AmazonMediaConvert', 'AmazonMediaLive']],
        ];

        return response()->json(['data' => $categories]);
    }

    // ─── ATTRIBUTE VALUES ────────────────────────────────────────────────────────

    /**
     * GET /api/attributes?service=AmazonEC2&attribute=instanceType
     * Get possible values for a service attribute (for building filter dropdowns).
     */
    public function attributes(Request $request): JsonResponse
    {
        $request->validate([
            'service' => ['required', 'string'],
            'attribute' => ['required', 'string'],
        ]);

        try {
            $values = $this->pricingService->getAttributeValues(
                $request->input('service'),
                $request->input('attribute')
            );
            return response()->json(['data' => $values]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // ─── PRODUCTS (ON-DEMAND + RESERVED) ─────────────────────────────────────────

    /**
     * GET /api/products?service=AmazonEC2&region=ap-southeast-1&productFamily=Compute Instance&limit=20
     * Fetch pricing products with flexible filters.
     * All query params (except service & limit) are treated as TERM_MATCH filters.
     */
    public function products(Request $request): JsonResponse
    {
        $request->validate([
            'service' => ['required', 'string', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $serviceCode = $request->input('service');
        $limit = $request->input('limit', 20);

        // Extract all other query params as filters
        $filters = [];
        $reserved = ['service', 'limit'];
        foreach ($request->query() as $key => $value) {
            if (in_array($key, $reserved) || empty($value)) continue;
            // Map common param names to AWS field names
            $fieldMap = [
                'region' => 'regionCode',
                'product_family' => 'productFamily',
                'instance_type' => 'instanceType',
                'os' => 'operatingSystem',
            ];
            $field = $fieldMap[$key] ?? $key;
            $filters[$field] = $value;
        }

        try {
            $results = $this->pricingService->search($serviceCode, $filters, $limit);
            return response()->json(['data' => $results, 'count' => count($results)]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // ─── SINGLE SKU ──────────────────────────────────────────────────────────────

    /**
     * GET /api/products/{sku}?service=AmazonEC2
     * Fetch full product details by SKU.
     */
    public function productBySku(Request $request, string $sku): JsonResponse
    {
        $serviceCode = $request->query('service', 'AmazonEC2');

        try {
            $results = $this->pricingService->findBySku($sku, $serviceCode);
            return response()->json(['data' => $results]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // ─── SAVINGS PLANS ───────────────────────────────────────────────────────────

    /**
     * GET /api/savings-plans/offerings?type=ComputeSavingsPlans&payment=No Upfront&duration=1yr
     * List available Savings Plan offerings.
     */
    public function savingsPlansOfferings(Request $request): JsonResponse
    {
        $type = $request->query('type'); // ComputeSavingsPlans, EC2InstanceSavingsPlans, SageMakerSavingsPlans
        $payment = $request->query('payment'); // No Upfront, Partial Upfront, All Upfront
        $duration = $request->query('duration'); // 1yr or 3yr

        $durationSeconds = null;
        if ($duration === '1yr') $durationSeconds = 31536000;
        if ($duration === '3yr') $durationSeconds = 94608000;

        try {
            $offerings = $this->pricingService->getSavingsPlansOfferings($type, $payment, $durationSeconds);
            return response()->json(['data' => $offerings, 'count' => count($offerings)]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * GET /api/savings-plans/rates?type=ComputeSavingsPlans&service=AmazonEC2&region=ap-southeast-1&instance_type=m5.large
     * Get Savings Plan discounted rates for specific configurations.
     */
    public function savingsPlansRates(Request $request): JsonResponse
    {
        $type = $request->query('type');
        $service = $request->query('service');
        $region = $request->query('region');
        $instanceType = $request->query('instance_type');

        try {
            $rates = $this->pricingService->getSavingsPlansRates($type, $service, $region, $instanceType);
            return response()->json(['data' => $rates, 'count' => count($rates)]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // ─── LEGACY ENDPOINTS (backward compatible) ──────────────────────────────────

    /**
     * GET /aws/pricelist/api?service=AmazonEC2&region=us-west-2&limit=5
     * Legacy endpoint — kept for backward compatibility.
     */
    public function legacyIndex(Request $request): JsonResponse
    {
        $request->validate([
            'service' => ['required', 'string'],
            'region' => ['required', 'string'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        try {
            $results = $this->pricingService->search(
                $request->input('service'),
                ['regionCode' => $request->input('region')],
                $request->input('limit', 20)
            );
            return response()->json($results);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * GET /aws/pricelist/api/{sku}?service=AmazonEC2
     * Legacy endpoint — kept for backward compatibility.
     */
    public function legacyShow(Request $request, string $sku): JsonResponse
    {
        $serviceCode = $request->query('service', 'AmazonEC2');

        try {
            $results = $this->pricingService->findBySku($sku, $serviceCode);
            return response()->json($results);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
