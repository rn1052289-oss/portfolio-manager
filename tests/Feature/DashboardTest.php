<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2030-07-15 09:00:00');
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_dashboard_opens_without_any_data(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('totalProjectsCount', 0)
            ->assertViewHas('currentMonthExpectedRevenue', 0)
            ->assertViewHas('incompleteTasksCount', 0);
    }

    public function test_expected_revenue_counts_projects_due_this_month_except_paused(): void
    {
        $this->createProject(['deadline' => '2030-07-01', 'budget' => 100_000]);
        $this->createProject(['deadline' => '2030-07-31', 'budget' => 200_000]);
        $this->createProject(['deadline' => '2030-07-20', 'budget' => 900_000, 'status' => 'paused']);
        $this->createProject(['deadline' => '2030-08-01', 'budget' => 900_000]);
        $this->createProject(['deadline' => '2030-06-30', 'budget' => 200_000]);
        Project::factory()->create(['deadline' => '2030-07-20', 'budget' => 900_000]);

        $response = $this->get(route('dashboard'));

        $this->assertSame(300_000, (int) $response->viewData('currentMonthExpectedRevenue'));
        $this->assertSame(50.0, (float) $response->viewData('revenueComparisonRate'));
    }

    public function test_comparison_is_hidden_when_last_month_has_no_revenue(): void
    {
        $this->createProject(['deadline' => '2030-07-20', 'budget' => 100_000]);

        $this->get(route('dashboard'))
            ->assertViewHas('revenueComparisonRate', null)
            ->assertDontSee('先月比');
    }

    public function test_todays_tasks_are_listed_by_priority(): void
    {
        $project = $this->createProject();
        $today = Task::factory()->forProject($project)->dueOn('2030-07-15');

        $today->lowPriority()->create(['title' => '優先度 低']);
        $today->highPriority()->create(['title' => '優先度 高']);
        $today->mediumPriority()->create(['title' => '優先度 中']);
        $today->completed()->create(['title' => '完了済み']);
        Task::factory()->forProject($project)->dueOn('2030-07-16')->create(['title' => '明日の分']);
        Task::factory()->dueOn('2030-07-15')->create(['title' => '他人の分']);

        $response = $this->get(route('dashboard'));

        $this->assertSame(
            ['優先度 高', '優先度 中', '優先度 低'],
            $response->viewData('todayDueTasks')->pluck('title')->all()
        );
        $response->assertViewHas('todayDueTasksCount', 3)->assertViewHas('incompleteTasksCount', 4);
    }

    public function test_progress_is_calculated_from_completed_tasks(): void
    {
        $project = $this->createProject();
        Task::factory()->forProject($project)->completed()->create();
        Task::factory()->forProject($project)->count(2)->create();

        $progressProject = $this->get(route('dashboard'))->viewData('progressProjects')->sole();

        $this->assertSame(33, $progressProject->task_progress_rate);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createProject(array $attributes = []): Project
    {
        return Project::factory()->for($this->user)->create($attributes);
    }
}
