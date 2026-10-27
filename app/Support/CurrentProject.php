<?php

namespace App\Support;

use App\Models\Project;
use Illuminate\Database\Eloquent\Collection;

class CurrentProject
{
    private const SESSION_KEY = 'current_project_id';

    public function __construct(private readonly SingleOrganization $organization) {}

    /**
     * @return Collection<int, Project>
     */
    public function projects(): Collection
    {
        return Project::query()
            ->where('organization_id', $this->organization->id())
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'status']);
    }

    public function current(): ?Project
    {
        $projects = $this->projects();
        $selectedId = session(self::SESSION_KEY);
        $selected = $selectedId ? $projects->firstWhere('id', (int) $selectedId) : null;

        if ($selected) {
            return $selected;
        }

        $selected = $projects->firstWhere('status', 'active')
            ?? $projects->firstWhere('status', 'under_construction')
            ?? $projects->first();

        if ($selected) {
            session([self::SESSION_KEY => $selected->id]);
        } else {
            session()->forget(self::SESSION_KEY);
        }

        return $selected;
    }

    public function select(int $projectId): Project
    {
        $project = Project::query()
            ->where('organization_id', $this->organization->id())
            ->findOrFail($projectId);

        session([self::SESSION_KEY => $project->id]);

        return $project;
    }
}
