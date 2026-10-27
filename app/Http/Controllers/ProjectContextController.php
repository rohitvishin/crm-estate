<?php

namespace App\Http\Controllers;

use App\Support\CurrentProject;
use App\Support\SingleOrganization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectContextController extends Controller
{
    public function __construct(private readonly SingleOrganization $organization) {}

    public function update(Request $request, CurrentProject $currentProject): RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => [
                'required',
                'integer',
                Rule::exists('projects', 'id')->where('organization_id', $this->organization->id()),
            ],
            'return_to_project' => ['nullable', Rule::in(['show', 'edit'])],
        ]);
        $project = $currentProject->select((int) $validated['project_id']);

        if (($validated['return_to_project'] ?? null) === 'show') {
            return redirect()->route('projects.show', $project)->with('success', "{$project->name} selected.");
        }

        if (($validated['return_to_project'] ?? null) === 'edit' && $request->user()->hasPermission('projects.edit')) {
            return redirect()->route('projects.edit', $project)->with('success', "{$project->name} selected.");
        }

        return back()->with('success', "{$project->name} selected.");
    }
}
