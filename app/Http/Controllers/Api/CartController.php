<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class CartController extends Controller
{
    // Buat cart baru
    public function create()
    {
        $cart = Cart::create([
            'session_id' => Str::uuid(),
            'status' => 'active',
            'total' => 0
        ]);

        return response()->json([
            'message' => 'Cart created',
            'data' => $cart
        ], 201);
    }

    // List semua cart
    public function index()
    {
        return response()->json(
            Cart::with('items')->get()
        );
    }

    // Detail cart
    public function show($id)
    {
        return response()->json(
            Cart::with('items')->findOrFail($id)
        );
    }

    // Tambah item ke cart
    public function addItem(Request $request, $cartId)
    {
        $cart = Cart::findOrFail($cartId);

        if ($cart->status == 'checkout') {
            return response()->json([
                'message' => 'Cart already checked out'
            ], 400);
        }

        if ($request->qty <= 0) {
            return response()->json([
                'message' => 'Qty must be greater than 0'
            ], 400);
        }

        // cek product service
        $product = Http::get(
            "http://localhost:8000/api/products/" .
            $request->product_id
        );

        if ($product->failed()) {
            return response()->json([
                'message' => 'Product not found'
            ], 404);
        }

        // cek inventory service
        $stock = Http::get(
            "http://localhost:8001/api/inventory/product/" .
            $request->product_id
        );

        if ($stock->failed()) {
            return response()->json([
                'message' => 'Stock not found'
            ], 404);
        }

        $stockData = $stock->json();

        if ($stockData['stock'] < $request->qty) {
            return response()->json([
                'message' => 'Insufficient stock'
            ], 400);
        }

        $productData = $product->json();

        $subtotal =
            $productData['price'] *
            $request->qty;

        $item = CartItem::create([
            'cart_id' => $cart->id,
            'product_id' => $productData['id'],
            'product_name' => $productData['name'],
            'price' => $productData['price'],
            'qty' => $request->qty,
            'subtotal' => $subtotal
        ]);

        $this->recalculateCart($cart);

        return response()->json([
            'message' => 'Item added to cart',
            'data' => $item
        ], 201);
    }

    // Update qty item
    public function updateItem(Request $request, $itemId)
    {
        $item = CartItem::findOrFail($itemId);

        if ($request->qty <= 0) {
            return response()->json([
                'message' => 'Qty must be greater than 0'
            ], 400);
        }

        $item->update([
            'qty' => $request->qty,
            'subtotal' => $item->price * $request->qty
        ]);

        $this->recalculateCart($item->cart);

        return response()->json([
            'message' => 'Item updated',
            'data' => $item
        ]);
    }

    // Hapus item
    public function removeItem($itemId)
    {
        $item = CartItem::findOrFail($itemId);

        $cart = $item->cart;

        $item->delete();

        $this->recalculateCart($cart);

        return response()->json([
            'message' => 'Item removed'
        ]);
    }

    // Clear cart
    public function clearCart($cartId)
    {
        $cart = Cart::findOrFail($cartId);

        CartItem::where(
            'cart_id',
            $cart->id
        )->delete();

        $cart->update([
            'total' => 0
        ]);

        return response()->json([
            'message' => 'Cart cleared'
        ]);
    }

    // Checkout cart
    public function checkout($cartId)
    {
        $cart = Cart::with('items')->findOrFail($cartId);

        if ($cart->item->count() == 0) {
            return response()->json([
                'message' => 'Cart is empty'
            ], 400);
        }

        $cart->update([
            'status' => 'checkout'
        ]);

        return response()->json([
            'message' => 'Checkout success',
            'cart_id' => $cart->id,
            'total' => $cart->total,
            'status' => $cart->status
        ]);
    }

    // Hitung ulang total cart
    private function recalculateCart($cart)
    {
        $total = CartItem::where(
            'cart_id',
            $cart->id
        )->sum('subtotal');

        $cart->update([
            'total' => $total
        ]);
    }

    public function clear($id)
    {
        $cart = Cart::with('items')->findOrFail($id);

        if ($cart->item->isEmpty()) {
            return response()->json([
                'message' => 'Cart sudah kosong',
                'data'    => $cart,
            ]);
        }

        $cart->items()->delete();
        $cart->update(['total' => 0]);

        return response()->json([
            'message' => 'Cart berhasil dikosongkan',
            'data'    => $cart->fresh(['items']),
        ]);
    }



    // Hapus cart SEPENUHNYA — cart dan semua itemnya hilang permanen dari database
    public function destroy($id)
    {
        $cart = Cart::findOrFail($id);

        if ($cart->status === 'checkout') {
            return response()->json([
                'message' => 'Cart yang sudah checkout tidak bisa dihapus'
            ], 400);
        }

        $cart->items()->delete(); // hapus semua item dulu (atau pakai cascade di migration)
        $cart->delete();

        return response()->json([
            'message' => 'Cart berhasil dihapus permanen'
        ]);
    }

}
