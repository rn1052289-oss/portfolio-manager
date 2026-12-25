<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectStartDateTest extends TestCase
{
    use RefreshDatabase;

    public function test_start_date_can_be_changed(): void
    {
        $project = Project::factory()->create(['start_date' => '2026-08-01', 'deadline' => '2026-09-01']);

        $this->actingAs($project->user)
            ->put(route('projects.update', $project), [
                'title' => $project->title,
                'client_name' => $project->client_name,
                'status' => $project->status,
                'priority' => $project->priority,
                'start_date' => '2026-08-15',
                'deadline' => '2026-09-01',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-08-15', $project->refresh()->start_date->toDateString());
    }
}
