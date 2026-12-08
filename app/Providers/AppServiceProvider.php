<?php

namespace App\Providers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{

    public function register(): void
    {
        //
    }

    public function boot(): void
    {

        Http::macro('magyarnevek', function () {
            $config = config('services.magyarnevek');

            $headers = [
                'x-client-id' => (string) $config['client_id'],
                'x-api-key' => (string) $config['api_key'],
            ];

            if (! empty($config['origin'])) {
                $headers['Origin'] = $config['origin'];
            }

            return Http::baseUrl($config['base_url'])
                ->acceptJson()
                ->withHeaders($headers)
                ->timeout($config['timeout']);
        });
    }
}
