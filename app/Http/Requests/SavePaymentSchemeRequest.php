<?php

namespace App\Http\Requests;

use App\Models\PaymentScheme;
use App\Support\PaymentPercentage;
use App\Support\SingleOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SavePaymentSchemeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('payment-schemes.manage') ?? false;
    }

    public function rules(): array
    {
        $organizationId = app(SingleOrganization::class)->id();
        $projectId = $this->input('project_id');
        $schemeId = $this->route('scheme');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('payment_schemes', 'name')
                    ->where('organization_id', $organizationId)
                    ->where('is_current', true)
                    ->where(fn ($query) => $query->where('project_id', $projectId))
                    ->ignore($schemeId),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'project_id' => [
                'nullable',
                'integer',
                Rule::exists('projects', 'id')->where('organization_id', $organizationId),
            ],
            'milestones' => ['required', 'array', 'min:1', 'max:100'],
            'milestones.*.name' => ['required', 'string', 'max:255'],
            'milestones.*.percentage' => [
                'required',
                'numeric',
                'regex:/^\d{1,3}(?:\.\d{1,4})?$/',
                'min:0',
                'max:100',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'milestones.min' => 'Add at least one milestone to the payment scheme.',
            'milestones.*.name.required' => 'Every milestone needs a name.',
            'milestones.*.percentage.required' => 'Enter a percentage for every milestone.',
            'milestones.*.percentage.regex' => 'Milestone percentages support up to four decimal places.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $schemeId = $this->route('scheme');
            if ($schemeId) {
                $scheme = PaymentScheme::query()
                    ->where('organization_id', app(SingleOrganization::class)->id())
                    ->find($schemeId);

                if ($scheme && (string) $scheme->project_id !== (string) $this->input('project_id')) {
                    $validator->errors()->add('project_id', 'A payment scheme cannot be reassigned to another project.');
                }
            }

            $totalBasisPoints = PaymentPercentage::totalBasisPoints(array_map(
                fn (array $milestone): string => (string) $milestone['percentage'],
                array_values($this->input('milestones', [])),
            ));

            if ($totalBasisPoints !== 1_000_000) {
                $validator->errors()->add('milestones', 'Milestone percentages must total exactly 100.0000%.');
            }
        }];
    }
}
