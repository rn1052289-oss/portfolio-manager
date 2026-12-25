<?php

declare(strict_types=1);

namespace App\Services\Csv;

use App\Models\Project;
use App\Models\User;
use App\Services\ProjectSearchService;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ProjectCsvExport
{
    private const HEADER = [
        '案件ID', '案件コード', '案件名', 'クライアント名', '顧客名', 'カテゴリ', 'タグ', 'ステータス',
        '優先度', '予算', '開始日', '納期', 'タスク数', '案件説明', '登録日時', '更新日時',
    ];

    public function __construct(
        private readonly ProjectSearchService $projectSearchService,
    ) {}

    /**
     * 一覧と同じ条件で絞り込んだ案件を出力する。
     *
     * @param  array<string, mixed>  $filters
     */
    public function download(User $user, array $filters = []): StreamedResponse
    {
        $projects = $this->projectSearchService
            ->build($user, $filters)
            ->with(['customer', 'category', 'tags' => fn ($query) => $query->orderBy('name')])
            ->withCount('tasks')
            ->lazy(500);

        return CsvDownload::make(
            'projects_'.now()->format('Y-m-d').'.csv',
            self::HEADER,
            $projects->map($this->row(...)),
        );
    }

    /**
     * @return array<int, string|int|null>
     */
    private function row(Project $project): array
    {
        return [
            $project->id,
            $project->code(),
            $project->title,
            $project->client_name,
            $project->customer?->name ?? '未設定',
            $project->category?->name ?? '未分類',
            $project->tags->pluck('name')->implode(' / ') ?: '未設定',
            Project::STATUS_LABELS[$project->status] ?? $project->status,
            Project::PRIORITY_LABELS[$project->priority] ?? $project->priority,
            $project->budget,
            $project->start_date?->format('Y/m/d'),
            $project->deadline?->format('Y/m/d'),
            (int) $project->tasks_count,
            $project->description,
            $project->created_at?->format('Y/m/d H:i'),
            $project->updated_at?->format('Y/m/d H:i'),
        ];
    }
}
