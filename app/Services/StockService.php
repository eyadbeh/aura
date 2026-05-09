<?php

namespace App\Services;

use App\Models\ProductVariant;
use App\Repositories\VariantRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StockService
{
    public function __construct(
        private VariantRepository $variantRepository
    ) {}

    /**
     * Check if a variant has sufficient stock for the requested quantity.
     *
     * @param int $variantId
     * @param int $quantity
     * @return bool
     */
    public function checkAvailability(int $variantId, int $quantity): bool
    {
        $variant = $this->variantRepository->findById($variantId);

        if (!$variant) {
            return false;
        }

        return $variant->hasStock($quantity);
    }

    /**
     * Reserve stock for a variant.
     * This method uses row locking to prevent race conditions.
     *
     * @param int $variantId
     * @param int $quantity
     * @return void
     * @throws \Exception
     */
    public function reserve(int $variantId, int $quantity): void
    {
        DB::transaction(function () use ($variantId, $quantity) {
            // Lock the row for update to prevent concurrent modifications
            $variant = ProductVariant::where('id', $variantId)
                ->lockForUpdate()
                ->first();

            if (!$variant) {
                throw new \Exception("Variant with ID {$variantId} not found.");
            }

            if (!$variant->hasStock($quantity)) {
                throw new \Exception(
                    "Insufficient stock for variant {$variantId}. Requested: {$quantity}, Available: {$variant->stock}"
                );
            }

            // Decrement stock
            $variant->stock -= $quantity;
            $variant->save();
        });
    }

    /**
     * Release reserved stock for a variant.
     * This method uses row locking to prevent race conditions.
     *
     * @param int $variantId
     * @param int $quantity
     * @return void
     * @throws \Exception
     */
    public function release(int $variantId, int $quantity): void
    {
        DB::transaction(function () use ($variantId, $quantity) {
            // Lock the row for update to prevent concurrent modifications
            $variant = ProductVariant::where('id', $variantId)
                ->lockForUpdate()
                ->first();

            if (!$variant) {
                throw new \Exception("Variant with ID {$variantId} not found.");
            }

            // Increment stock
            $variant->stock += $quantity;
            $variant->save();
        });
    }

    /**
     * Decrement stock for a variant with database transaction and row locking.
     *
     * @param int $variantId
     * @param int $quantity
     * @return void
     * @throws \Exception
     */
    public function decrementStock(int $variantId, int $quantity): void
    {
        DB::transaction(function () use ($variantId, $quantity) {
            // Lock the row for update to prevent concurrent modifications
            $variant = ProductVariant::where('id', $variantId)
                ->lockForUpdate()
                ->first();

            if (!$variant) {
                throw new \Exception("Variant with ID {$variantId} not found.");
            }

            // Decrement stock (allow negative stock for COD orders as per requirements)
            $variant->stock -= $quantity;
            $variant->save();
        });
    }

    /**
     * Increment stock for a variant with database transaction and row locking.
     *
     * @param int $variantId
     * @param int $quantity
     * @return void
     * @throws \Exception
     */
    public function incrementStock(int $variantId, int $quantity): void
    {
        DB::transaction(function () use ($variantId, $quantity) {
            // Lock the row for update to prevent concurrent modifications
            $variant = ProductVariant::where('id', $variantId)
                ->lockForUpdate()
                ->first();

            if (!$variant) {
                throw new \Exception("Variant with ID {$variantId} not found.");
            }

            // Increment stock
            $variant->stock += $quantity;
            $variant->save();
        });
    }

    /**
     * Get variants with stock below the specified threshold.
     *
     * @param int $threshold
     * @return Collection
     */
    public function getLowStockVariants(int $threshold = 5): Collection
    {
        return $this->variantRepository->getLowStock($threshold);
    }

    /**
     * Validate that all cart items have sufficient stock.
     * Returns an array with validation status and details.
     *
     * @param Collection $cartItems
     * @return array
     */
    public function validateCartStock(Collection $cartItems): array
    {
        $errors = [];
        $isValid = true;

        foreach ($cartItems as $item) {
            $variant = $this->variantRepository->findById($item['variant_id']);

            if (!$variant) {
                $errors[] = [
                    'variant_id' => $item['variant_id'],
                    'product_name' => $item['product_name'],
                    'message' => 'Product variant not found.',
                ];
                $isValid = false;
                continue;
            }

            if (!$variant->hasStock($item['quantity'])) {
                $errors[] = [
                    'variant_id' => $item['variant_id'],
                    'product_name' => $item['product_name'],
                    'size' => $item['size'],
                    'color' => $item['color'],
                    'requested' => $item['quantity'],
                    'available' => $variant->stock,
                    'message' => "Insufficient stock. Requested: {$item['quantity']}, Available: {$variant->stock}",
                ];
                $isValid = false;
            }
        }

        return [
            'valid' => $isValid,
            'errors' => $errors,
        ];
    }
}
