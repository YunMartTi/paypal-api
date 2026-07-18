<?php

namespace App\Services\Paypal;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaypalClient
{
    private function approvalLink(array $links): ?string
    {
        foreach ($links as $link) {
            if ($link['rel'] === 'approve') {
                return $link['href'];
            }
        }
        return null;
    }

    private function baseUrl(): string
    {
        return config('services.paypal.base_url');
    }

    private function clientId(): string
    {
        return config('services.paypal.client_id');
    }

    private function clientSecret(): string
    {
        return config('services.paypal.client_secret');
    }

    private function requestAccessToken(): string
    {
        $response = Http::asForm()
            ->withBasicAuth(
                $this->clientId(),
                $this->clientSecret()
            )
            ->post(
                $this->baseUrl() . '/v1/oauth2/token',
                [
                    'grant_type' => 'client_credentials',
                ]
            );
        if (! $response->successful()) {
            throw new RuntimeException('No fue posible autenticarse con PayPal.');
        }
        return $response->json('access_token');
    }

    public function getAccessToken(): string
    {
        return Cache::remember('paypal.access_token', now()->addSeconds(32000), fn() => $this->requestAccessToken());
    }

    private function authorization(): PendingRequest
    {
        return Http::withToken($this->getAccessToken())
            ->acceptJson()
            ->contentType('application/json');
    }

    public function createOrder(array $data): array
    {
        $response = $this->authorization()->post($this->baseUrl() . '/v2/checkout/orders', ['intent' => 'CAPTURE', 'purchase_units' => [['amount' => ['currency_code' => $data['currency_code'], 'value' => number_format((float) $data['value'], 2, '.', ''),],],],]);
        if (! $response->successful()) {
            throw new RuntimeException('No fue posible crear la orden.');
        }
        $order = $response->json();
        return ['id' => $order['id'], 'status' => $order['status'], 'approve_url' => $this->approvalLink($order['links']),];
    }

    public function captureOrder(string $orderId): array
    {
        $response = $this->authorization()
            ->withBody('{}', 'application/json')
            ->send(
                'POST',
                $this->baseUrl() . "/v2/checkout/orders/{$orderId}/capture"
            );

        if (! $response->successful()) {
            throw new RuntimeException(
                $response->body()
            );
        }

        return $response->json();
    }
}
