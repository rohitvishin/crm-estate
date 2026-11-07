<?php

namespace App\Http\Requests;

use App\Support\SingleOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookingRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $owner = $this->input('owner', []);
        if (isset($owner['pan_number'])) {
            $owner['pan_number'] = strtoupper(trim($owner['pan_number']));
        }
        $additionalOwners = $this->input('additional_owners', []);
        foreach ($additionalOwners as &$o) {
            if (isset($o['pan_number'])) {
                $o['pan_number'] = strtoupper(trim($o['pan_number']));
            }
        }
        unset($o);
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

            'pricing.agreement_value' => ['required', 'numeric', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/', 'min:0'],
            'pricing.tds_amount' => ['required', 'numeric', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/', 'min:0'],
            'pricing.gst_amount' => ['required', 'numeric', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/', 'min:0'],
            'pricing.other_charges' => ['required', 'numeric', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/', 'min:0'],
            'pricing.other_charges_gst' => ['required', 'numeric', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/', 'min:0'],
            'pricing.stamp_duty_percentage' => ['required', 'numeric', 'regex:/^\d{1,3}(?:\.\d{1,4})?$/', 'min:0', 'max:100'],

            'funding_source' => ['nullable', 'string', 'max:100'],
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
}
