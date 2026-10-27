<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveFloorRequest;
use App\Http\Requests\SaveProjectRequest;
use App\Http\Requests\SaveTowerRequest;
use App\Http\Requests\SaveUnitTypeRequest;
use App\Http\Requests\StoreProjectDocumentRequest;
use App\Models\Floor;
use App\Models\Project;
use App\Models\Tower;
use App\Support\CurrentProject;
use App\Support\SingleOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class ProjectManagementController extends Controller
{
    private const PROJECT_STATUSES = [
        'planning', 'active', 'under_construction', 'completed', 'on_hold', 'inactive',
    ];

    private const UNIT_STATUSES = ['available', 'reserved', 'booked', 'on_hold', 'cancelled', 'released'];

    public function __construct(
        private readonly SingleOrganization $organization,
        private readonly CurrentProject $currentProject,
    ) {}

    public function index(Request $request)
    {
        $organizationId = $this->organization->id();
        $query = $this->addProjectCounts(Project::query()->where('organization_id', $organizationId), $organizationId);
        $search = trim((string) $request->query('search', ''));
        $sorts = [
            'name' => 'name',
            'code' => 'code',
            'type' => 'project_type',
            'city' => 'city',
            'status' => 'status',
            'created' => 'created_at',
            'towers' => 'towers_count',
            'floors' => 'floors_count',
            'units' => 'units_count',
        ];
        $sort = $sorts[$request->query('sort')] ?? 'created_at';
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        $projects = $query
            ->when($search !== '', fn (Builder $builder) => $builder->where(
                fn (Builder $where) => $where->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"),
            ))
            ->when($request->filled('project_type'), fn (Builder $builder) => $builder->where('project_type', $request->query('project_type')))
            ->when($request->filled('city'), fn (Builder $builder) => $builder->where('city', 'like', '%'.$request->query('city').'%'))
            ->when(in_array($request->query('status'), self::PROJECT_STATUSES, true), fn (Builder $builder) => $builder->where('status', $request->query('status')))
            ->orderBy($sort, $direction)
            ->paginate(15)
            ->withQueryString();

        return view('projects.index', compact('projects', 'search'));
    }

    public function create()
    {
        $project = new Project(['status' => 'planning']);
        $schemes = $this->schemeOptions();

        return view('projects.form', compact('project', 'schemes'));
    }

    public function store(SaveProjectRequest $request): RedirectResponse
    {
        $data = $this->projectData($request);
        $cover = $request->file('cover_image');
        $storedPath = null;

        try {
            $project = DB::transaction(function () use ($data, $cover, &$storedPath): Project {
                $project = Project::query()->create($data);
                if ($cover) {
                    $storedPath = $this->storeCover($cover, $project);
                    $project->update(['cover_image_path' => $storedPath]);
                }

                return $project;
            });
        } catch (Throwable $exception) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }

        return redirect()->route('projects.show', $project)->with('success', 'Project created successfully.');
    }

    public function show(Request $request, int $project)
    {
        $project = $this->findProject($project);
        $this->currentProject->select($project->id);
        $organizationId = $this->organization->id();
        $project = $this->addProjectCounts(Project::query()->whereKey($project->id), $organizationId)->firstOrFail();
        $project->load([
            'towers' => fn ($query) => $query->where('organization_id', $organizationId)
                ->withCount([
                    'units' => fn (Builder $units) => $units->where('organization_id', $organizationId),
                    'units as available_units_count' => fn (Builder $units) => $units->where('organization_id', $organizationId)->where('status', 'available')
                        ->whereNotIn('id', DB::table('unit_holds')->select('unit_id')->where('organization_id', $organizationId)
                            ->where('status', 'active')->where(fn ($holds) => $holds->whereNull('expires_at')->orWhere('expires_at', '>', now()))),
                    'units as booked_units_count' => fn (Builder $units) => $units->where('organization_id', $organizationId)->whereIn('status', ['booked', 'reserved']),
                ])->with([
                    'floors' => fn ($floors) => $floors->where('organization_id', $organizationId)->withCount([
                        'units' => fn (Builder $units) => $units->where('organization_id', $organizationId),
                        'units as available_units_count' => fn (Builder $units) => $units->where('organization_id', $organizationId)->where('status', 'available')
                            ->whereNotIn('id', DB::table('unit_holds')->select('unit_id')->where('organization_id', $organizationId)
                                ->where('status', 'active')->where(fn ($holds) => $holds->whereNull('expires_at')->orWhere('expires_at', '>', now()))),
                        'units as booked_units_count' => fn (Builder $units) => $units->where('organization_id', $organizationId)->whereIn('status', ['booked', 'reserved']),
                    ])->orderBy('floor_number'),
                ])->orderBy('name'),
            'unitTypes' => fn ($query) => $query->where('organization_id', $organizationId)->withCount('units')->orderBy('name'),
            'defaultPaymentScheme',
        ]);

        $unitFilters = $request->only(['search', 'status', 'tower_id', 'floor_id', 'unit_type_id']);
        $units = $project->units()->with([
            'tower:id,name,code',
            'floor:id,name,floor_number',
            'unitType:id,name,configuration',
        ])
            ->when(trim((string) ($unitFilters['search'] ?? '')) !== '', fn (Builder $query) => $query->where(
                'unit_number',
                'like',
                '%'.trim((string) $unitFilters['search']).'%',
            ))
            ->when(in_array($unitFilters['status'] ?? null, self::UNIT_STATUSES, true), fn (Builder $query) => $query->where('status', $unitFilters['status']))
            ->when(filter_var($unitFilters['tower_id'] ?? null, FILTER_VALIDATE_INT), fn (Builder $query) => $query->where('tower_id', $unitFilters['tower_id']))
            ->when(filter_var($unitFilters['floor_id'] ?? null, FILTER_VALIDATE_INT), fn (Builder $query) => $query->where('floor_id', $unitFilters['floor_id']))
            ->when(filter_var($unitFilters['unit_type_id'] ?? null, FILTER_VALIDATE_INT), fn (Builder $query) => $query->where('unit_type_id', $unitFilters['unit_type_id']))
            ->orderBy('unit_number')
            ->paginate(25)
            ->withQueryString();

        $user = $request->user();
        $canManageInventory = $user->hasPermission('inventory.manage');
        $canManageDocuments = $user->hasPermission('projects.documents.manage');
        $canViewDocuments = $canManageDocuments || $user->hasPermission('projects.documents.view')
            || $user->hasPermission('projects.documents.view-sensitive');
        $canViewSensitiveDocuments = $user->hasPermission('projects.documents.view-sensitive');
        $documents = $canViewDocuments
            ? $project->documents()->where('organization_id', $organizationId)
                ->when(! $canViewSensitiveDocuments, fn (Builder $query) => $query->where('is_sensitive', false))
                ->with('uploader:id,name')->orderByDesc('created_at')->get()
            : collect();
        $schemes = $this->schemeOptions($project->id);

        return view('projects.show', compact(
            'project',
            'units',
            'unitFilters',
            'documents',
            'canViewDocuments',
            'canViewSensitiveDocuments',
            'canManageDocuments',
            'canManageInventory',
            'schemes',
        ));
    }

    public function edit(int $project)
    {
        $project = $this->findProject($project);
        $this->currentProject->select($project->id);
        $schemes = $this->schemeOptions($project->id);

        return view('projects.form', compact('project', 'schemes'));
    }

    public function update(SaveProjectRequest $request, int $project): RedirectResponse
    {
        $project = $this->findProject($project);
        $data = $this->projectData($request);
        unset($data['organization_id'], $data['created_by']);
        $cover = $request->file('cover_image');
        $oldCoverPath = $project->cover_image_path;
        $storedPath = null;

        try {
            DB::transaction(function () use ($project, $data, $cover, &$storedPath): void {
                if ($cover) {
                    $storedPath = $this->storeCover($cover, $project);
                    $data['cover_image_path'] = $storedPath;
                }

                $project->update($data);
            });
        } catch (Throwable $exception) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }

        if ($storedPath && $oldCoverPath) {
            Storage::disk('local')->delete($oldCoverPath);
        }

        return redirect()->route('projects.show', $project)->with('success', 'Project details updated successfully.');
    }

    public function updateStatus(Request $request, int $project): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'inactive'])]]);
        $this->findProject($project)->update(['status' => $data['status']]);

        return back()->with('success', 'Project status updated successfully.');
    }

    public function storeTower(SaveTowerRequest $request, int $project): RedirectResponse
    {
        $project = $this->findProject($project);
        $project->towers()->create($request->validated() + [
            'organization_id' => $this->organization->id(),
        ]);

        return back()->with('success', 'Tower added successfully.');
    }

    public function updateTower(SaveTowerRequest $request, int $project, int $tower): RedirectResponse
    {
        $project = $this->findProject($project);
        $this->findTower($project, $tower)->update($request->validated());

        return back()->with('success', 'Tower details updated successfully.');
    }

    public function storeFloor(SaveFloorRequest $request, int $project, int $tower): RedirectResponse
    {
        $project = $this->findProject($project);
        $this->findTower($project, $tower)->floors()->create($request->validated() + [
            'organization_id' => $this->organization->id(),
        ]);

        return back()->with('success', 'Floor added successfully.');
    }

    public function updateFloor(SaveFloorRequest $request, int $project, int $tower, int $floor): RedirectResponse
    {
        $project = $this->findProject($project);
        $this->findFloor($project, $tower, $floor)->update($request->validated());

        return back()->with('success', 'Floor details updated successfully.');
    }

    public function storeUnitType(SaveUnitTypeRequest $request, int $project): RedirectResponse
    {
        $project = $this->findProject($project);
        $project->unitTypes()->create($request->validated() + [
            'organization_id' => $this->organization->id(),
        ]);

        return back()->with('success', 'Unit configuration added successfully.');
    }

    public function updateUnitType(SaveUnitTypeRequest $request, int $project, int $unitType): RedirectResponse
    {
        $project = $this->findProject($project);
        $project->unitTypes()->where('organization_id', $this->organization->id())
            ->findOrFail($unitType)->update($request->validated());

        return back()->with('success', 'Unit configuration updated successfully.');
    }

    public function storeDocument(StoreProjectDocumentRequest $request, int $project): RedirectResponse
    {
        $project = $this->findProject($project);
        $file = $request->file('file');
        $path = Storage::disk('local')->putFile("projects/{$project->id}/documents", $file);
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('The project document could not be stored.');
        }

        try {
            $project->documents()->create([
                'organization_id' => $this->organization->id(),
                'document_type' => $request->validated('document_type'),
                'document_name' => $request->validated('document_name'),
                'file_path' => $path,
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'is_sensitive' => (bool) $request->validated('is_sensitive', false),
                'uploaded_by' => $request->user()->id,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return back()->with('success', 'Project document uploaded successfully.');
    }

    public function downloadDocument(int $project, int $document)
    {
        $project = $this->findProject($project);
        $document = $project->documents()->where('organization_id', $this->organization->id())
            ->findOrFail($document);
        $user = request()->user();
        abort_unless(
            $user->status === 'active' && ($document->is_sensitive
                ? $user->hasPermission('projects.documents.view-sensitive')
                : ($user->hasPermission('projects.documents.manage')
                    || $user->hasPermission('projects.documents.view')
                    || $user->hasPermission('projects.documents.view-sensitive'))),
            403,
        );
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->document_name);
    }

    public function downloadCover(int $project)
    {
        $project = $this->findProject($project);
        abort_unless($project->cover_image_path && Storage::disk('local')->exists($project->cover_image_path), 404);

        return Storage::disk('local')->download($project->cover_image_path);
    }

    public function archiveDocument(int $project, int $document): RedirectResponse
    {
        $project = $this->findProject($project);
        $document = $project->documents()->where('organization_id', $this->organization->id())->findOrFail($document);
        $user = request()->user();
        abort_unless(
            $document->is_sensitive
                ? $user->hasPermission('projects.documents.view-sensitive')
                : ($user->hasPermission('projects.documents.manage')
                    || $user->hasPermission('projects.documents.view')
                    || $user->hasPermission('projects.documents.view-sensitive')),
            403,
        );
        $document->update(['archived_at' => now()]);

        return back()->with('success', 'Project document archived.');
    }

    private function addProjectCounts(Builder $query, int $organizationId): Builder
    {
        return $query->withCount([
            'towers' => fn (Builder $builder) => $builder->where('organization_id', $organizationId),
            'floors' => fn (Builder $builder) => $builder->where('floors.organization_id', $organizationId),
            'units' => fn (Builder $builder) => $builder->where('organization_id', $organizationId),
            'units as available_units_count' => fn (Builder $builder) => $builder
                ->where('organization_id', $organizationId)->where('status', 'available')
                ->whereNotIn('id', DB::table('unit_holds')->select('unit_id')->where('organization_id', $organizationId)
                    ->where('status', 'active')->where(fn ($holds) => $holds->whereNull('expires_at')->orWhere('expires_at', '>', now()))),
            'units as booked_units_count' => fn (Builder $builder) => $builder
                ->where('organization_id', $organizationId)->whereIn('status', ['booked', 'reserved']),
            'units as on_hold_units_count' => fn (Builder $builder) => $builder->where('organization_id', $organizationId)
                ->where(fn (Builder $units) => $units->where('status', 'on_hold')
                    ->orWhereIn('id', DB::table('unit_holds')->select('unit_id')->where('organization_id', $organizationId)
                        ->where('status', 'active')->where(fn ($holds) => $holds->whereNull('expires_at')->orWhere('expires_at', '>', now())))),
            'units as released_units_count' => fn (Builder $builder) => $builder
                ->where('organization_id', $organizationId)->whereIn('status', ['cancelled', 'released']),
        ]);
    }

    private function projectData(SaveProjectRequest $request): array
    {
        $data = $request->validated();
        unset($data['cover_image']);
        $data['address'] = collect([$data['address_line_1'] ?? null, $data['address_line_2'] ?? null])
            ->filter(fn (?string $value): bool => filled($value))->implode(', ') ?: null;
        $data['completion_date'] = $data['expected_completion_date'] ?? null;

        if (! $request->route('project')) {
            $data['organization_id'] = $this->organization->id();
            $data['created_by'] = $request->user()->id;
        }

        return $data;
    }

    private function schemeOptions(?int $projectId = null)
    {
        return DB::table('payment_schemes')->where('organization_id', $this->organization->id())
            ->where('is_active', true)->where('is_current', true)
            ->where(fn ($query) => $query->whereNull('project_id')->when($projectId, fn ($query) => $query->orWhere('project_id', $projectId)))
            ->orderBy('name')->get(['id', 'name', 'project_id']);
    }

    private function findProject(int $projectId): Project
    {
        return Project::query()->where('organization_id', $this->organization->id())->findOrFail($projectId);
    }

    private function findTower(Project $project, int $towerId): Tower
    {
        return $project->towers()->where('organization_id', $this->organization->id())->findOrFail($towerId);
    }

    private function findFloor(Project $project, int $towerId, int $floorId): Floor
    {
        return $this->findTower($project, $towerId)->floors()
            ->where('organization_id', $this->organization->id())->findOrFail($floorId);
    }

    private function storeCover(UploadedFile $cover, Project $project): string
    {
        $path = Storage::disk('local')->putFile("projects/{$project->id}/cover", $cover);
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('The project cover image could not be stored.');
        }

        return $path;
    }
}
