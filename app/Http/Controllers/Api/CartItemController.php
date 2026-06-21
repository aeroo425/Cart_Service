<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CartItemController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'cart_id'    => 'required',
            'product_id' => 'required|integer',
            'qty'        => 'required|integer|min:1',
        ]);

        $cart = Cart::findOrFail($request->cart_id);

        // ── Ambil data produk dari product-service ────────────────
        $productResponse = Http::timeout(5)->get(
            config('services.product_service.url') . '/api/products/' . $request->product_id
        );

        if ($productResponse->failed()) {
            return response()->json([
                'message' => 'Produk tidak ditemukan di product-service'
            ], 404);
        }

        $product = $productResponse->json();

        // ── Cek stok ke inventory-service ─────────────────────────
        $stockResponse = Http::timeout(5)->get(
            config('services.inventory_service.url') . '/api/inventories/product/' . $request->product_id
        );

        if ($stockResponse->failed()) {
            return response()->json([
                'message' => 'Data stok tidak ditemukan'
            ], 404);
        }

        $stock = $stockResponse->json();

        if ($stock['stock'] < $request->qty) {
            return response()->json([
                'message' => 'Stok tidak mencukupi',
                'stock_available' => $stock['stock'],
                'qty_requested'   => $request->qty,
            ], 400);
        }

        // ── Cek apakah produk sudah ada di cart ───────────────────
        $existingItem = CartItem::where('cart_id', $cart->id)
            ->where('product_id', $request->product_id)
            ->first();

        if ($existingItem) {
            // Update qty kalau sudah ada
            $newQty = $existingItem->qty + $request->qty;
            $existingItem->update([
                'qty'      => $newQty,
                'subtotal' => $product['sell_price'] * $newQty,
            ]);
            $item = $existingItem;
        } else {
            // Tambah item baru
            $item = CartItem::create([
                'cart_id'      => $cart->id,
                'product_id'   => $product['id'],
                'product_name' => $product['name'],
                'price'        => $product['sell_price'],
                'qty'          => $request->qty,
                'subtotal'     => $product['sell_price'] * $request->qty,
            ]);
        }

        $this->updateTotal($cart);

        return response()->json([
            'message' => 'Item berhasil ditambahkan',
            'data'    => $item,
            'cart'    => $cart->fresh(['items']),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'qty' => 'required|integer|min:1',
        ]);

        $item = CartItem::findOrFail($id);

        // Cek stok lagi saat update qty
        $stockResponse = Http::timeout(5)->get(
            config('services.inventory_service.url') . '/api/inventories/product/' . $item->product_id
        );

        if ($stockResponse->successful()) {
            $stock = $stockResponse->json();
            if ($stock['stock'] < $request->qty) {
                return response()->json([
                    'message'         => 'Stok tidak mencukupi',
                    'stock_available' => $stock['stock'],
                ], 400);
            }
        }

        $item->update([
            'qty'      => $request->qty,
            'subtotal' => $item->price * $request->qty,
        ]);

        $this->updateTotal($item->cart);

        return response()->json([
            'message' => 'Item berhasil diupdate',
            'data'    => $item,
        ]);
    }

    public function destroy($id)
    {
        $item = CartItem::findOrFail($id);
        $cart = $item->cart;
        $item->delete();
        $this->updateTotal($cart);

        return response()->json([
            'message' => 'Item berhasil dihapus',
            'cart'    => $cart->fresh(['items']),
        ]);
    }

    private function updateTotal(Cart $cart): void
    {
        $cart->update([
            'total' => $cart->items()->sum('subtotal')
        ]);
    }
}
