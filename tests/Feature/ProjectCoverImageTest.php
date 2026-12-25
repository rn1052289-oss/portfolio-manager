<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class ProjectCoverImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_uploaded_image_is_stored_privately_and_shown_to_the_owner(): void
    {
        $project = $this->createProjectWithImage();

        Storage::disk('local')->assertExists($project->cover_image_path);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $url = route('projects.cover-image', $project);

        $this->get(route('projects.index'))->assertOk()->assertSee($url);
        $this->get(route('projects.show', $project))->assertOk()->assertSee($url);

        $this->get($url)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Cache-Control', 'no-cache, private');
    }

    public function test_image_is_not_shown_to_anyone_else(): void
    {
        $url = route('projects.cover-image', $this->createProjectWithImage());

        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();

        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));
    }

    public function test_missing_image_returns_not_found(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create();

        $this->actingAs($user)->get(route('projects.cover-image', $project))->assertNotFound();

        // 保存先のフォルダの外を指すパスは、ファイルがあっても返さない。
        Storage::disk('local')->put('private/other.txt', 'secret');

        foreach (['private/other.txt', 'projects/covers/../../private/other.txt'] as $path) {
            $project->update(['cover_image_path' => $path]);
            $this->get(route('projects.cover-image', $project))->assertNotFound();
        }
    }

    public function test_unchanged_image_is_not_sent_again_but_access_is_always_checked(): void
    {
        $url = route('projects.cover-image', $this->createProjectWithImage());
        $cached = ['If-None-Match' => $this->get($url)->headers->get('ETag')];

        $this->get($url, $cached)->assertStatus(304);

        $this->actingAs(User::factory()->create())->get($url, $cached)->assertForbidden();
    }

    public function test_replaced_image_is_sent_again_and_old_file_is_deleted(): void
    {
        $project = $this->createProjectWithImage();
        $url = route('projects.cover-image', $project);
        $cached = ['If-None-Match' => $this->get($url)->headers->get('ETag')];

        $this->put(route('projects.update', $project), $this->payload())->assertSessionHasNoErrors();

        $this->get($url, $cached)->assertOk();
        $this->assertSame([$project->refresh()->cover_image_path], Storage::disk('local')->allFiles());
    }

    public function test_image_file_is_deleted_with_the_project(): void
    {
        $project = $this->createProjectWithImage();

        $this->delete(route('projects.destroy', $project))->assertRedirect();

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    private function createProjectWithImage(): Project
    {
        $this->actingAs(User::factory()->create())
            ->post(route('projects.store'), $this->payload())
            ->assertSessionHasNoErrors();

        return Project::query()->sole();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'title' => 'コーポレートサイト制作',
            'client_name' => '株式会社サンプル',
            'status' => 'not_started',
            'priority' => Project::PRIORITY_MEDIUM,
            'cover_image' => UploadedFile::fake()->image('cover.png', 1200, 675),
        ];
    }
}
