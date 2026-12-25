<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_keyword_matches_title_or_client_name_of_own_projects_only(): void
    {
        $this->createProject('青山カフェのサイト制作', ['client_name' => '株式会社A']);
        $this->createProject('ロゴ制作', ['client_name' => '青山工務店']);
        $this->createProject('名刺デザイン', ['client_name' => '株式会社B']);
        Project::factory()->create(['title' => '青山の他人の案件']);

        $this->assertSearch(['ロゴ制作', '青山カフェのサイト制作'], ['keyword' => ' 青山 ']);
    }

    public function test_filters_can_be_combined(): void
    {
        $category = $this->user->categories()->create(['name' => 'Web制作', 'color' => '#2563eb']);
        $tag = $this->user->tags()->create(['name' => '急ぎ']);

        $match = $this->createProject('一致', ['category_id' => $category->id, 'status' => 'in_progress']);
        $match->tags()->attach($tag);
        $this->createProject('タグなし', ['category_id' => $category->id, 'status' => 'in_progress']);
        $this->createProject('状態違い', ['category_id' => $category->id, 'status' => 'completed'])->tags()->attach($tag);

        $this->assertSearch(['一致'], [
            'category_id' => $category->id,
            'tag_id' => $tag->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_another_users_category_or_tag_returns_nothing(): void
    {
        $other = User::factory()->create();
        $category = $other->categories()->create(['name' => '他人の分類', 'color' => '#2563eb']);
        $tag = $other->tags()->create(['name' => '他人のタグ']);
        $this->createProject('自分の案件');

        $this->assertSearch([], ['category_id' => $category->id]);
        $this->assertSearch([], ['tag_id' => $tag->id]);
        $this->assertSearch([], ['category_id' => 'abc']);
    }

    public function test_unknown_status_and_sort_are_ignored(): void
    {
        $this->createProject('古い');
        $this->createProject('新しい');

        $this->assertSearch(['新しい', '古い'], ['status' => 'deleted', 'sort' => 'id; drop table projects']);
    }

    public function test_projects_can_be_sorted_with_empty_values_last(): void
    {
        $this->createProject('空欄', ['budget' => null, 'deadline' => null]);
        $this->createProject('大', ['budget' => 300_000, 'deadline' => '2030-03-01']);
        $this->createProject('小', ['budget' => 100_000, 'deadline' => '2030-01-01']);

        $this->assertSearch(['小', '大', '空欄'], ['sort' => 'budget_asc']);
        $this->assertSearch(['大', '小', '空欄'], ['sort' => 'budget_desc']);
        $this->assertSearch(['小', '大', '空欄'], ['sort' => 'deadline_asc']);
        $this->assertSearch(['大', '小', '空欄'], ['sort' => 'deadline_desc']);
        $this->assertSearch(['空欄', '大', '小'], ['sort' => 'oldest']);
    }

    public function test_filters_are_kept_when_moving_to_the_next_page(): void
    {
        Project::factory()->for($this->user)->count(30)->create(['status' => 'in_progress']);

        $projects = $this->get(route('projects.index', ['status' => 'in_progress']))->viewData('projects');

        $this->assertTrue($projects->hasMorePages());
        $this->assertStringContainsString('status=in_progress', $projects->nextPageUrl());
    }

    /**
     * @param  array<int, string>  $expectedTitles
     * @param  array<string, mixed>  $filters
     */
    private function assertSearch(array $expectedTitles, array $filters): void
    {
        $projects = $this->get(route('projects.index', $filters))->assertOk()->viewData('projects');

        $this->assertSame($expectedTitles, $projects->pluck('title')->all());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createProject(string $title, array $attributes = []): Project
    {
        return Project::factory()->for($this->user)->create(['title' => $title, ...$attributes]);
    }
}
