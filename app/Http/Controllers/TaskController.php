<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Project;
use App\Models\Task;

class TaskController extends Controller
{
    public function index(Project $project)
    {
        $this->authorize('view', $project);

        $tasks = $project->tasks()
            ->where('user_id', auth()->id())
            ->displayOrder()
            ->get();

        $totalTasks = $tasks->count();

        $completedTasks = $tasks
            ->where('status', Task::STATUS_COMPLETED)
            ->count();

        $remainingTasks = $totalTasks - $completedTasks;

        $progressRate = $totalTasks > 0
            ? (int) round(($completedTasks / $totalTasks) * 100)
            : 0;

        return view('tasks.index', compact(
            'project',
            'tasks',
            'totalTasks',
            'completedTasks',
            'remainingTasks',
            'progressRate',
        ));
    }

    public function create(Project $project)
    {
        $this->authorize('update', $project);

        return view('tasks.create', compact('project'));
    }

    public function store(StoreTaskRequest $request, Project $project)
    {
        $this->authorize('update', $project);

        $validated = $request->validated();

        $nextSortOrder = (int) $project->tasks()
            ->where('user_id', $request->user()->id)
            ->max('sort_order') + 1;

        $project->tasks()->create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'memo' => $validated['memo'] ?? null,
            'status' => $validated['status'],
            'priority' => $validated['priority'],
            'due_date' => $validated['due_date'] ?? null,
            'completed_at' => $validated['status'] === Task::STATUS_COMPLETED
                ? now()
                : null,
            'sort_order' => $nextSortOrder,
        ]);

        return redirect()
            ->route('projects.tasks.index', $project)
            ->with('success', 'タスクを登録しました。');
    }

    public function edit(Project $project, Task $task)
    {
        $this->authorize('view', $project);
        $this->authorize('update', $task);

        return view('tasks.edit', compact('project', 'task'));
    }

    public function update(UpdateTaskRequest $request, Project $project, Task $task)
    {
        $this->authorize('view', $project);
        $this->authorize('update', $task);

        $validated = $request->validated();

        if ($validated['status'] === 'completed') {
            if ($task->status !== 'completed' || $task->completed_at === null) {
                $task->completed_at = now();
            }
        } else {
            $task->completed_at = null;
        }

        $task->title = $validated['title'];
        $task->memo = $validated['memo'] ?? null;
        $task->status = $validated['status'];
        $task->priority = $validated['priority'];
        $task->due_date = $validated['due_date'] ?? null;

        $task->save();

        return redirect()
            ->route('projects.tasks.index', $project)
            ->with('success', 'タスクを更新しました。');
    }

    public function destroy(Project $project, Task $task)
    {
        $this->authorize('view', $project);
        $this->authorize('delete', $task);

        $task->delete();

        return redirect()
            ->route('projects.tasks.index', $project)
            ->with('success', 'タスクを削除しました。');
    }
}
