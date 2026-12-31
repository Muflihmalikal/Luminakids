<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Services\Pembayaran\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransController extends Controller
{
    public function __invoke(Request $request, MidtransService $service): JsonResponse
    {
        $serverKey = (string) config('services.midtrans.server_key');
        $payload = $request->all();

        if (! $service->isValidSignature($payload, $serverKey)) {
            Log::warning('Webhook Midtrans: signature tidak valid', [
                'order_id' => $payload['order_id'] ?? null,
                'ip' => $request->ip(),
            ]);

            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $result = $service->handleNotification($payload);

        $httpStatus = match ($result['status']) {
            'not_found' => 404,
            'amount_mismatch' => 422,
            default => 200,
        };

        return response()->json([
            'message' => 'Webhook processed',
            'state' => $result['status'],
        ], $httpStatus);
    }
}
