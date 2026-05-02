<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenantId    = (int) $request->tenant_id;
        $workspaceId = $request->query('workspace_id');

        $projects = Project::where('tenant_id', $tenantId)
            ->when($workspaceId, fn($q) => $q->where('workspace_id', $workspaceId))
            ->when($request->query('status'), fn($q, $v) => $q->where('status', $v))
            ->with(['owner:id,name,email', 'workspace:id,name'])
            ->withCount('tasks')
            ->orderBy('created_at', 'desc')
            ->paginate((int) $request->query('per_page', 15));

        return response()->json($projects);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'workspace_id' => 'required|exists:workspaces,id',
            'name'         => 'required|string|max:255',
            'description'  => 'nullable|string',
            'status'       => 'nullable|in:active,archived,completed',
            'color'        => 'nullable|string|size:7',
            'start_date'   => 'nullable|date',
            'due_date'     => 'nullable|date|after_or_equal:start_date',
        ]);

        $project = Project::create([
            ...$data,
            'tenant_id' => $request->tenant_id,
            'owner_id'  => Auth::id(),
        ]);

        $project->members()->attach(Auth::id(), ['role' => 'owner']);

        return response()->json($project->load('owner', 'workspace'), 201);
    }

    public function show(Request $request, Project $project): JsonResponse
    {
        abort_if($project->tenant_id !== (int) $request->tenant_id, 403);

        return response()->json($project->load(['owner', 'workspace', 'members', 'labels']));
    }

    public function update(Request $request, Project $project): JsonResponse
    {
        abort_if($project->tenant_id !== (int) $request->tenant_id, 403);

        $data = $request->validate([
            'name'        => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'status'      => 'nullable|in:active,archived,completed',
            'color'       => 'nullable|string|size:7',
            'start_date'  => 'nullable|date',
            'due_date'    => 'nullable|date',
        ]);

        $project->update($data);

        return response()->json($project);
    }

    public function destroy(Request $request, Project $project): JsonResponse
    {
        abort_if($project->tenant_id !== (int) $request->tenant_id, 403);

        $project->delete();

        return response()->json(null, 204);
    }
}
