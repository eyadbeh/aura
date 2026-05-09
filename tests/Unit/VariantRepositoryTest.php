<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Repositories\VariantRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VariantRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private VariantRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new VariantRepository();
    }

    public function test_find_by_id_returns_variant(): void
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Black',
            'stock' => 10,
        ]);

        $found = $this->repository->findById($variant->id);

        $this->assertNotNull($found);
        $this->assertEquals('M', $found->size);
        $this->assertEquals('Black', $found->color);
    }

    public function test_find_by_id_returns_null_when_not_found(): void
    {
        $found = $this->repository->findById(999);

        $this->assertNull($found);
    }

    public function test_find_by_product_and_attributes_returns_variant(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'L',
            'color' => 'White',
            'stock' => 5,
        ]);

        $found = $this->repository->findByProductAndAttributes($product->id, 'L', 'White');

        $this->assertNotNull($found);
        $this->assertEquals('L', $found->size);
        $this->assertEquals('White', $found->color);
    }

    public function test_find_by_product_and_attributes_returns_null_when_not_found(): void
    {
        $product = Product::factory()->create();

        $found = $this->repository->findByProductAndAttributes($product->id, 'XL', 'Red');

        $this->assertNull($found);
    }

    public function test_get_by_product_returns_all_variants_for_product(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'S', 'color' => 'Black']);
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'M', 'color' => 'White']);
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'L', 'color' => 'Red']);

        $variants = $this->repository->getByProduct($product->id);

        $this->assertCount(3, $variants);
    }

    public function test_get_low_stock_returns_variants_below_threshold(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'S', 'color' => 'Black', 'stock' => 3]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'M', 'color' => 'White', 'stock' => 10]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'L', 'color' => 'Red', 'stock' => 5]);

        $lowStock = $this->repository->getLowStock(5);

        $this->assertCount(2, $lowStock);
        $this->assertTrue($lowStock->every(fn($v) => $v->stock <= 5 && $v->stock > 0));
    }

    public function test_get_low_stock_excludes_out_of_stock_variants(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'S', 'color' => 'Black', 'stock' => 0]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'M', 'color' => 'White', 'stock' => 3]);

        $lowStock = $this->repository->getLowStock(5);

        $this->assertCount(1, $lowStock);
        $this->assertEquals(3, $lowStock->first()->stock);
    }

    public function test_get_out_of_stock_returns_only_zero_stock_variants(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'S', 'color' => 'Black', 'stock' => 0]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'M', 'color' => 'White', 'stock' => 0]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'L', 'color' => 'Red', 'stock' => 5]);

        $outOfStock = $this->repository->getOutOfStock();

        $this->assertCount(2, $outOfStock);
        $this->assertTrue($outOfStock->every(fn($v) => $v->stock === 0));
    }

    public function test_get_in_stock_by_product_returns_only_positive_stock(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'S', 'color' => 'Black', 'stock' => 10]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'M', 'color' => 'White', 'stock' => 0]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'L', 'color' => 'Red', 'stock' => 5]);

        $inStock = $this->repository->getInStockByProduct($product->id);

        $this->assertCount(2, $inStock);
        $this->assertTrue($inStock->every(fn($v) => $v->stock > 0));
    }

    public function test_create_creates_new_variant(): void
    {
        $product = Product::factory()->create();

        $variant = $this->repository->create([
            'product_id' => $product->id,
            'size' => 'XL',
            'color' => 'Blue',
            'stock' => 15,
        ]);

        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'product_id' => $product->id,
            'size' => 'XL',
            'color' => 'Blue',
            'stock' => 15,
        ]);
    }

    public function test_update_updates_variant(): void
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'S',
            'color' => 'Red',
            'stock' => 5,
        ]);

        $updated = $this->repository->update($variant, [
            'size' => 'M',
            'color' => 'Green',
            'stock' => 20,
        ]);

        $this->assertEquals('M', $updated->size);
        $this->assertEquals('Green', $updated->color);
        $this->assertEquals(20, $updated->stock);
    }

    public function test_delete_removes_variant(): void
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);

        $result = $this->repository->delete($variant);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('product_variants', ['id' => $variant->id]);
    }

    public function test_variant_exists_returns_true_when_variant_exists(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'L',
            'color' => 'Black',
        ]);

        $exists = $this->repository->variantExists($product->id, 'L', 'Black');

        $this->assertTrue($exists);
    }

    public function test_variant_exists_returns_false_when_variant_does_not_exist(): void
    {
        $product = Product::factory()->create();

        $exists = $this->repository->variantExists($product->id, 'XXL', 'Purple');

        $this->assertFalse($exists);
    }

    public function test_variant_exists_excludes_specified_id(): void
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'White',
        ]);

        $exists = $this->repository->variantExists($product->id, 'M', 'White', $variant->id);

        $this->assertFalse($exists);
    }

    public function test_update_stock_updates_stock_quantity(): void
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'stock' => 10,
        ]);

        $updated = $this->repository->updateStock($variant, 25);

        $this->assertEquals(25, $updated->stock);
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'stock' => 25,
        ]);
    }

    public function test_increment_stock_increases_stock(): void
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'stock' => 10,
        ]);

        $updated = $this->repository->incrementStock($variant, 5);

        $this->assertEquals(15, $updated->stock);
    }

    public function test_decrement_stock_decreases_stock(): void
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'stock' => 10,
        ]);

        $updated = $this->repository->decrementStock($variant, 3);

        $this->assertEquals(7, $updated->stock);
    }

    public function test_get_available_sizes_returns_unique_sizes_with_stock(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'S', 'color' => 'Black', 'stock' => 5]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'M', 'color' => 'White', 'stock' => 10]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'L', 'color' => 'Red', 'stock' => 0]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'M', 'color' => 'Blue', 'stock' => 3]);

        $sizes = $this->repository->getAvailableSizes($product->id);

        $this->assertCount(2, $sizes);
        $this->assertTrue($sizes->contains('S'));
        $this->assertTrue($sizes->contains('M'));
        $this->assertFalse($sizes->contains('L'));
    }

    public function test_get_available_colors_returns_unique_colors_with_stock(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'S', 'color' => 'Black', 'stock' => 5]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'M', 'color' => 'White', 'stock' => 10]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'L', 'color' => 'Red', 'stock' => 0]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'size' => 'XL', 'color' => 'Black', 'stock' => 3]);

        $colors = $this->repository->getAvailableColors($product->id);

        $this->assertCount(2, $colors);
        $this->assertTrue($colors->contains('Black'));
        $this->assertTrue($colors->contains('White'));
        $this->assertFalse($colors->contains('Red'));
    }

    public function test_get_stock_quantity_returns_correct_quantity(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'size' => 'L',
            'color' => 'Blue',
            'stock' => 42,
        ]);

        $quantity = $this->repository->getStockQuantity($product->id, 'L', 'Blue');

        $this->assertEquals(42, $quantity);
    }

    public function test_get_stock_quantity_returns_zero_when_variant_not_found(): void
    {
        $product = Product::factory()->create();

        $quantity = $this->repository->getStockQuantity($product->id, 'XXL', 'Purple');

        $this->assertEquals(0, $quantity);
    }
}
