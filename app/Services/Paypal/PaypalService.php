<?php

namespace App\Services\Paypal;

class PaypalService
{
    public function __construct(private PaypalClient $paypalClient) {}

    public function createOrder(array $data): array
    {
        return $this->paypalClient->createOrder($data);
    }

    public function captureOrder(string $orderId): array
    {
        return $this->paypalClient->captureOrder($orderId);
    }
}
