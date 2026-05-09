<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;

class CartService
{
    private const CART_SESSION_KEY = 'cart';

    /**
     * Add a product variant to the cart.
     * If the variant already exists, increment the quantity by 1.
     *
     * @param int $variantId
     * @param int $quantity
     * @return void
     */
    public function add(int $variantId, int $quantity = 1): void
    {
        $variant = ProductVariant::with('product.images')->findOrFail($variantId);

        $cart = $this->getCartData();

        // Check if variant already exists in cart
        $existingItemIndex = $this->findItemIndex($cart['items'], $variantId);

        if ($existingItemIndex !== null) {
            // Increment quantity for existing item
            $cart['items'][$existingItemIndex]['quantity'] += $quantity;

            // Cap quantity at available stock
            $availableStock = $variant->stock;
            if ($cart['items'][$existingItemIndex]['quantity'] > $availableStock) {
                $cart['items'][$existingItemIndex]['quantity'] = $availableStock;
            }
        } else {
            // Add new item to cart
            $cart['items'][] = [
                'variant_id' => $variant->id,
                'product_id' => $variant->product_id,
                'quantity' => min($quantity, $variant->stock),
                'price' => $variant->product->price,
                'product_name' => $variant->product->name,
                'size' => $variant->size,
                'color' => $variant->color,
                'image' => $variant->product->primaryImage(),
            ];
        }

        $cart['updated_at'] = now()->toDateTimeString();

        Session::put(self::CART_SESSION_KEY, $cart);
    }

    /**
     * Update the quantity of a cart item.
     * Quantity is capped at available stock.
     *
     * @param int $variantId
     * @param int $quantity
     * @return void
     */
    public function update(int $variantId, int $quantity): void
    {
        $cart = $this->getCartData();

        $itemIndex = $this->findItemIndex($cart['items'], $variantId);

        if ($itemIndex !== null) {
            $variant = ProductVariant::findOrFail($variantId);

            // Cap quantity at available stock
            $quantity = min($quantity, $variant->stock);

            // Remove item if quantity is 0 or less
            if ($quantity <= 0) {
                $this->remove($variantId);
                return;
            }

            $cart['items'][$itemIndex]['quantity'] = $quantity;
            $cart['updated_at'] = now()->toDateTimeString();

            Session::put(self::CART_SESSION_KEY, $cart);
        }
    }

    /**
     * Remove a product variant from the cart.
     *
     * @param int $variantId
     * @return void
     */
    public function remove(int $variantId): void
    {
        $cart = $this->getCartData();

        $itemIndex = $this->findItemIndex($cart['items'], $variantId);

        if ($itemIndex !== null) {
            array_splice($cart['items'], $itemIndex, 1);
            $cart['updated_at'] = now()->toDateTimeString();

            Session::put(self::CART_SESSION_KEY, $cart);
        }
    }

    /**
     * Clear all items from the cart.
     *
     * @return void
     */
    public function clear(): void
    {
        Session::forget(self::CART_SESSION_KEY);
    }

    /**
     * Get all cart items as a collection.
     *
     * @return Collection
     */
    public function getItems(): Collection
    {
        $cart = $this->getCartData();
        return collect($cart['items']);
    }

    /**
     * Calculate the total price of all items in the cart.
     *
     * @return float
     */
    public function getTotal(): float
    {
        $items = $this->getItems();

        return $items->sum(function ($item) {
            return $item['price'] * $item['quantity'];
        });
    }

    /**
     * Get the total number of items in the cart.
     *
     * @return int
     */
    public function getItemCount(): int
    {
        $items = $this->getItems();

        return $items->sum('quantity');
    }

    /**
     * Validate that all cart items have sufficient stock.
     * Returns true if all items are valid, false otherwise.
     *
     * @return bool
     */
    public function validateStock(): bool
    {
        $items = $this->getItems();

        foreach ($items as $item) {
            $variant = ProductVariant::find($item['variant_id']);

            // Check if variant exists and has sufficient stock
            if (!$variant || !$variant->hasStock($item['quantity'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get the cart data structure from session.
     * Returns default structure if cart doesn't exist.
     *
     * @return array
     */
    private function getCartData(): array
    {
        return Session::get(self::CART_SESSION_KEY, [
            'items' => [],
            'updated_at' => now()->toDateTimeString(),
        ]);
    }

    /**
     * Find the index of a cart item by variant ID.
     * Returns null if item is not found.
     *
     * @param array $items
     * @param int $variantId
     * @return int|null
     */
    private function findItemIndex(array $items, int $variantId): ?int
    {
        foreach ($items as $index => $item) {
            if ($item['variant_id'] === $variantId) {
                return $index;
            }
        }

        return null;
    }
}
