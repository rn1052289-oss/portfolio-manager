<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class RemovedPaymentRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_page_has_no_payment_action(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($project->user)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertDontSee('決済する');
    }

    public function test_only_the_stripe_webhook_is_exposed_as_api(): void
    {
        $apiUris = collect(Route::getRoutes()->getRoutes())
            ->map->uri()
            ->filter(fn (string $uri): bool => str_starts_with($uri, 'api/'))
            ->values()
            ->all();

        $this->assertSame(['api/webhooks/stripe'], $apiUris);
    }
}
