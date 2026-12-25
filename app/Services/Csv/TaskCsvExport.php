<?php

declare(strict_types=1);

namespace App\Services\Csv;

use App\Models\Project;
use App\Models\Task;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class TaskCsvExport
{
    private const HEADER = [
        'タスクID', 'タスクコード', '案件ID', '案件コード', '案件名', 'クライアント名', 'タスク名', 'ステータス',
        '優先度', '期限', '完了日時', '表示順', 'メモ', '登録日時', '更新日時',
    ];

    public function download(Project $project): StreamedResponse
    {
        $tasks = $project->tasks()->displayOrder()->lazy(500);

        return CsvDownload::make(
            sprintf('project_%d_tasks_%s.csv', $project->id, now()->format('Y-m-d')),
            self::HEADER,
            $tasks->map(fn (Task $task): array => $this->row($project, $task)),
        );
    }

    /**
     * @return array<int, string|int|null>
     */
    private function row(Project $project, Task $task): array
    {
        return [
            $task->id,
            sprintf('TSK-%04d', $task->id),
            $project->id,
            $project->code(),
            $project->title,
            $project->client_name,
            $task->title,
            Task::STATUS_LABELS[$task->status] ?? $task->status,
            Task::PRIORITY_LABELS[$task->priority] ?? $task->priority,
            $task->due_date?->format('Y/m/d'),
            $task->completed_at?->format('Y/m/d H:i'),
            (int) $task->sort_order,
            $task->memo,
            $task->created_at?->format('Y/m/d H:i'),
            $task->updated_at?->format('Y/m/d H:i'),
        ];
    }
}
