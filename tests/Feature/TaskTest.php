<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class TaskTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->project = Project::factory()->for($this->user)->create();
        $this->actingAs($this->user);
    }

    public function test_new_task_is_added_to_the_end_of_the_list(): void
    {
        $this->createTask(['sort_order' => 5]);

        $this->post(route('projects.tasks.store', $this->project), $this->validData(['title' => '見積書を作る']))
            ->assertRedirect(route('projects.tasks.index', $this->project));

        $task = Task::query()->where('title', '見積書を作る')->firstOrFail();

        $this->assertSame($this->user->id, $task->user_id);
        $this->assertSame($this->project->id, $task->project_id);
        $this->assertSame(6, $task->sort_order);
        $this->assertNull($task->completed_at);
    }

    public function test_owner_cannot_be_set_from_the_form(): void
    {
        $other = User::factory()->create();

        $this->post(route('projects.tasks.store', $this->project), $this->validData(['user_id' => $other->id]));

        $this->assertSame($this->user->id, Task::query()->sole()->user_id);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->post(route('projects.tasks.store', $this->project), [
            'title' => '',
            'status' => 'done',
            'priority' => 'urgent',
            'due_date' => '来週',
        ])->assertSessionHasErrors(['title', 'status', 'priority', 'due_date']);

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_completed_at_follows_the_status(): void
    {
        $task = $this->createTask();
        $url = route('projects.tasks.update', [$this->project, $task]);

        $this->travelTo('2030-07-10 10:00:00');
        $this->put($url, $this->validData(['status' => Task::STATUS_COMPLETED]));
        $this->assertSame('2030-07-10 10:00:00', $task->fresh()->completed_at->toDateTimeString());

        $this->travelTo('2030-07-11 10:00:00');
        $this->put($url, $this->validData(['status' => Task::STATUS_COMPLETED, 'title' => '名前だけ変更']));
        $this->assertSame('2030-07-10 10:00:00', $task->fresh()->completed_at->toDateTimeString());

        $this->put($url, $this->validData(['status' => Task::STATUS_IN_PROGRESS]));
        $this->assertNull($task->fresh()->completed_at);
    }

    public function test_task_can_be_deleted(): void
    {
        $task = $this->createTask();

        $this->delete(route('projects.tasks.destroy', [$this->project, $task]))
            ->assertRedirect(route('projects.tasks.index', $this->project));

        $this->assertModelMissing($task);
    }

    public function test_task_is_not_found_under_another_project(): void
    {
        $task = $this->createTask();
        $anotherProject = Project::factory()->for($this->user)->create();

        $this->get(route('projects.tasks.edit', [$anotherProject, $task]))->assertNotFound();
        $this->delete(route('projects.tasks.destroy', [$anotherProject, $task]))->assertNotFound();

        $this->assertModelExists($task);
    }

    public function test_list_shows_progress_in_display_order(): void
    {
        $this->createTask(['title' => '後', 'sort_order' => 2]);
        $this->createTask(['title' => '先', 'sort_order' => 1, 'status' => Task::STATUS_COMPLETED]);
        $this->createTask(['title' => '最後', 'sort_order' => 3]);

        $this->get(route('projects.tasks.index', $this->project))
            ->assertOk()
            ->assertSeeInOrder(['先', '後', '最後'])
            ->assertViewHas('progressRate', 33)
            ->assertViewHas('remainingTasks', 2);
    }

    public function test_tasks_can_be_reordered(): void
    {
        $first = $this->createTask(['sort_order' => 1]);
        $second = $this->createTask(['sort_order' => 2]);
        $third = $this->createTask(['sort_order' => 3]);

        $this->reorder([$third->id, $first->id, $second->id])->assertOk();

        $this->assertSame(
            [$third->id, $first->id, $second->id],
            $this->project->tasks()->displayOrder()->pluck('id')->all()
        );
    }

    public function test_reorder_is_rejected_unless_it_contains_exactly_the_projects_tasks(): void
    {
        $first = $this->createTask(['sort_order' => 1]);
        $second = $this->createTask(['sort_order' => 2]);
        $otherProjectTask = Task::factory()->forProject(Project::factory()->for($this->user)->create())->create();

        $invalidOrders = [
            '不足' => [$second->id],
            '重複' => [$second->id, $second->id],
            '別案件のタスク' => [$second->id, $first->id, $otherProjectTask->id],
            '空' => [],
        ];

        foreach ($invalidOrders as $reason => $taskIds) {
            $this->assertSame(422, $this->reorder($taskIds)->status(), $reason);
        }

        $this->assertSame([1, 2], [$first->fresh()->sort_order, $second->fresh()->sort_order]);
    }

    /**
     * @param  array<int, int>  $taskIds
     */
    private function reorder(array $taskIds): TestResponse
    {
        return $this->patchJson(route('projects.tasks.reorder', $this->project), ['task_ids' => $taskIds]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createTask(array $attributes = []): Task
    {
        return Task::factory()->forProject($this->project)->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return [
            'title' => 'デザイン案を作る',
            'memo' => null,
            'status' => Task::STATUS_NOT_STARTED,
            'priority' => Task::PRIORITY_MEDIUM,
            'due_date' => '2030-07-31',
            ...$overrides,
        ];
    }
}
