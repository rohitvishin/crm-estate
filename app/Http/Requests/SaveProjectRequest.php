<?php

namespace App\Http\Requests;

use App\Support\SingleOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $organizationId = app(SingleOrganization::class)->id();
        $project = $this->route('project');
        $projectId = is_object($project) ? $project->id : $project;
        $uniqueCode = Rule::unique('projects', 'code')->where('organization_id', $organizationId);
        if ($projectId) {
            $uniqueCode->ignore($projectId);
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:100', $uniqueCode],
            'project_type' => ['nullable', Rule::in(['residential', 'commercial', 'mixed_use', 'other'])],
            'description' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', Rule::in(['planning', 'active', 'under_construction', 'completed', 'on_hold', 'inactive'])],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'rera_number' => ['nullable', 'string', 'max:100'],
            'rera_registration_date' => ['nullable', 'date'],
            'rera_valid_until' => ['nullable', 'date', 'after_or_equal:rera_registration_date'],
            'launch_date' => ['nullable', 'date'],
            'construction_start_date' => ['nullable', 'date', 'after_or_equal:launch_date'],
            'expected_completion_date' => ['nullable', 'date', 'after_or_equal:construction_start_date'],
            'actual_completion_date' => ['nullable', 'date', 'after_or_equal:construction_start_date'],
            'completion_date' => ['nullable', 'date'],
            'possession_start_date' => ['nullable', 'date', 'after_or_equal:launch_date'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'default_payment_scheme_id' => [
                'nullable',
                Rule::exists('payment_schemes', 'id')->where(function ($query) use ($organizationId, $projectId): void {
                    $query->where('organization_id', $organizationId)
                        ->where('is_active', true)
                        ->where('is_current', true)
                        ->where(fn ($query) => $query->whereNull('project_id')->orWhere('project_id', $projectId));
                }),
            ],
            'notes' => ['nullable', 'string', 'max:10000'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }
}
