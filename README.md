# AWS Pricelist API (PHP/Laravel)

A comprehensive PHP API for querying AWS pricing data — On-Demand, Reserved Instances, and Savings Plans. Built for the PS-DBM Fulfiller App's calculator module.

## Requirements

- Docker & Docker Compose
- AWS IAM credentials with `pricing:*` and `savingsplans:Describe*` permissions

## Setup

```bash
cp .env.example .env
# Fill in AWS_ACCESS_KEY_ID and AWS_SECRET_ACCESS_KEY
docker compose up --build
```

API available at http://localhost:8080

## API Endpoints

### Reference Data

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/services` | All AWS service codes with attribute names |
| GET | `/api/regions` | All AWS regions (static list, all AZs) |
| GET | `/api/categories` | PS Standard categories with mapped services |
| GET | `/api/attributes?service=AmazonEC2&attribute=instanceType` | Available values for a service attribute |

### Products (On-Demand + Reserved)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/products?service=AmazonEC2&region=ap-southeast-1&limit=20` | Fetch products with filters |
| GET | `/api/products?service=AmazonEC2&region=us-east-1&productFamily=Compute Instance&instance_type=m5.large` | Multi-filter query |
| GET | `/api/products/{sku}?service=AmazonEC2` | Single product by SKU |

All query params (except `service` and `limit`) are passed as AWS TERM_MATCH filters.

### Savings Plans

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/savings-plans/offerings?type=ComputeSavingsPlans&payment=No Upfront&duration=1yr` | Available SP offerings |
| GET | `/api/savings-plans/rates?type=ComputeSavingsPlans&service=AmazonEC2&region=ap-southeast-1` | SP discounted rates |

**Savings Plan Types**: `ComputeSavingsPlans`, `EC2InstanceSavingsPlans`, `SageMakerSavingsPlans`
**Payment Options**: `No Upfront`, `Partial Upfront`, `All Upfront`
**Durations**: `1yr`, `3yr`

### Legacy (Backward Compatible)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/aws/pricelist/api?service=AmazonEC2&region=us-west-2&limit=5` | Original endpoint |
| GET | `/aws/pricelist/api/{sku}?service=AmazonEC2` | Original SKU lookup |

## Progressive Filter Flow (Calculator)

The API supports the 7-step progressive filter required by the PS-DBM Fulfiller App:

```
1. PS Category     → GET /api/categories
2. AWS Service     → pick from category's services array
3. Region          → GET /api/regions
4. Product Family  → GET /api/attributes?service=X&attribute=productFamily
5. Parameters      → GET /api/products?service=X&region=Y&productFamily=Z
6. Pricing Model   → On-Demand (from terms.OnDemand) / Reserved (from terms.Reserved) / Savings Plans (/api/savings-plans/rates)
7. Quantity        → client-side calculation (price × quantity × hours)
```

## IAM Policy Required

```json
{
    "Version": "2012-10-17",
    "Statement": [
        {
            "Effect": "Allow",
            "Action": [
                "pricing:GetProducts",
                "pricing:DescribeServices",
                "pricing:GetAttributeValues",
                "savingsplans:DescribeSavingsPlansOfferings",
                "savingsplans:DescribeSavingsPlansOfferingRates"
            ],
            "Resource": "*"
        }
    ]
}
```

## Architecture

```
Client → Laravel API (port 8080) → AWS Pricing API (us-east-1) + AWS Savings Plans API (us-east-1)
```

No database. Responses cached for 10 minutes (configurable via `AWS_PRICING_CACHE_TTL`).
