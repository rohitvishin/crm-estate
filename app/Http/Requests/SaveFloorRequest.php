<?php

namespace App\Http\Requests;

use App\Models\Floor;
use App\Models\Tower;
use App\Support\SingleOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveFloorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tower = $this->route('tower');
        $towerId = is_object($tower) ? $tower->id : $tower;
        $floor = $this->route('floor');
        $floorId = is_object($floor) ? $floor->id : $floor;
        $uniqueNumber = Rule::unique('floors', 'floor_number')->where('tower_id', $towerId);
        if ($floorId) {
            $uniqueNumber->ignore($floorId);
        }

        return [
            'floor_number' => ['required', 'integer', 'between:-100,500', $uniqueNumber],
            'name' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(['active', 'inactive', 'on_hold'])],
            'description' => ['nullable', 'string', 'max:10000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $project = $this->route('project');
                $projectId = is_object($project) ? $project->id : $project;
                $tower = $this->route('tower');
                $towerId = is_object($tower) ? $tower->id : $tower;
                $organizationId = app(SingleOrganization::class)->id();

                $validTower = Tower::query()->where('organization_id', $organizationId)
                    ->where('project_id', $projectId)->whereKey($towerId)->exists();
                if (! $validTower) {
                    $validator->errors()->add('tower', 'The selected tower does not belong to this project.');

                    return;
                }

                $floor = $this->route('floor');
                $floorId = is_object($floor) ? $floor->id : $floor;
                if ($floorId && ! Floor::query()->where('organization_id', $organizationId)
                    ->where('tower_id', $towerId)->whereKey($floorId)->exists()) {
                    $validator->errors()->add('floor', 'The selected floor does not belong to this tower.');
                }
            },
        ];
    }
}
