@extends('layouts.app')

@section('title', 'ダッシュボード | ClientWork Manager')

@section('page-title', 'ダッシュボード')

@section('page-description', '案件の進行状況と、今日が期限のタスクを確認できます。')

@section('page-actions')
    <a href="{{ route('projects.create') }}" class="c-button c-button--primary">
        新規案件を追加
    </a>
@endsection

@section('content')
    <div class="dashboard">
        <dl class="dashboard-summary" aria-label="案件サマリー">
            <div class="dashboard-summary__item dashboard-summary__item--main">
                <dt>今月の売上見込み</dt>
                <dd>¥{{ number_format($currentMonthExpectedRevenue) }}</dd>
                <dd class="dashboard-summary__note">
                    今月が納期の案件の予算合計
                    @if ($revenueComparisonRate !== null)
                        ／先月比 {{ $revenueComparisonRate > 0 ? '+' : '' }}{{ number_format($revenueComparisonRate, 1) }}%
                    @endif
                </dd>
            </div>

            <div class="dashboard-summary__item">
                <dt>進行中の案件</dt>
                <dd>{{ number_format($inProgressProjectsCount) }}<span>／全{{ number_format($totalProjectsCount) }}件</span></dd>
            </div>

            <div class="dashboard-summary__item">
                <dt>未完了のタスク</dt>
                <dd>{{ number_format($incompleteTasksCount) }}<span>件</span></dd>
            </div>
        </dl>

        <div class="dashboard-grid">
            <section class="dashboard-panel dashboard-panel--today">
                <div class="dashboard-panel__head">
                    <h2 class="dashboard-panel__title">今日が期限のタスク</h2>
                    <span class="dashboard-panel__count">{{ number_format($todayDueTasksCount) }}件</span>
                </div>

                @forelse ($todayDueTasks as $task)
                    <a href="{{ route('projects.tasks.edit', [$task->project, $task]) }}" class="dashboard-task">
                        <span class="dashboard-task__title">{{ $task->title }}</span>
                        <span class="dashboard-task__project">{{ $task->project->title }}</span>
                        <span class="dashboard-task__meta">
                            <span class="dashboard-task__priority dashboard-task__priority--{{ $task->priority }}">
                                優先度 {{ \App\Models\Task::PRIORITY_LABELS[$task->priority] ?? '未設定' }}
                            </span>
                            {{ \App\Models\Task::STATUS_LABELS[$task->status] ?? $task->status }}
                        </span>
                    </a>
                @empty
                    <p class="dashboard-empty">今日が期限のタスクはありません。</p>
                @endforelse
            </section>

            <section class="dashboard-panel">
                <div class="dashboard-panel__head">
                    <h2 class="dashboard-panel__title">最近更新した案件</h2>
                    <a href="{{ route('projects.index') }}" class="dashboard-panel__link">案件一覧</a>
                </div>

                @forelse ($progressProjects as $project)
                    <article class="dashboard-project">
                        <div class="dashboard-project__head">
                            <div class="dashboard-project__identity">
                                <h3 class="dashboard-project__title">
                                    <a href="{{ route('projects.show', $project) }}">{{ $project->title }}</a>
                                </h3>
                                <p class="dashboard-project__client">{{ $project->client_name }}</p>
                            </div>

                            <span class="status-badge status-badge--{{ $project->status }}">
                                {{ \App\Models\Project::STATUS_LABELS[$project->status] ?? '未設定' }}
                            </span>
                        </div>

                        <div class="dashboard-progress">
                            <div class="dashboard-progress__bar" role="progressbar"
                                aria-label="{{ $project->title }}のタスク進捗率" aria-valuemin="0" aria-valuemax="100"
                                aria-valuenow="{{ $project->task_progress_rate }}">
                                <span class="dashboard-progress__fill"
                                    style="--progress: {{ $project->task_progress_rate }}%;"></span>
                            </div>

                            <span class="dashboard-progress__text">{{ $project->task_progress_rate }}%</span>
                        </div>

                        <div class="dashboard-project__foot">
                            <p class="dashboard-project__meta">
                                @if ($project->deadline)
                                    <span>納期 {{ $project->deadline->format('Y/m/d') }}</span>
                                @endif
                                <span>
                                    @if ($project->tasks_count > 0)
                                        タスク {{ $project->completed_tasks_count }}/{{ $project->tasks_count }} 完了
                                    @else
                                        タスク未登録
                                    @endif
                                </span>
                            </p>

                            <a href="{{ route('projects.tasks.index', $project) }}" class="dashboard-panel__link">
                                タスクを見る
                            </a>
                        </div>
                    </article>
                @empty
                    <p class="dashboard-empty">
                        案件がまだありません。
                        <a href="{{ route('projects.create') }}">最初の案件を登録する</a>
                    </p>
                @endforelse
            </section>
        </div>
    </div>
@endsection
