<?php

namespace App\Http\Requests;

use App\Models\WalkIn;
use App\Support\SingleOrganization;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

abstract class WalkInRequest extends FormRequest
{
    abstract protected function creating(): bool;

    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || $user->status !== 'active') {
            return false;
        }

        if ($this->creating()) {
            return Gate::allows('create', WalkIn::class);
        }

        return $user->hasPermission('walk-ins.edit');
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        $organizationId = app(SingleOrganization::class)->id();
        $phoneRule = ['nullable', 'string', 'max:50', 'regex:/^\+?[0-9][0-9\s().-]{7,24}$/'];
        $budgetRanges = config('walk_ins.budget_ranges', []);

        return [
            'submission_token' => [$this->creating() ? 'required' : 'prohibited', 'uuid'],
            'name' => ['required', 'string', 'max:255'],
            'visit_date' => ['required', 'date'],
            'enquired_at' => ['nullable', Rule::in(config('walk_ins.enquired_at', []))],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'phone' => ['required', 'string', 'max:50', 'regex:/^\+?[0-9][0-9\s().-]{7,24}$/'],
            'residential_contact' => $phoneRule,
            'office_contact' => $phoneRule,
            'residential_address' => ['required', 'string', 'max:5000'],
            'pin_code' => ['nullable', 'string', 'regex:/^[0-9]{6}$/'],
            'office_address' => ['nullable', 'string', 'max:5000'],
            'location_preferred' => ['nullable', 'string', 'max:255'],
            'interested_in' => ['nullable', Rule::in(array_merge(['Other'], config('walk_ins.interested_in', [])))],
            'budget' => ['required', Rule::in(array_keys($budgetRanges))],
            'lead_source_id' => [
                'required',
                Rule::exists('lead_sources', 'id')->where(fn ($query) => $query
                    ->where('organization_id', $organizationId)->where('status', 'active')),
            ],
            'project_id' => [
                'required',
                Rule::exists('projects', 'id')->where(fn ($query) => $query
                    ->where('organization_id', $organizationId)
                    ->whereIn('status', ['active', 'under_construction'])),
            ],
            'tower_id' => [
                'nullable',
                Rule::exists('towers', 'id')->where(fn ($query) => $query
                    ->where('organization_id', $organizationId)),
            ],
            'unit_id' => [
                'nullable',
                Rule::exists('units', 'id')->where(fn ($query) => $query
                    ->where('organization_id', $organizationId)),
            ],
            'reason_for_purchase' => ['nullable', Rule::in(config('walk_ins.reasons_for_purchase', []))],
            'assigned_to' => [
                'required',
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('status', 'active')->whereNotNull('role_id')),
            ],
            'sourcing_manager_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('status', 'active')->whereNotNull('role_id')),
            ],
            'channel_partner_id' => [
                'nullable',
                Rule::exists('channel_partners', 'id')->where('organization_id', $organizationId),
            ],
            'channel_partner_agent_name' => [
                Rule::requiredIf(fn (): bool => $this->boolean('save_channel_partner') && ! $this->filled('channel_partner_id')),
                'nullable',
                'string',
                'max:255',
            ],
            'channel_partner_firm_name' => ['nullable', 'string', 'max:255'],
            'channel_partner_contact_number' => $phoneRule,
            'channel_partner_email' => ['nullable', 'email:rfc', 'max:255'],
            'channel_partner_address' => ['nullable', 'string', 'max:5000'],
            'channel_partner_rera_number' => ['nullable', 'string', 'max:255'],
            'save_channel_partner' => ['sometimes', 'boolean'],
            'allow_duplicate' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['phone', 'email', 'submission_token'])) {
                    return;
                }

                $organizationId = app(SingleOrganization::class)->id();
                $submissionToken = $this->input('submission_token');
                if ($submissionToken && DB::table('leads')->where('organization_id', $organizationId)
                    ->where('submission_token', $submissionToken)->exists()) {
                    return;
                }

                $normalizedPhone = preg_replace('/\D+/', '', (string) $this->input('phone'));
                $email = mb_strtolower(trim((string) $this->input('email')));
                $walkInId = $this->route('walkIn');
                $hasDuplicate = DB::table('leads')
                    ->where('organization_id', $organizationId)
                    ->whereNull('deleted_at')
                    ->when($walkInId, fn ($query) => $query->where('id', '!=', $walkInId))
                    ->where(function ($query) use ($normalizedPhone, $email): void {
                        $query->whereRaw('RIGHT(normalized_phone, 10) = ?', [substr($normalizedPhone, -10)])
                            ->orWhere('phone', $this->input('phone'));

                        if ($email !== '') {
                            $query->orWhereRaw('LOWER(email) = ?', [$email]);
                        }
                    })
                    ->exists();

                if (! $hasDuplicate) {
                    return;
                }

                if ($this->boolean('allow_duplicate') && Gate::allows('overrideDuplicates', WalkIn::class)) {
                    return;
                }

                $validator->errors()->add(
                    'allow_duplicate',
                    'A prospect with the same mobile number or email already exists. Review the matching record before continuing.',
                );
            },
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        if ($this->is('api/*')) {
            throw new HttpResponseException(response()->json([
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422));
        }

        parent::failedValidation($validator);
    }
}
