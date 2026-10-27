<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavePaymentSchemeRequest;
use App\Models\PaymentScheme;
use App\Services\PaymentSchemeManager;
use App\Support\CurrentProject;
use App\Support\SingleOrganization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentSchemeController extends Controller
{
    public function __construct(
        private readonly SingleOrganization $organization,
        private readonly CurrentProject $currentProject,
    ) {}

    public function index(Request $request)
    {
        $organizationId = $this->organization->id();
        $currentProject = $this->currentProject->current();
        $search = trim((string) $request->query('search', ''));
        $sorts = ['name' => 'name', 'created' => 'created_at'];
        $sort = $sorts[$request->query('sort')] ?? 'created_at';
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        $schemes = PaymentScheme::query()->withCount('milestones')
            ->where('organization_id', $organizationId)
            ->where('is_current', true)
            ->when(
                $currentProject,
                fn ($query) => $query->where(fn ($scope) => $scope->whereNull('project_id')
                    ->orWhere('project_id', $currentProject->id)),
                fn ($query) => $query->whereNull('project_id'),
            )
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $editingScheme = null;
        if ($request->filled('edit')) {
            $editingScheme = $this->currentSchemesQuery($organizationId, $currentProject?->id)
                ->with('milestones')
                ->findOrFail($request->integer('edit'));
        }

        return view('payment-schemes.index', compact('schemes', 'search', 'sort', 'direction', 'currentProject', 'editingScheme'));
    }

    public function store(SavePaymentSchemeRequest $request, PaymentSchemeManager $manager): RedirectResponse
    {
        $scheme = $manager->save($request->validated(), (int) $request->user()->id);

        return redirect()->route('payment-schemes.index')->with('success', "{$scheme->name} created.");
    }

    public function update(SavePaymentSchemeRequest $request, PaymentSchemeManager $manager, int $scheme): RedirectResponse
    {
        $record = $this->currentSchemesQuery()
            ->findOrFail($scheme);
        $saved = $manager->save($request->validated(), (int) $request->user()->id, $record->id);

        $message = $saved->id === $record->id
            ? "{$saved->name} updated."
            : "{$saved->name} saved as version {$saved->version}; existing booking schedules were preserved.";

        return redirect()->route('payment-schemes.index')->with('success', $message);
    }

    public function toggleDefault(int $scheme, PaymentSchemeManager $manager): RedirectResponse
    {
        $record = $this->currentSchemesQuery()->findOrFail($scheme);
        $isDefault = $manager->toggleDefault($record);

        return back()->with('success', $isDefault
            ? "{$record->name} is now the default scheme for its scope."
            : "{$record->name} is no longer the default scheme.");
    }

    public function updateStatus(Request $request, int $scheme, PaymentSchemeManager $manager): RedirectResponse
    {
        $validated = $request->validate(['is_active' => ['required', 'boolean']]);
        $record = $this->currentSchemesQuery()->findOrFail($scheme);
        $manager->setActive($record, (bool) $validated['is_active']);

        return back()->with('success', $validated['is_active']
            ? "{$record->name} activated."
            : "{$record->name} deactivated.");
    }

    private function currentSchemesQuery(?int $organizationId = null, ?int $projectId = null)
    {
        $organizationId ??= $this->organization->id();
        $projectId ??= $this->currentProject->current()?->id;

        return PaymentScheme::query()
            ->where('organization_id', $organizationId)
            ->where('is_current', true)
            ->when(
                $projectId,
                fn ($query) => $query->where(fn ($scope) => $scope->whereNull('project_id')
                    ->orWhere('project_id', $projectId)),
                fn ($query) => $query->whereNull('project_id'),
            );
    }
}
