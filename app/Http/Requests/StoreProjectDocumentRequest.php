<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'document_type' => [
                'required',
                Rule::in(['rera_certificate', 'project_plan', 'approved_layout', 'brochure', 'photograph', 'other']),
            ],
            'document_name' => ['required', 'string', 'max:255'],
            'is_sensitive' => ['sometimes', 'boolean'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:20480'],
        ];
    }
}
