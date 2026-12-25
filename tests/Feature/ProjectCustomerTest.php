<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectCustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_form_lists_only_own_customers(): void
    {
        $user = User::factory()->create();
        Customer::factory()->for($user)->create(['name' => '自分の顧客']);
        Customer::factory()->create(['name' => '他人の顧客']);

        $this->actingAs($user)
            ->get(route('projects.create'))
            ->assertOk()
            ->assertSee('自分の顧客')
            ->assertDontSee('他人の顧客');
    }

    public function test_project_is_linked_to_customer_and_uses_its_name(): void
    {
        $customer = Customer::factory()->create(['name' => '株式会社あおば']);

        $this->actingAs($customer->user)
            ->post(route('projects.store'), $this->payload(['customer_id' => $customer->id]))
            ->assertRedirect(route('projects.index'));

        $project = Project::query()->sole();

        $this->assertSame($customer->id, $project->customer_id);
        $this->assertSame('株式会社あおば', $project->client_name);

        $this->get(route('projects.show', $project))
            ->assertSee(route('customers.show', $customer));
    }

    public function test_customer_can_be_changed_and_removed(): void
    {
        $user = User::factory()->create();
        [$before, $after] = Customer::factory()->count(2)->for($user)->create();
        $project = Project::factory()->for($user)->create(['customer_id' => $before->id]);

        $this->actingAs($user)
            ->put(route('projects.update', $project), $this->payload(['customer_id' => $after->id]))
            ->assertSessionHasNoErrors();

        $this->assertSame($after->id, $project->refresh()->customer_id);

        $this->put(route('projects.update', $project), $this->payload(['customer_id' => '', 'client_name' => '個人']))
            ->assertSessionHasNoErrors();

        $project->refresh();
        $this->assertNull($project->customer_id);
        $this->assertSame('個人', $project->client_name);
    }

    public function test_other_users_customer_is_rejected(): void
    {
        $otherCustomer = Customer::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('projects.store'), $this->payload(['customer_id' => $otherCustomer->id]))
            ->assertSessionHasErrors('customer_id');

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_customer_or_client_name_is_required(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('projects.store'), $this->payload())
            ->assertSessionHasErrors('client_name');
    }

    public function test_budget_over_the_limit_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('projects.store'), $this->payload(['client_name' => '個人', 'budget' => 4_000_000_001]))
            ->assertSessionHasErrors('budget');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'サイト制作',
            'status' => 'in_progress',
            'priority' => 'medium',
            ...$overrides,
        ];
    }
}
