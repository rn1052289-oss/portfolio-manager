<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $today = today();

        $totalProjectsCount = $user
            ->projects()
            ->count();

        $inProgressProjectsCount = $user
            ->projects()
            ->where('status', 'in_progress')
            ->count();

        $inProgressProjectsRate = $totalProjectsCount > 0
            ? (int) round(
                ($inProgressProjectsCount / $totalProjectsCount) * 100
            )
            : 0;

        $currentMonthProjectsCount = $user
            ->projects()
            ->whereBetween('created_at', [
                $today->copy()->startOfMonth()->startOfDay(),
                $today->copy()->endOfMonth()->endOfDay(),
            ])
            ->count();

        $currentMonthStart = $today
            ->copy()
            ->startOfMonth()
            ->toDateString();

        $currentMonthEnd = $today
            ->copy()
            ->endOfMonth()
            ->toDateString();

        $previousMonthStart = $today
            ->copy()
            ->subMonthNoOverflow()
            ->startOfMonth()
            ->toDateString();

        $previousMonthEnd = $today
            ->copy()
            ->subMonthNoOverflow()
            ->endOfMonth()
            ->toDateString();

        $currentMonthExpectedRevenue = $user
            ->projects()
            ->whereBetween('deadline', [
                $currentMonthStart,
                $currentMonthEnd,
            ])
            ->where('status', '!=', 'paused')
            ->sum('budget');

        $previousMonthExpectedRevenue = $user
            ->projects()
            ->whereBetween('deadline', [
                $previousMonthStart,
                $previousMonthEnd,
            ])
            ->where('status', '!=', 'paused')
            ->sum('budget');

        $revenueComparisonRate = match (true) {
            $previousMonthExpectedRevenue > 0 => round(
                (
                    ($currentMonthExpectedRevenue - $previousMonthExpectedRevenue)
                    / $previousMonthExpectedRevenue
                ) * 100,
                1
            ),

            $previousMonthExpectedRevenue == 0
            && $currentMonthExpectedRevenue == 0 => 0,

            default => null,
        };

        $incompleteTasksCount = $user
            ->tasks()
            ->where('status', '!=', Task::STATUS_COMPLETED)
            ->count();

        $todayDueTasksCount = $user
            ->tasks()
            ->where('status', '!=', Task::STATUS_COMPLETED)
            ->whereDate('due_date', $today->toDateString())
            ->count();

        $todayDueTasks = $user
            ->tasks()
            ->with([
                'project:id,title',
            ])
            ->where('status', '!=', Task::STATUS_COMPLETED)
            ->whereDate('due_date', $today->toDateString())
            ->orderByRaw(
                '
                    CASE priority
                        WHEN ? THEN 1
                        WHEN ? THEN 2
                        WHEN ? THEN 3
                        ELSE 4
                    END
                ',
                [
                    Task::PRIORITY_HIGH,
                    Task::PRIORITY_MEDIUM,
                    Task::PRIORITY_LOW,
                ]
            )
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->get();

        $progressProjects = $user
            ->projects()
            ->withCount([
                'tasks',
                'tasks as completed_tasks_count' => fn ($query) => $query
                    ->where('status', Task::STATUS_COMPLETED),
            ])
            ->latest('updated_at')
            ->limit(3)
            ->get()
            ->each(function ($project): void {
                $tasksCount = (int) $project->tasks_count;
                $completedTasksCount = (int) $project->completed_tasks_count;

                $taskProgressRate = $tasksCount > 0
                    ? (int) round(
                        ($completedTasksCount / $tasksCount) * 100
                    )
                    : 0;

                $project->setAttribute(
                    'task_progress_rate',
                    min(100, $taskProgressRate)
                );
            });

        return view('dashboard', compact(
            'totalProjectsCount',
            'inProgressProjectsCount',
            'inProgressProjectsRate',
            'currentMonthProjectsCount',
            'currentMonthExpectedRevenue',
            'revenueComparisonRate',
            'incompleteTasksCount',
            'todayDueTasksCount',
            'todayDueTasks',
            'progressProjects'
        ));
    }
}
