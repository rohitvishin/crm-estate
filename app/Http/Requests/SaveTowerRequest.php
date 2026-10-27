<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveTowerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $project = $this->route('project');
        $projectId = is_object($project) ? $project->id : $project;
        $tower = $this->route('tower');
        $towerId = is_object($tower) ? $tower->id : $tower;
        $uniqueCode = Rule::unique('towers', 'code')->where('project_id', $projectId);
        if ($towerId) {
            $uniqueCode->ignore($towerId);
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', $uniqueCode],
            'total_floors' => ['required', 'integer', 'min:0', 'max:500'],
            'status' => ['required', Rule::in(['active', 'inactive', 'under_construction', 'completed', 'on_hold'])],
            'description' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
