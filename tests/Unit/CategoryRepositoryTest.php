<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Product;
use App\Repositories\CategoryRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private CategoryRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new CategoryRepository();
    }

    public function test_get_all_returns_all_categories(): void
    {
        Category::factory()->count(3)->create();

        $categories = $this->repository->getAll();

        $this->assertCount(3, $categories);
    }

    public function test_find_by_id_returns_category(): void
    {
        $category = Category::factory()->create(['name' => 'T-Shirts']);

        $found = $this->repository->findById($category->id);

        $this->assertNotNull($found);
        $this->assertEquals('T-Shirts', $found->name);
    }

    public function test_find_by_id_returns_null_when_not_found(): void
    {
        $found = $this->repository->findById(999);

        $this->assertNull($found);
    }

    public function test_find_by_name_returns_category(): void
    {
        Category::factory()->create(['name' => 'Hoodies']);

        $found = $this->repository->findByName('Hoodies');

        $this->assertNotNull($found);
        $this->assertEquals('Hoodies', $found->name);
    }

    public function test_find_by_name_returns_null_when_not_found(): void
    {
        $found = $this->repository->findByName('NonExistent');

        $this->assertNull($found);
    }

    public function test_create_creates_new_category(): void
    {
        $category = $this->repository->create(['name' => 'Polo Shirts']);

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Polo Shirts',
        ]);
    }

    public function test_update_updates_category(): void
    {
        $category = Category::factory()->create(['name' => 'Old Name']);

        $updated = $this->repository->update($category, ['name' => 'New Name']);

        $this->assertEquals('New Name', $updated->name);
        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'New Name',
        ]);
    }

    public function test_delete_removes_category_and_nullifies_product_references(): void
    {
        $category = Category::factory()->create(['name' => 'T-Shirts']);
        $product1 = Product::factory()->create(['category_id' => $category->id]);
        $product2 = Product::factory()->create(['category_id' => $category->id]);

        $result = $this->repository->delete($category);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('products', [
            'id' => $product1->id,
            'category_id' => null,
        ]);
        $this->assertDatabaseHas('products', [
            'id' => $product2->id,
            'category_id' => null,
        ]);
    }

    public function test_name_exists_returns_true_when_name_exists(): void
    {
        Category::factory()->create(['name' => 'Existing']);

        $exists = $this->repository->nameExists('Existing');

        $this->assertTrue($exists);
    }

    public function test_name_exists_returns_false_when_name_does_not_exist(): void
    {
        $exists = $this->repository->nameExists('NonExistent');

        $this->assertFalse($exists);
    }

    public function test_name_exists_excludes_specified_id(): void
    {
        $category = Category::factory()->create(['name' => 'Existing']);

        $exists = $this->repository->nameExists('Existing', $category->id);

        $this->assertFalse($exists);
    }

    public function test_name_exists_returns_true_when_another_category_has_same_name(): void
    {
        $category1 = Category::factory()->create(['name' => 'Existing']);
        $category2 = Category::factory()->create(['name' => 'Other']);

        $exists = $this->repository->nameExists('Existing', $category2->id);

        $this->assertTrue($exists);
    }

    public function test_get_all_with_product_count_returns_categories_with_counts(): void
    {
        $category1 = Category::factory()->create(['name' => 'Category 1']);
        $category2 = Category::factory()->create(['name' => 'Category 2']);

        Product::factory()->count(3)->create(['category_id' => $category1->id]);
        Product::factory()->count(2)->create(['category_id' => $category2->id]);

        $categories = $this->repository->getAllWithProductCount();

        $this->assertCount(2, $categories);
        $this->assertEquals(3, $categories->firstWhere('id', $category1->id)->products_count);
        $this->assertEquals(2, $categories->firstWhere('id', $category2->id)->products_count);
    }

    public function test_get_all_with_product_count_shows_zero_for_empty_categories(): void
    {
        $category = Category::factory()->create(['name' => 'Empty Category']);

        $categories = $this->repository->getAllWithProductCount();

        $this->assertEquals(0, $categories->first()->products_count);
    }
}
