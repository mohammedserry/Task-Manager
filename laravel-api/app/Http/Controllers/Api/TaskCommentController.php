<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskComment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaskCommentController extends Controller
{
    public function index(Request $request, Task $task): JsonResponse
    {
        abort_if($task->tenant_id !== (int) $request->tenant_id, 403);

        $comments = $task->comments()
            ->with('user:id,name,avatar')
            ->orderBy('created_at', 'asc')
            ->paginate(20);

        return response()->json($comments);
    }

    public function store(Request $request, Task $task): JsonResponse
    {
        abort_if($task->tenant_id !== (int) $request->tenant_id, 403);

        $data = $request->validate(['content' => 'required|string|max:5000']);

        $comment = $task->comments()->create([
            'user_id' => Auth::id(),
            'content' => $data['content'],
        ]);

        return response()->json($comment->load('user'), 201);
    }

    public function update(Request $request, Task $task, TaskComment $comment): JsonResponse
    {
        abort_if($comment->user_id !== Auth::id(), 403);

        $data = $request->validate(['content' => 'required|string|max:5000']);
        $comment->update($data);

        return response()->json($comment);
    }

    public function destroy(Task $task, TaskComment $comment): JsonResponse
    {
        abort_if($comment->user_id !== Auth::id(), 403);

        $comment->delete();

        return response()->json(null, 204);
    }
}
