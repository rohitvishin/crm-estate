<?php

namespace App\Http\Requests;

use App\Support\SingleOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveUnitTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $project = $this->route('project');
        $projectId = is_object($project) ? $project->id : $project;
        $unitType = $this->route('unitType');
        $unitTypeId = is_object($unitType) ? $unitType->id : $unitType;
        $organizationId = app(SingleOrganization::class)->id();
        $uniqueCode = Rule::unique('unit_types', 'code')->where('project_id', $projectId)
            ->where('organization_id', $organizationId);
        if ($unitTypeId) {
            $uniqueCode->ignore($unitTypeId);
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', $uniqueCode],
            'configuration' => ['nullable', 'string', 'max:100'],
            'property_type' => ['required', Rule::in(['residential', 'commercial', 'mixed_use', 'other'])],
            'bedrooms' => ['nullable', 'integer', 'between:0,30'],
            'bathrooms' => ['nullable', 'integer', 'between:0,30'],
            'default_carpet_area' => ['nullable', 'numeric', 'gt:0', 'max:10000000'],
            'default_built_up_area' => ['nullable', 'numeric', 'gt:0', 'max:10000000'],
            'default_saleable_area' => ['nullable', 'numeric', 'gt:0', 'max:10000000'],
            'default_base_price' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'description' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
