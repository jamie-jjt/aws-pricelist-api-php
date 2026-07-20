# AWS Pricelist API (PHP/Laravel)

A PHP equivalent of the Java Spring Boot `aws-pricelist-api`. Pure JSON API — no frontend, no database. Queries the AWS Pricing API directly using the AWS SDK for PHP.

## Requirements

- Docker & Docker Compose

## Setup

1. Copy and fill in your AWS credentials:

```bash
cp .env.example .env
```

2. Edit `.env`:

```
AWS_ACCESS_KEY_ID=your-access-key
AWS_SECRET_ACCESS_KEY=your-secret-key
```

3. Run:

```bash
docker compose up --build
```

4. API is available at http://localhost:8080

## API Endpoints

### Fetch pricing by service and region

```
GET /aws/pricelist/api?service=AmazonEC2&region=us-west-2&limit=5
```

### Fetch a product by SKU

```
GET /aws/pricelist/api/{SKU}?service=AmazonEC2
```

Note: `service` query param narrows down where AWS searches for the SKU.

### List all available service codes

```
GET /aws/pricelist/api/services
```

## Architecture

```
Client → Laravel (JSON API) → AWS SDK for PHP → AWS Pricing API (us-east-1)
```

No database. Responses are cached for 10 minutes (configurable via `AWS_PRICING_CACHE_TTL`).

## .env Format

```
AWS_ACCESS_KEY_ID=ACCESS_KEY_VALUE
AWS_SECRET_ACCESS_KEY=SECRET_KEY_VALUE
AWS_PRICING_CACHE_TTL=600
```
