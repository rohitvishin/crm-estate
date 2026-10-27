<?php

namespace App\Http\Requests;

use App\Support\PaymentPercentage;
use App\Support\SingleOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $owner = $this->input('owner', []);
        if (isset($owner['pan_number'])) {
            $owner['pan_number'] = strtoupper(trim($owner['pan_number']));
        }
        $additionalOwners = $this->input('additional_owners', []);
        foreach ($additionalOwners as &$additionalOwner) {
            if (isset($additionalOwner['pan_number'])) {
                $additionalOwner['pan_number'] = strtoupper(trim($additionalOwner['pan_number']));
            }
        }
        unset($additionalOwner);
        $this->merge(['owner' => $owner, 'additional_owners' => $additionalOwners]);
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $organizationId = app(SingleOrganization::class)->id();
        $phonePattern = '/^(?=.*[0-9])[0-9+() .-]{7,20}$/';

        return [
            'idempotency_key' => ['required', 'string', 'size:64'],
            'project_id' => ['required', 'integer', Rule::exists('projects', 'id')->where('organization_id', $organizationId)],
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')->where('organization_id', $organizationId)],
            'payment_scheme_id' => [
                'required',
                'integer',
                Rule::exists('payment_schemes', 'id')->where('organization_id', $organizationId)
                    ->where('is_active', true)->where('is_current', true),
            ],
            'jodi_unit_id' => ['nullable', 'required_if:is_jodi_booking,1', 'different:unit_id', 'integer', Rule::exists('units', 'id')->where('organization_id', $organizationId)],
            'is_jodi_booking' => ['nullable', 'boolean'],
            'funding_source' => ['nullable', 'string', 'max:100'],
            'owner.name' => ['required', 'string', 'max:255'],
            'owner.email' => ['required', 'email:rfc', 'max:255'],
            'owner.mobile' => ['required', 'regex:'.$phonePattern, 'max:30'],
            'owner.date_of_birth' => ['nullable', 'date', 'before:today'],
            'owner.pan_number' => ['nullable', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'],
            'owner.office_mobile' => ['nullable', 'regex:'.$phonePattern, 'max:30'],
            'owner.resident_mobile' => ['nullable', 'regex:'.$phonePattern, 'max:30'],
            'owner.address' => ['required', 'string', 'max:5000'],
            'owner.send_demand_email' => ['nullable', 'boolean'],
            'owner.send_demand_mobile' => ['nullable', 'boolean'],
            'owner.pan_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'owner.aadhaar_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'owner.photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'additional_owners' => ['nullable', 'array', 'max:9'],
            'additional_owners.*.name' => ['required', 'string', 'max:255'],
            'additional_owners.*.email' => ['nullable', 'email:rfc', 'max:255'],
            'additional_owners.*.mobile' => ['required', 'regex:'.$phonePattern, 'max:30'],
            'additional_owners.*.office_mobile' => ['nullable', 'regex:'.$phonePattern, 'max:30'],
            'additional_owners.*.resident_mobile' => ['nullable', 'regex:'.$phonePattern, 'max:30'],
            'additional_owners.*.pan_number' => ['nullable', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'],
            'additional_owners.*.address' => ['nullable', 'string', 'max:5000'],
            'additional_owners.*.pan_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'additional_owners.*.aadhaar_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'additional_owners.*.photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'pricing.agreement_value' => ['required', 'numeric', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/', 'min:0', 'max:9999999999999.99'],
            'pricing.tds_amount' => ['required', 'numeric', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/', 'min:0', 'max:9999999999999.99'],
            'pricing.gst_amount' => ['required', 'numeric', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/', 'min:0', 'max:9999999999999.99'],
            'pricing.other_charges' => ['required', 'numeric', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/', 'min:0', 'max:9999999999999.99'],
            'pricing.other_charges_gst' => ['required', 'numeric', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/', 'min:0', 'max:9999999999999.99'],
            'pricing.stamp_duty_percentage' => ['required', 'numeric', 'regex:/^\d{1,3}(?:\.\d{1,4})?$/', 'min:0', 'max:100'],
            'payments' => ['nullable', 'array', 'max:25'],
            'payments.*.type' => ['required', 'string', Rule::in(config('booking.payment_types', ['Principal']))],
            'payments.*.amount' => ['required', 'numeric', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/', 'gt:0', 'max:9999999999999.99'],
            'booking_purpose' => ['nullable', 'string', 'max:255'],
            'payment_terms' => ['nullable', 'string', 'max:5000'],
            'is_registered' => ['nullable', 'boolean'],
            'channel_partner_id' => ['nullable', 'integer', Rule::exists('channel_partners', 'id')->where('organization_id', $organizationId)],
            'new_partner.agent_name' => ['nullable', 'string', 'max:255'],
            'new_partner.firm_name' => ['nullable', 'string', 'max:255'],
            'new_partner.contact_number' => ['nullable', 'regex:'.$phonePattern, 'max:30'],
            'new_partner.email' => ['nullable', 'email:rfc', 'max:255'],
            'new_partner.address' => ['nullable', 'string', 'max:5000'],
            'new_partner.broker_rera_number' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'owner.pan_number.regex' => 'Enter a valid PAN format. External PAN verification is not configured.',
            'additional_owners.*.pan_number.regex' => 'Enter a valid PAN format for each additional owner.',
            'unit_id.exists' => 'The selected unit is not available in your organization.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $organizationId = app(SingleOrganization::class)->id();
            if ($this->boolean('is_jodi_booking')) {
                $validator->errors()->add('is_jodi_booking', 'Combined-unit booking is not configured for this inventory model.');

                return;
            }
            $unit = DB::table('units')->where('organization_id', $organizationId)
                ->where('project_id', $this->input('project_id'))->where('id', $this->input('unit_id'))->first();
            if (! $unit) {
                $validator->errors()->add('unit_id', 'The selected unit does not belong to the selected project.');
            }

            $scheme = DB::table('payment_schemes')->where('organization_id', $organizationId)
                ->where('id', $this->input('payment_scheme_id'))->where('is_active', true)->where('is_current', true)
                ->where(fn ($query) => $query->whereNull('project_id')->orWhere('project_id', $this->input('project_id')))->exists();
            if (! $scheme) {
                $validator->errors()->add('payment_scheme_id', 'The selected payment scheme is not active for this project.');

                return;
            }

            $milestones = DB::table('payment_scheme_milestones')
                ->where('organization_id', $organizationId)->where('payment_scheme_id', $this->input('payment_scheme_id'))
                ->orderBy('sequence_number')->get();
            if ($milestones->isEmpty()) {
                $validator->errors()->add('payment_scheme_id', 'The selected payment scheme has no installment rules configured.');
            }
            foreach ($milestones as $milestone) {
                if (! in_array($milestone->calculation_type, ['percentage', 'fixed', 'fixed_amount'], true)) {
                    $validator->errors()->add('payment_scheme_id', 'The selected payment scheme contains an unsupported calculation rule.');
                    break;
                }
                if ($milestones->every(fn ($milestone) => $milestone->calculation_type === 'percentage')) {
                    $totalBasisPoints = PaymentPercentage::totalBasisPoints($milestones->pluck('percentage'));
                    if ($totalBasisPoints !== 1_000_000) {
                        $validator->errors()->add('payment_scheme_id', 'The selected payment scheme milestones must total exactly 100.0000%.');
                    }
                }
                if ($milestone->calculation_type === 'percentage' && ($milestone->percentage === null || $milestone->percentage < 0 || $milestone->percentage > 100)) {
                    $validator->errors()->add('payment_scheme_id', 'The selected payment scheme contains an invalid percentage.');
                    break;
                }
                if (in_array($milestone->calculation_type, ['fixed', 'fixed_amount'], true) && ($milestone->fixed_amount === null || $milestone->fixed_amount < 0)) {
                    $validator->errors()->add('payment_scheme_id', 'The selected payment scheme contains an invalid fixed amount.');
                    break;
                }
            }

            $jodiUnitId = $this->input('jodi_unit_id');
            if ($jodiUnitId) {
                $jodiUnit = DB::table('units')->where('organization_id', $organizationId)
                    ->where('project_id', $this->input('project_id'))->where('id', $jodiUnitId)->exists();
                if (! $jodiUnit) {
                    $validator->errors()->add('jodi_unit_id', 'The related unit must belong to the selected project.');
                }
            }
        }];
    }
}
