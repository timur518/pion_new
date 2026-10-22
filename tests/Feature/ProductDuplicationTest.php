<?php

namespace Tests\Feature;

use App\Jobs\DuplicateProductsJob;
use App\Models\Category;
use App\Models\City;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Tag;
use App\Services\ProductDuplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductDuplicationTest extends TestCase
{
    use RefreshDatabase;

    private City $source;

    private City $first;

    private City $second;

    private Category $category;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('t', 32))]);
        Cache::flush();
        Storage::fake('public');
        $this->source = City::create(['name' => 'Источник', 'slug' => 'source']);
        $this->first = City::create(['name' => 'Первый', 'slug' => 'first']);
        $this->second = City::create(['name' => 'Второй', 'slug' => 'second']);
        $this->category = Category::create(['name' => 'Букеты', 'slug' => 'bouquets']);
        $this->product = Product::create([
            'name' => 'Букет', 'description' => 'Описание', 'price' => 1500,
            'sale_price' => 1200, 'width' => 30, 'height' => 40, 'is_active' => true,
        ]);
        $this->product->cities()->attach($this->source);
        $this->product->categories()->attach($this->category);
        $this->product->tags()->attach(Tag::create(['name' => 'Популярное']));
        $this->product->ingredients()->attach(Ingredient::create(['name' => 'Роза']), ['quantity' => 3]);
        Storage::disk('public')->put('products/source.jpg', 'image content');
        $this->product->images()->create(['image' => 'products/source.jpg', 'sort_order' => 2]);
    }

    private function runCopy(int|array|null $targets = null): array
    {
        return app(ProductDuplicationService::class)->duplicate(
            $this->source->id,
            $targets ?? [$this->first->id, $this->second->id],
            [$this->category->id],
            1,
        );
    }

    public function test_it_copies_to_multiple_cities_with_independent_images_and_relations(): void
    {
        $result = $this->runCopy();
        $copies = Product::where('source_product_id', $this->product->id)->with(['cities', 'images', 'ingredients', 'tags', 'categories'])->get();
        $this->assertCount(2, $copies);
        $this->assertEqualsCanonicalizing([$this->first->id, $this->second->id], $copies->flatMap(fn ($p) => $p->cities->modelKeys())->all());
        foreach ($copies as $copy) {
            $this->assertCount(1, $copy->cities);
            $this->assertSame('1200.00', $copy->sale_price);
            $this->assertSame($this->product->description, $copy->description);
            $this->assertSame([$this->category->id], $copy->categories->modelKeys());
            $this->assertSame($this->product->tags->modelKeys(), $copy->tags->modelKeys());
            $this->assertEquals(3, $copy->ingredients->first()->pivot->quantity);
            $this->assertSame('image content', Storage::disk('public')->get($copy->images->first()->image));
            $this->assertNotSame('products/source.jpg', $copy->images->first()->image);
        }
        $this->assertNotSame($copies[0]->images[0]->image, $copies[1]->images[0]->image);
        $this->assertSame(2, $result['total']);
        $this->assertSame(2, $result['copied']);
        $this->assertSame('completed', $result['status']);
        $this->assertSame([1, 1], array_column($result['cities'], 'copied'));
        $this->assertSame($result, Cache::get(ProductDuplicationService::cacheKey(1)));
    }

    public function test_existing_copies_are_skipped_per_city_and_repeated_runs_create_nothing(): void
    {
        $this->runCopy($this->first->id);
        $existing = Product::where('source_product_id', $this->product->id)->firstOrFail();
        $existing->update(['price' => 999]);
        $result = $this->runCopy();
        $this->assertSame(1, $result['copied']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame('999.00', $existing->fresh()->price);
        $result = $this->runCopy();
        $this->assertSame(0, $result['copied']);
        $this->assertSame(2, $result['skipped']);
        $this->assertSame(2, Product::where('source_product_id', $this->product->id)->count());
    }

    public function test_it_rejects_empty_repeated_missing_and_source_destinations(): void
    {
        foreach ([[], [$this->source->id], [$this->first->id, $this->first->id], [999999]] as $targets) {
            try {
                $this->runCopy($targets);
                $this->fail('Invalid destination accepted');
            } catch (ValidationException) {
                $this->assertSame(0, Product::whereNotNull('source_product_id')->count());
            }
        }
    }

    public function test_it_filters_products_by_source_and_category(): void
    {
        $other = Product::create(['name' => 'Без категории', 'price' => 100]);
        $other->cities()->attach($this->source);
        $outside = Product::create(['name' => 'Другой город', 'price' => 100]);
        $outside->categories()->attach($this->category);
        $outside->cities()->attach($this->first);
        $this->assertSame(2, $this->runCopy()['copied']);
        $this->assertSame(0, Product::whereIn('source_product_id', [$other->id, $outside->id])->count());
    }

    public function test_failed_image_record_rolls_back_product_and_removes_copied_files(): void
    {
        \App\Models\ProductImage::creating(function ($image) {
            if ($image->product_id !== $this->product->id) {
                throw new \RuntimeException('Simulated failure');
            }
        });
        try {
            $this->runCopy();
            $this->fail('Expected image failure');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulated failure', $exception->getMessage());
            $this->assertSame(0, Product::whereNotNull('source_product_id')->count());
            $this->assertSame(['products/source.jpg'], Storage::disk('public')->allFiles('products'));
        } finally {
            \App\Models\ProductImage::flushEventListeners();
        }
    }

    public function test_job_releases_launch_lock_and_keeps_progress_on_failure(): void
    {
        $lock = Cache::lock(ProductDuplicationService::lockKey(1), 7200);
        $this->assertTrue($lock->get());
        Cache::put(ProductDuplicationService::cacheKey(1), ['run_id' => $lock->owner(), 'copied' => 2, 'skipped' => 1, 'total' => 4]);
        $job = new DuplicateProductsJob($this->source->id, [$this->first->id], [$this->category->id], 1, $lock->owner());
        $job->failed(new \RuntimeException('Interrupted'));
        $progress = Cache::get(ProductDuplicationService::cacheKey(1));
        $this->assertSame('failed', $progress['status']);
        $this->assertSame(2, $progress['copied']);
        $next = Cache::lock(ProductDuplicationService::lockKey(1), 7200);
        $this->assertTrue($next->get());
        Cache::put(ProductDuplicationService::cacheKey(1), ['run_id' => $next->owner(), 'status' => 'in_progress']);
        $job->failed(new \RuntimeException('Late failure from previous run'));
        $this->assertSame('in_progress', Cache::get(ProductDuplicationService::cacheKey(1))['status']);
        $this->assertFalse(Cache::lock(ProductDuplicationService::lockKey(1), 7200)->get());
        $next->release();
    }

    public function test_partial_failure_preserves_completed_city_and_can_be_resumed(): void
    {
        $copies = 0;
        Product::creating(function ($product) use (&$copies) {
            if ($product->source_product_id && ++$copies === 2) {
                throw new \RuntimeException('Second city failed');
            }
        });
        $job = new DuplicateProductsJob($this->source->id, [$this->first->id, $this->second->id], [$this->category->id], 1);
        try {
            $job->handle(app(ProductDuplicationService::class));
            $this->fail('Expected partial failure');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Second city failed', $exception->getMessage());
            $progress = Cache::get(ProductDuplicationService::cacheKey(1));
            $this->assertSame('failed', $progress['status']);
            $this->assertSame(1, $progress['copied']);
            $this->assertSame($this->second->name, $progress['current_city']);
            $this->assertSame([1, 0], array_column($progress['cities'], 'copied'));
        } finally {
            Product::clearBootedModels();
            Product::flushEventListeners();
        }
        $result = $this->runCopy();
        $this->assertSame(1, $result['copied']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame(2, Product::whereNotNull('source_product_id')->count());
    }

    public function test_form_dispatches_one_job_with_multiple_destinations_and_blocks_second_launch(): void
    {
        \Illuminate\Support\Facades\Queue::fake();
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('admin'));
        \Spatie\Permission\Models\Role::findOrCreate('super_admin', 'web');
        $user = \App\Models\User::factory()->create();
        $user->assignRole('super_admin');
        $user->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('ViewAny:Product', 'web'));
        $this->actingAs($user);
        \Filament\Facades\Filament::bootCurrentPanel();
        $data = [
            'source_city_id' => $this->source->id,
            'target_city_ids' => [$this->first->id, $this->second->id],
            'category_ids' => [$this->category->id],
        ];
        \Livewire\Livewire::test(\App\Filament\Resources\Products\Pages\ListProducts::class)
            ->assertStatus(200)
            ->callAction('duplicate', data: $data)
            ->assertHasNoActionErrors();
        \Illuminate\Support\Facades\Queue::assertPushed(DuplicateProductsJob::class, function ($job) use ($data) {
            return $job->targetCityId === $data['target_city_ids'] && $job->lockOwner !== null;
        });
        $this->assertSame(2, Cache::get(ProductDuplicationService::cacheKey($user->id))['total']);
        // A second launch is blocked even if the progress display was cleared.
        Cache::forget(ProductDuplicationService::cacheKey($user->id));
        \Livewire\Livewire::test(\App\Filament\Resources\Products\Pages\ListProducts::class)
            ->assertStatus(200)
            ->callAction('duplicate', data: $data);
        \Illuminate\Support\Facades\Queue::assertPushed(DuplicateProductsJob::class, 1);

        \Livewire\Livewire::test(\App\Filament\Resources\Products\Pages\ListProducts::class)
            ->mountAction('duplicate')
            ->fillForm($data)
            ->set('mountedActions.0.data.source_city_id', $this->first->id)
            ->assertActionDataSet([
                'target_city_ids' => [$this->second->id],
                'category_ids' => [],
            ]);
    }

    public function test_deleting_copies_in_one_city_keeps_other_city_and_original_images(): void
    {
        $this->runCopy();
        app(ProductDuplicationService::class)->deleteCopiedProductsInCity($this->first->id);
        $this->assertSame(1, Product::where('source_product_id', $this->product->id)->count());
        $this->assertTrue(Product::where('source_product_id', $this->product->id)->first()->cities()->whereKey($this->second->id)->exists());
        Storage::disk('public')->assertExists('products/source.jpg');
        $this->assertCount(2, Storage::disk('public')->allFiles('products'));
    }
}
