<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CheckoutController extends Controller
{
    // POST /api/cart/checkout/{id}
    public function checkout(Request $request, $id)
    {
        $request->validate([
            'payment_method' => 'required|in:CASH,TRANSFER',
            'amount_paid'    => 'required|numeric|min:0',
            'cashier_id'     => 'nullable|string',
            'customer_name'  => 'nullable|string',
        ]);

        // Ambil cart
        $cart = Cart::find($id);

        if (!$cart) {
            return response()->json([
                'message' => 'Cart tidak ditemukan'
            ], 404);
        }

        // Load relasi items
        $cart->load('items');

        // Pastikan items tidak null
        $items = $cart->items ?? collect();

        if ($items->isEmpty()) {
            return response()->json([
                'message' => 'Cart kosong, tidak bisa checkout'
            ], 400);
        }

        if ($cart->status === 'checkout') {
            return response()->json([
                'message' => 'Cart sudah di-checkout sebelumnya'
            ], 400);
        }

        // Payload ke payment-service
        $payload = [
            'cart_id'        => $cart->id,
            'cashier_id'     => $request->cashier_id,
            'customer_name'  => $request->customer_name,
            'payment_method' => $request->payment_method,
            'subtotal'       => $cart->total,
            'discount'       => 0,
            'total'          => $cart->total,
            'amount_paid'    => $request->amount_paid,
            'items'          => $items->map(function ($item) {
                return [
                    'product_id'   => $item->product_id ?? null,
                    'product_name' => $item->product_name ?? '',
                    'quantity'     => $item->qty ?? 0,
                    'price'        => $item->price ?? 0,
                    'subtotal'     => $item->subtotal ?? 0,
                ];
            })->values()->toArray(),
        ];

        try {
            $paymentResponse = Http::timeout(10)->post(
                config('services.payment_service.url') . '/api/transactions',
                $payload
            );

            if ($paymentResponse->failed()) {
                return response()->json([
                    'message' => 'Gagal menghubungi payment-service',
                    'status'  => $paymentResponse->status(),
                    'error'   => $paymentResponse->body(),
                ], 503);
            }

            // Update status cart
            $cart->update([
                'status' => 'checkout'
            ]);

            return response()->json([
                'message' => 'Checkout berhasil',
                'cart'    => $cart,
                'payment' => $paymentResponse->json(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Checkout gagal',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
