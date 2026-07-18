<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateOrderRequest;
use App\Services\Paypal\PaypalService;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\CaptureOrderRequest;

class PaypalController extends Controller
{
    public function __construct(
        private PaypalService $paypalService
    ) {}

    public function createOrder(CreateOrderRequest $request): JsonResponse
    {

        return response()->json(
            $this->paypalService->createOrder(
                $request->validated()
            )
        );
    }

    public function captureOrder(CaptureOrderRequest $request): JsonResponse
    {
        return response()->json($this->paypalService->captureOrder($request->validated('order_id')));
    }
}
