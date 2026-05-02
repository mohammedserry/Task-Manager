<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Label;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LabelController extends Controller
{
    public function index(Request $request, Project $project): JsonResponse
    {
        abort_if($project->tenant_id !== (int) $request->tenant_id, 403);

        return response()->json($project->labels);
    }

    public function store(Request $request, Project $project): JsonResponse
    {
        abort_if($project->tenant_id !== (int) $request->tenant_id, 403);

        $data = $request->validate([
            'name'  => 'required|string|max:50',
            'color' => 'nullable|string|size:7',
        ]);

        $label = $project->labels()->create([
            ...$data,
            'tenant_id' => $request->tenant_id,
        ]);

        return response()->json($label, 201);
    }

    public function destroy(Request $request, Project $project, Label $label): JsonResponse
    {
        abort_if($label->project_id !== $project->id, 403);

        $label->delete();

        return response()->json(null, 204);
    }
}
