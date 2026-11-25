<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Flower;
use App\Models\Occasion;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class OccasionManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_create_search_edit_and_delete_occasions_with_unique_names_and_slugs(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $this->post(route('admin.occasions.store'), [
            'name' => 'Sweet Anniversary',
            'slug' => '',
            'description' => 'A day to celebrate together.',
            'is_active' => 1,
            'image' => UploadedFile::fake()->image('anniversary.png'),
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.occasions.index'));

        $occasion = Occasion::query()->where('name', 'Sweet Anniversary')->firstOrFail();
        $this->assertSame('sweet-anniversary', $occasion->slug);
        Storage::disk('public')->assertExists($occasion->image);

        $this->post(route('admin.occasions.store'), [
            'name' => 'Sweet Anniversary',
            'slug' => 'sweet-anniversary',
            'is_active' => 1,
        ])->assertSessionHasErrors(['name', 'slug']);

        $this->get(route('admin.occasions.index', ['search' => 'Anniversary']))
            ->assertOk()
            ->assertSee('Sweet Anniversary');
        $this->get(route('admin.occasions.edit', $occasion))->assertOk();

        $this->put(route('admin.occasions.update', $occasion), [
            'name' => 'Celebration Day',
            'slug' => 'celebration-day',
            'description' => null,
            'is_active' => 0,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('occasions', [
            'id' => $occasion->id,
            'name' => 'Celebration Day',
            'slug' => 'celebration-day',
            'is_active' => false,
        ]);
        $this->delete(route('admin.occasions.destroy', $occasion))
            ->assertRedirect(route('admin.occasions.index'));
        $this->assertDatabaseMissing('occasions', ['id' => $occasion->id]);
        Storage::disk('public')->assertMissing($occasion->image);
    }

    public function test_products_can_have_multiple_occasions_and_colors_and_deleting_an_occasion_preserves_products_and_compositions(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $firstOccasion = $this->occasion('Wedding');
        $secondOccasion = $this->occasion('Birthday');
        $flower = $this->flower();

        $this->post(route('admin.products.store'), [
            'name' => 'Occasion Bouquet '.Str::lower(Str::random(8)),
            'description' => 'Bouquet for special moments.',
            'price' => '72.00',
            'is_active' => 1,
            'primary_color' => 'pink',
            'secondary_colors' => ['white', 'peach'],
            'occasion_ids_present' => 1,
            'occasion_ids' => [$firstOccasion->id, $secondOccasion->id],
            'ingredients' => [['flower_id' => $flower->id, 'stems_required' => 5]],
        ])->assertSessionHasNoErrors();

        $product = Product::query()->where('name', 'like', 'Occasion Bouquet %')->firstOrFail();
        $this->assertEqualsCanonicalizing(
            [$firstOccasion->id, $secondOccasion->id],
            $product->occasions()->pluck('occasions.id')->all()
        );
        $this->assertSame('pink', $product->primary_color);
        $this->assertSame(['white', 'peach'], $product->secondary_colors);
        $this->assertSame(1, $product->ingredients()->count());

        $this->post(route('admin.products.store'), [
            'name' => 'Second Bouquet '.Str::lower(Str::random(8)),
            'price' => '49.00',
            'is_active' => 1,
            'primary_color' => 'yellow',
            'occasion_ids_present' => 1,
            'occasion_ids' => [$firstOccasion->id],
            'ingredients' => [['flower_id' => $flower->id, 'stems_required' => 2]],
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, $firstOccasion->products()->count());

        $this->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Pink (primary)')
            ->assertSee('Wedding')
            ->assertSee('Birthday');
        $this->get(route('admin.products.show', $product))
            ->assertOk()
            ->assertSee('Primary: Pink')
            ->assertSee('Secondary: White')
            ->assertSee('Wedding')
            ->assertSee($flower->name);

        $this->put(route('admin.products.update', $product), [
            'name' => $product->name,
            'price' => '72.00',
            'is_active' => 1,
            'primary_color' => 'red',
            'secondary_colors_present' => 1,
            'secondary_colors' => ['white'],
            'occasion_ids_present' => 1,
            'occasion_ids' => [$secondOccasion->id],
        ])->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame('red', $product->primary_color);
        $this->assertSame(['white'], $product->secondary_colors);
        $this->assertEquals([$secondOccasion->id], $product->occasions()->pluck('occasions.id')->all());
        $this->assertSame(1, $product->ingredients()->count());

        $this->delete(route('admin.occasions.destroy', $secondOccasion))
            ->assertRedirect(route('admin.occasions.index'));
        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertDatabaseHas('product_ingredients', [
            'product_id' => $product->id,
            'flower_id' => $flower->id,
            'stems_required' => 5,
        ]);
        $this->assertDatabaseMissing('occasion_product', ['occasion_id' => $secondOccasion->id]);
        $this->assertDatabaseHas('occasion_product', [
            'occasion_id' => $firstOccasion->id,
            'product_id' => Product::query()->where('name', 'like', 'Second Bouquet %')->value('id'),
        ]);

        $inactiveOccasion = $this->occasion('Memorial');
        $inactiveOccasion->update(['is_active' => false]);
        $secondProduct = Product::query()->where('name', 'like', 'Second Bouquet %')->firstOrFail();
        $this->put(route('admin.products.update', $secondProduct), [
            'name' => $secondProduct->name,
            'price' => $secondProduct->price,
            'is_active' => 1,
            'primary_color' => 'yellow',
            'occasion_ids_present' => 1,
            'occasion_ids' => [$inactiveOccasion->id],
        ])->assertSessionHasErrors('occasion_ids.0');
    }

    public function test_invalid_primary_and_secondary_colors_are_rejected(): void
    {
        $this->actingAs($this->admin());
        $flower = $this->flower();

        $this->post(route('admin.products.store'), [
            'name' => 'Invalid Colors '.Str::lower(Str::random(8)),
            'price' => '15.00',
            'is_active' => 1,
            'primary_color' => 'ultraviolet',
            'secondary_colors' => ['pink', 'pink'],
            'ingredients' => [['flower_id' => $flower->id, 'stems_required' => 1]],
        ])->assertSessionHasErrors([
            'primary_color',
            'secondary_colors.0',
            'secondary_colors.1',
        ]);

        $this->post(route('admin.products.store'), [
            'name' => 'Matching Colors '.Str::lower(Str::random(8)),
            'price' => '15.00',
            'is_active' => 1,
            'primary_color' => 'pink',
            'secondary_colors' => ['pink'],
            'ingredients' => [['flower_id' => $flower->id, 'stems_required' => 1]],
        ])->assertSessionHasErrors('secondary_colors.0');
    }

    public function test_occasion_routes_require_admin_authorization(): void
    {
        $this->get(route('admin.occasions.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())
            ->get(route('admin.occasions.index'))
            ->assertForbidden();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'is_admin' => true,
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }

    private function occasion(string $name): Occasion
    {
        return Occasion::create([
            'name' => $name.' '.Str::lower(Str::random(6)),
            'slug' => Str::slug($name.'-'.Str::lower(Str::random(6))),
            'is_active' => true,
        ]);
    }

    private function flower(): Flower
    {
        $suffix = Str::lower(Str::random(8));
        $category = Category::create([
            'name' => 'Test Category '.$suffix,
            'slug' => 'test-category-'.$suffix,
        ]);

        return Flower::create([
            'category_id' => $category->id,
            'name' => 'Test Flower '.$suffix,
            'price_per_stem' => 1.25,
            'stock' => 25,
            'is_active' => true,
        ]);
    }
}
