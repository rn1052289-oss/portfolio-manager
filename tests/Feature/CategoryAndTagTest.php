<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CategoryAndTagTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_can_be_created_updated_and_deleted(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('categories.store'), ['name' => 'Web制作', 'description' => 'サイト制作全般'])
            ->assertRedirect(route('categories.index'));
        $category = $user->categories()->sole();

        $this->put(route('categories.update', $category), ['name' => 'サイト制作']);
        $this->assertSame('サイト制作', $category->fresh()->name);

        $project = Project::factory()->for($user)->create(['category_id' => $category->id]);
        $this->delete(route('categories.destroy', $category));

        $this->assertModelMissing($category);
        $this->assertNull($project->fresh()->category_id);
    }

    public function test_tag_can_be_created_updated_and_deleted(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('tags.store'), ['name' => '急ぎ'])->assertRedirect(route('tags.index'));
        $tag = $user->tags()->sole();

        $this->put(route('tags.update', $tag), ['name' => '至急']);
        $this->assertSame('至急', $tag->fresh()->name);

        $project = Project::factory()->for($user)->create();
        $project->tags()->attach($tag);
        $this->delete(route('tags.destroy', $tag));

        $this->assertModelMissing($tag);
        $this->assertModelExists($project);
    }

    public function test_names_must_be_unique_per_user(): void
    {
        $user = User::factory()->create();
        $user->categories()->create(['name' => 'Web制作', 'color' => '#2563eb']);
        $user->tags()->create(['name' => '急ぎ']);

        $this->actingAs($user);
        $this->post(route('categories.store'), ['name' => 'Web制作'])->assertSessionHasErrors('name');
        $this->post(route('tags.store'), ['name' => '急ぎ'])->assertSessionHasErrors('name');

        $this->actingAs(User::factory()->create());
        $this->post(route('categories.store'), ['name' => 'Web制作'])->assertSessionHasNoErrors();
        $this->post(route('tags.store'), ['name' => '急ぎ'])->assertSessionHasNoErrors();
    }
}
