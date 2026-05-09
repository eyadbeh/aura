<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use App\Services\StockService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(
        private CartService $cartService,
        private StockService $stockService
    ) {}

    /**
     * Display the cart page.
     */
    public function index()
    {
        $items = $this->cartService->getItems();
        $total = $this->cartService->getTotal();
        $itemCount = $this->cartService->getItemCount();

        return view('cart.index', compact('items', 'total', 'itemCount'));
    }

    /**
     * Add a product variant to cart (AJAX).
     */
    public function add(Request $request)
    {
        $request->validate([
            'variant_id' => 'required|integer|exists:product_variants,id',
            'quantity' => 'integer|min:1',
        ]);

        $variantId = $request->input('variant_id');
        $quantity = $request->input('quantity', 1);

        // Check stock availability
        if (!$this->stockService->checkAvailability($variantId, $quantity)) {
            return response()->json([
                'success' => false,
                'message' => 'This item is currently out of stock.',
            ], 422);
        }

        $this->cartService->add($variantId, $quantity);

        return response()->json([
            'success' => true,
            'message' => 'Item added to cart!',
            'cartCount' => $this->cartService->getItemCount(),
            'cartTotal' => $this->cartService->getTotal(),
        ]);
    }

    /**
     * Update cart item quantity (AJAX).
     */
    public function update(Request $request, int $variantId)
    {
        $request->validate([
            'quantity' => 'required|integer|min:0',
        ]);

        $quantity = $request->input('quantity');

        if ($quantity <= 0) {
            $this->cartService->remove($variantId);
        } else {
            $this->cartService->update($variantId, $quantity);
        }

        $items = $this->cartService->getItems();

        return response()->json([
            'success' => true,
            'cartCount' => $this->cartService->getItemCount(),
            'cartTotal' => $this->cartService->getTotal(),
            'items' => $items->toArray(),
        ]);
    }

    /**
     * Remove a cart item (AJAX).
     */
    public function remove(int $variantId)
    {
        $this->cartService->remove($variantId);

        return response()->json([
            'success' => true,
            'message' => 'Item removed from cart.',
            'cartCount' => $this->cartService->getItemCount(),
            'cartTotal' => $this->cartService->getTotal(),
        ]);
    }

    /**
     * Clear the entire cart.
     */
    public function clear()
    {
        $this->cartService->clear();

        if (request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Cart cleared.',
                'cartCount' => 0,
                'cartTotal' => 0,
            ]);
        }

        return redirect()->route('cart.index')->with('success', 'Cart cleared.');
    }
}
