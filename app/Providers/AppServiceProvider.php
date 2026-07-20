<?php

namespace App\Providers;

use App\Services\AwsPricingService;
use Aws\Pricing\PricingClient;
use Aws\SavingsPlans\SavingsPlansClient;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PricingClient::class, function () {
            $config = [
                'region'  => config('aws.pricing.region'),
                'version' => config('aws.pricing.version'),
            ];

            $credentials = config('aws.credentials');
            if ($credentials['key'] && $credentials['secret']) {
                $config['credentials'] = $credentials;
            }

            return new PricingClient($config);
        });

        $this->app->singleton(SavingsPlansClient::class, function () {
            $config = [
                'region'  => config('aws.pricing.region'),
                'version' => 'latest',
            ];

            $credentials = config('aws.credentials');
            if ($credentials['key'] && $credentials['secret']) {
                $config['credentials'] = $credentials;
            }

            return new SavingsPlansClient($config);
        });

        $this->app->singleton(AwsPricingService::class);
    }

    public function boot(): void
    {
        //
    }
}
