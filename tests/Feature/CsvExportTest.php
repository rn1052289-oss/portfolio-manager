<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CsvExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_are_exported_without_altering_phone_or_postal_code(): void
    {
        $user = User::factory()->create();
        Customer::factory()->for($user)->create([
            'name' => '=HYPERLINK("x")',
            'phone' => '03-1234-5678',
            'postal_code' => '100-0001',
        ]);
        Customer::factory()->create(['name' => '他人の顧客']);

        $rows = $this->export($user, route('customers.export'));

        $this->assertCount(2, $rows);
        $this->assertSame('\'=HYPERLINK("x")', $rows[1]['顧客名']);
        $this->assertSame('03-1234-5678', $rows[1]['電話番号']);
        $this->assertSame('100-0001', $rows[1]['郵便番号']);
    }

    public function test_projects_are_exported_with_the_same_filters_as_the_list(): void
    {
        $user = User::factory()->create();
        $target = Project::factory()->for($user)->create(['title' => '対象', 'status' => 'completed', 'budget' => 120_000]);
        Project::factory()->for($user)->create(['title' => '対象外', 'status' => 'in_progress']);

        $rows = $this->export($user, route('projects.export', ['status' => 'completed']));

        $this->assertCount(2, $rows);
        $this->assertSame($target->code(), $rows[1]['案件コード']);
        $this->assertSame('完了', $rows[1]['ステータス']);
        $this->assertSame('120000', $rows[1]['予算']);
    }

    public function test_tasks_are_exported_in_display_order(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->for($user)->create();
        Task::factory()->for($user)->for($project)->create(['title' => '後', 'sort_order' => 2]);
        Task::factory()->for($user)->for($project)->create(['title' => '先', 'sort_order' => 1, 'memo' => "1行目\n2行目"]);

        $rows = $this->export($user, route('projects.tasks.export', $project));

        $this->assertSame(['先', '後'], [$rows[1]['タスク名'], $rows[2]['タスク名']]);
        $this->assertSame("1行目\n2行目", $rows[1]['メモ']);
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function export(User $user, string $url): array
    {
        $content = $this->actingAs($user)->get($url)->assertOk()->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

        $stream = fopen('php://memory', 'r+');
        fwrite($stream, substr($content, 3));
        rewind($stream);

        $header = fgetcsv($stream, escape: '');
        $rows = [$header];

        while (($row = fgetcsv($stream, escape: '')) !== false) {
            $rows[] = array_combine($header, $row);
        }

        return $rows;
    }
}
