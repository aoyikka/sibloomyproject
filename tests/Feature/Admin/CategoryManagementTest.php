<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Flower;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_create_search_update_and_delete_a_category(): void
    {
        $this->actingAs($this->admin());
        $suffix = Str::lower(Str::random(10));
        $name = 'Test Category '.$suffix;
        $slug = 'test-category-'.$suffix;

        $this->post(route('admin.categories.store'), [
            'name' => $name,
            'description' => 'A category used in a feature test.',
        ])->assertRedirect(route('admin.categories.index'));

        $category = Category::query()->where('slug', $slug)->firstOrFail();
        $this->assertSame($name, $category->name);

        $this->get(route('admin.categories.index', ['search' => $name]))
            ->assertOk()
            ->assertSee($name)
            ->assertSee($slug);

        $updatedName = 'Updated Category '.$suffix;
        $updatedSlug = 'updated-category-'.$suffix;

        $this->put(route('admin.categories.update', $category), [
            'name' => $updatedName,
            'slug' => $updatedSlug,
            'description' => 'Updated description.',
        ])->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => $updatedName,
            'slug' => $updatedSlug,
            'description' => 'Updated description.',
        ]);

        $this->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_name_and_slug_must_be_unique(): void
    {
        $this->actingAs($this->admin());
        $suffix = Str::lower(Str::random(10));
        $category = Category::create([
            'name' => 'Unique Category '.$suffix,
            'slug' => 'unique-category-'.$suffix,
        ]);

        $this->post(route('admin.categories.store'), [
            'name' => $category->name,
            'slug' => 'different-slug-'.$suffix,
        ])->assertSessionHasErrors('name');

        $this->post(route('admin.categories.store'), [
            'name' => 'Different Category '.$suffix,
            'slug' => $category->slug,
        ])->assertSessionHasErrors('slug');

        $this->put(route('admin.categories.update', $category), [
            'name' => $category->name,
            'slug' => $category->slug,
        ])->assertRedirect(route('admin.categories.index'));
    }

    public function test_category_with_assigned_flowers_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin());
        $suffix = Str::lower(Str::random(10));
        $category = Category::create([
            'name' => 'Assigned Category '.$suffix,
            'slug' => 'assigned-category-'.$suffix,
        ]);
        Flower::create([
            'category_id' => $category->id,
            'name' => 'Test Flower '.$suffix,
            'price_per_stem' => 1.25,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_category_routes_require_admin_authorization(): void
    {
        $this->get(route('admin.categories.index'))
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.categories.index'))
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
}
