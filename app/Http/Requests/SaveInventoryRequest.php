<?php

namespace App\Http\Requests;

use App\Support\SingleOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveInventoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('inventory.manage') ?? false;
    }

    public function rules(): array
    {
        $organizationId = app(SingleOrganization::class)->id();
        $project = $this->route('project');
        $projectId = (int) (is_object($project) ? $project->id : ($project ?: $this->input('project_id')));
        $unit = $this->route('unit');
        $unitId = is_object($unit) ? $unit->id : $unit;
        $towerId = $this->input('tower_id');
        $uniqueNumber = Rule::unique('units', 'unit_number')
            ->where('project_id', $projectId)
            ->where('tower_id', $towerId);
        if ($unitId) {
            $uniqueNumber->ignore($unitId);
        }

        return [
            'project_id' => $project
                ? ['sometimes', 'integer']
                : [
                    'required',
                    'integer',
                    Rule::exists('projects', 'id')->where(fn ($query) => $query->where('organization_id', $organizationId)),
                ],
            'tower_id' => [
                'required',
                'integer',
                Rule::exists('towers', 'id')->where(fn ($query) => $query
                    ->where('organization_id', $organizationId)
                    ->where('project_id', $projectId)),
            ],
            'floor_id' => [
                'nullable',
                'integer',
                Rule::exists('floors', 'id')->where(fn ($query) => $query
                    ->where('organization_id', $organizationId)
                    ->where('tower_id', $towerId)),
            ],
            'unit_type_id' => [
                'nullable',
                'integer',
                Rule::exists('unit_types', 'id')->where(fn ($query) => $query
                    ->where('organization_id', $organizationId)
                    ->where('project_id', $projectId)),
            ],
            'unit_number' => ['required', 'string', 'max:100', $uniqueNumber],
            'carpet_area' => ['nullable', 'numeric', 'gt:0', 'max:10000000'],
            'built_up_area' => ['nullable', 'numeric', 'gt:0', 'max:10000000'],
            'saleable_area' => ['nullable', 'numeric', 'gt:0', 'max:10000000'],
            'status' => [
                'required',
                Rule::in($unitId
                    ? ['available', 'on_hold', 'cancelled', 'released', 'reserved', 'booked']
                    : ['available', 'on_hold']),
            ],
            'description' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
