<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    // US03/US07 : le filtre d'appartenance est fait dans la requête SQL (whereHas), pas
    // après coup en mémoire — un projet auquel l'utilisateur n'a pas accès n'est jamais chargé.
    public function index(Request $request)
    {
        $projects = Project::query()
            ->whereHas('members', fn ($query) => $query->whereKey($request->user()->id))
            ->with('owner')
            ->withCount('tasks')
            ->get();

        return ProjectResource::collection($projects);
    }

    public function store(StoreProjectRequest $request)
    {
        $project = Project::create([
            ...$request->validated(),
            'owner_id' => $request->user()->id,
        ]);

        // Le responsable est membre par construction (cf. analyse/analysis-README.md §3).
        $project->members()->attach($request->user()->id, ['role' => 'manager']);

        return (new ProjectResource($project->load('owner')->loadCount('tasks')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Project $project)
    {
        $this->authorize('view', $project);

        return new ProjectResource($project->load('owner')->loadCount('tasks'));
    }

    public function update(UpdateProjectRequest $request, Project $project)
    {
        $project->update($request->validated());

        return new ProjectResource($project->load('owner')->loadCount('tasks'));
    }

    public function destroy(Project $project)
    {
        $this->authorize('delete', $project);

        // Soft delete (deleted_at) : suppression réversible, cf. hypothèse #3 de l'analyse.
        $project->delete();

        return response()->noContent();
    }
}
