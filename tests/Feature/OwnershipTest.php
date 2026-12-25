<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class OwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        foreach (['dashboard', 'projects.index', 'customers.index', 'invoices.index', 'categories.index', 'tags.index', 'profile.show'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    public function test_user_cannot_touch_another_users_records(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->for($owner)->create();
        $task = Task::factory()->for($owner)->for($project)->create();
        $customer = Customer::factory()->for($owner)->create();
        $invoice = Invoice::factory()->for($owner)->create();
        $category = $owner->categories()->create(['name' => 'Web制作', 'color' => '#2563eb']);
        $tag = $owner->tags()->create(['name' => '急ぎ']);

        $this->actingAs(User::factory()->create());

        $forbidden = [
            ['get', route('projects.show', $project)],
            ['get', route('projects.edit', $project)],
            ['put', route('projects.update', $project)],
            ['delete', route('projects.destroy', $project)],
            ['get', route('projects.tasks.index', $project)],
            ['get', route('projects.tasks.export', $project)],
            ['post', route('projects.tasks.store', $project)],
            ['patch', route('projects.tasks.reorder', $project)],
            ['get', route('projects.tasks.edit', [$project, $task])],
            ['put', route('projects.tasks.update', [$project, $task])],
            ['delete', route('projects.tasks.destroy', [$project, $task])],
            ['get', route('customers.show', $customer)],
            ['put', route('customers.update', $customer)],
            ['delete', route('customers.destroy', $customer)],
            ['get', route('invoices.show', $invoice)],
            ['put', route('invoices.update', $invoice)],
            ['delete', route('invoices.destroy', $invoice)],
            ['get', route('categories.edit', $category)],
            ['put', route('categories.update', $category)],
            ['delete', route('categories.destroy', $category)],
            ['get', route('tags.edit', $tag)],
            ['put', route('tags.update', $tag)],
            ['delete', route('tags.destroy', $tag)],
        ];

        foreach ($forbidden as [$method, $url]) {
            $this->assertSame(403, $this->{$method}($url)->status(), "{$method} {$url}");
        }

        foreach ([$project, $task, $customer, $invoice, $category, $tag] as $model) {
            $this->assertModelExists($model);
        }
    }
}
