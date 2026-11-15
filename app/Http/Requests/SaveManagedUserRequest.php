<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveManagedUserRequest extends FormRequest
{
    public const PRIMARY_MODULES = [
        'dashboard', 'walk-ins', 'inventory', 'bookings', 'payments',
        'payment-schemes', 'projects', 'users',
    ];

    /**
     * @var array<string, array{label: string, permissions: list<string>}>
     */
    public const MODULES = [
        'dashboard' => ['label' => 'Dashboard', 'permissions' => ['dashboard.view']],
        'walk-ins' => ['label' => 'Walk-In', 'permissions' => [
            'walk-ins.view', 'walk-ins.create', 'walk-ins.edit', 'walk-ins.delete',
            'walk-ins.convert', 'walk-ins.duplicates.override',
        ]],
        'inventory' => ['label' => 'Inventory', 'permissions' => ['inventory.view', 'inventory.manage']],
        'bookings' => ['label' => 'Bookings', 'permissions' => [
            'bookings.view', 'bookings.create',
        ]],
        'customer-documents' => ['label' => 'Customer Documents', 'permissions' => [
            'customer-documents.view-sensitive',
        ]],
        'payments' => ['label' => 'Payments', 'permissions' => ['payments.view', 'payments.manage']],
        'payment-schemes' => ['label' => 'Payment Schemes', 'permissions' => [
            'payment-schemes.view', 'payment-schemes.manage',
        ]],
        'projects' => ['label' => 'Project Management', 'permissions' => [
            'projects.view', 'projects.create', 'projects.edit', 'projects.deactivate',
            'projects.towers.manage', 'projects.unit-types.manage',
        ]],
        'project-documents' => ['label' => 'Project Documents', 'permissions' => [
            'projects.documents.view', 'projects.documents.view-sensitive', 'projects.documents.manage',
        ]],
        'users' => ['label' => 'User Management', 'permissions' => ['users.manage']],
        'roles' => ['label' => 'Role Management', 'permissions' => ['roles.manage']],
    ];

    public function authorize(): bool
    {
        return $this->user()?->hasPermission('users.manage') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email:rfc',
                'max:255',
                Rule::unique('users', 'email')->ignore($user),
            ],
            'password' => [
                $user ? 'nullable' : 'required',
                'string',
                'min:12',
                'confirmed',
            ],
            'modules' => ['required', 'array', 'min:1'],
            'modules.*' => ['required', 'string', 'distinct', Rule::in(array_keys(self::MODULES))],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $selectedModules = $this->input('modules');
                if (! is_array($selectedModules) || $validator->errors()->has('modules')) {
                    return;
                }

                if (array_intersect(self::PRIMARY_MODULES, $selectedModules) === []) {
                    $validator->errors()->add('modules', 'Select at least one menu module.');
                }
            },
        ];
    }
}
