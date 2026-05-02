<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class WorkspaceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = (int) $request->tenant_id;
        $userId   = (int) Auth::id();

        $cacheKey = "workspaces:tenant:{$tenantId}:user:{$userId}";

        $workspaces = Cache::remember($cacheKey, 60, function () use ($tenantId, $userId) {
            return Workspace::where('tenant_id', $tenantId)
                ->whereHas('members', fn($q) => $q->where('user_id', $userId))
                ->orWhere(fn($q) => $q->where('tenant_id', $tenantId)->where('owner_id', $userId))
                ->with(['owner:id,name,email', 'members:id,name,email'])
                ->withCount('projects')
                ->get();
        });

        return response()->json($workspaces);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'color'       => 'nullable|string|size:7',
        ]);

        $userId = (int) Auth::id();

        $workspace = Workspace::create([
            ...$data,
            'tenant_id' => $request->tenant_id,
            'owner_id'  => $userId,
        ]);

        $workspace->members()->attach($userId, ['role' => 'owner']);

        Cache::forget("workspaces:tenant:{$request->tenant_id}:user:{$userId}");

        return response()->json($workspace->load('owner', 'members'), 201);
    }

    public function show(Request $request, Workspace $workspace): JsonResponse
    {
        $this->authorizeTenant($workspace, (int) $request->tenant_id);

        return response()->json($workspace->load(['owner', 'members', 'projects']));
    }

    public function update(Request $request, Workspace $workspace): JsonResponse
    {
        $this->authorizeTenant($workspace, (int) $request->tenant_id);

        /** @var User $user */
        $user = Auth::user();
        abort_if(
            $workspace->owner_id !== $user->id && !$user->hasRole('admin'),
            403,
            'Insufficient permissions'
        );

        $data = $request->validate([
            'name'        => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'color'       => 'nullable|string|size:7',
        ]);

        $workspace->update($data);
        Cache::forget("workspaces:tenant:{$request->tenant_id}:user:{$user->id}");

        return response()->json($workspace);
    }

    public function destroy(Request $request, Workspace $workspace): JsonResponse
    {
        $this->authorizeTenant($workspace, (int) $request->tenant_id);

        /** @var User $user */
        $user = Auth::user();
        abort_if(
            $workspace->owner_id !== $user->id && !$user->hasRole('admin'),
            403,
            'Insufficient permissions'
        );

        $workspace->delete();
        Cache::forget("workspaces:tenant:{$request->tenant_id}:user:{$user->id}");

        return response()->json(null, 204);
    }

    private function authorizeTenant(Workspace $workspace, int $tenantId): void
    {
        abort_if($workspace->tenant_id !== $tenantId, 403, 'Access denied');
    }
}
