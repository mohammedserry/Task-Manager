<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class TaskController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenantId  = (int) $request->tenant_id;
        $projectId = $request->query('project_id');

        $tasks = Task::forTenant($tenantId)
            ->when($projectId, fn($q) => $q->where('project_id', $projectId))
            ->filter($request->only(['status', 'priority', 'assignee_id', 'due_date_from', 'due_date_to', 'search']))
            ->with(['assignee:id,name,email,avatar', 'creator:id,name', 'labels'])
            ->withCount('comments', 'subtasks')
            ->orderBy('position')
            ->orderBy('created_at', 'desc')
            ->paginate((int) $request->query('per_page', 20));

        return response()->json($tasks);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'project_id'      => 'required|exists:projects,id',
            'title'           => 'required|string|max:500',
            'description'     => 'nullable|string',
            'status'          => 'nullable|in:todo,in_progress,review,done',
            'priority'        => 'nullable|in:low,medium,high,urgent',
            'assignee_id'     => 'nullable|exists:users,id',
            'parent_id'       => 'nullable|exists:tasks,id',
            'due_date'        => 'nullable|date',
            'estimated_hours' => 'nullable|integer|min:0',
            'label_ids'       => 'nullable|array',
            'label_ids.*'     => 'exists:labels,id',
        ]);

        $task = Task::create([
            ...$data,
            'tenant_id'  => $request->tenant_id,
            'creator_id' => Auth::id(),
        ]);

        if (!empty($data['label_ids'])) {
            $task->labels()->sync($data['label_ids']);
        }

        $this->notifyNodeService('task.created', $task->load('assignee', 'creator'));

        return response()->json($task->load(['assignee', 'creator', 'labels']), 201);
    }

    public function show(Request $request, Task $task): JsonResponse
    {
        abort_if($task->tenant_id !== (int) $request->tenant_id, 403);

        return response()->json(
            $task->load(['assignee', 'creator', 'labels', 'comments.user', 'subtasks', 'project:id,name'])
        );
    }

    public function update(Request $request, Task $task): JsonResponse
    {
        abort_if($task->tenant_id !== (int) $request->tenant_id, 403);

        $data = $request->validate([
            'title'           => 'sometimes|string|max:500',
            'description'     => 'nullable|string',
            'status'          => 'nullable|in:todo,in_progress,review,done',
            'priority'        => 'nullable|in:low,medium,high,urgent',
            'assignee_id'     => 'nullable|exists:users,id',
            'due_date'        => 'nullable|date',
            'position'        => 'nullable|integer',
            'estimated_hours' => 'nullable|integer|min:0',
            'actual_hours'    => 'nullable|integer|min:0',
            'label_ids'       => 'nullable|array',
            'label_ids.*'     => 'exists:labels,id',
        ]);

        if (isset($data['status']) && $data['status'] === 'done' && $task->status !== 'done') {
            $data['completed_at'] = now();
        }

        $task->update($data);

        if (array_key_exists('label_ids', $data)) {
            $task->labels()->sync($data['label_ids'] ?? []);
        }

        Cache::forget("task:{$task->id}");
        $this->notifyNodeService('task.updated', $task->load('assignee'));

        return response()->json($task->load(['assignee', 'labels']));
    }

    public function destroy(Request $request, Task $task): JsonResponse
    {
        abort_if($task->tenant_id !== (int) $request->tenant_id, 403);

        $task->delete();
        $this->notifyNodeService('task.deleted', ['id' => $task->id, 'project_id' => $task->project_id]);

        return response()->json(null, 204);
    }

    private function notifyNodeService(string $event, mixed $data): void
    {
        try {
            Http::timeout(2)->post(config('services.node.url') . '/internal/events', [
                'event' => $event,
                'data'  => $data,
            ]);
        } catch (\Throwable) {
            // Non-blocking — don't fail the request if Node is down
        }
    }
}
