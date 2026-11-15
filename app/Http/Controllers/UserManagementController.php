<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveManagedUserRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(): View
    {
        $users = User::query()->with('role.permissions')->orderBy('name')->paginate(15);
        $modules = SaveManagedUserRequest::MODULES;

        return view('users.index', compact('users', 'modules'));
    }

    public function create(): View
    {
        $user = new User;
        $modules = SaveManagedUserRequest::MODULES;
        $selectedModules = [];

        return view('users.form', compact('user', 'modules', 'selectedModules'));
    }

    public function store(SaveManagedUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => $data['password'],
                'status' => 'active',
            ]);

            $this->syncAccess($user, $data['modules']);

            return $user;
        });

        return redirect()->route('users.index')->with('success', "{$user->email} was created successfully.");
    }

    public function edit(User $user): View
    {
        $user->load('role.permissions');
        $modules = SaveManagedUserRequest::MODULES;
        $permissionSlugs = $user->role?->permissions->pluck('slug')->all() ?? [];
        $selectedModules = collect($modules)
            ->filter(fn (array $module): bool => count(array_intersect($module['permissions'], $permissionSlugs)) > 0)
            ->keys()
            ->all();

        return view('users.form', compact('user', 'modules', 'selectedModules'));
    }

    public function update(SaveManagedUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        if ($user->is($request->user()) && ! in_array('users', $data['modules'], true)) {
            throw ValidationException::withMessages([
                'modules' => 'You cannot remove your own User Management access.',
            ]);
        }

        DB::transaction(function () use ($data, $user): void {
            $user->name = $data['name'];
            $user->email = strtolower($data['email']);
            if (filled($data['password'] ?? null)) {
                $user->password = $data['password'];
            }
            $user->save();

            $this->syncAccess($user, $data['modules']);
        });

        return redirect()->route('users.index')->with('success', "{$user->email} was updated successfully.");
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        if ($user->is($request->user()) && $data['status'] === 'inactive') {
            throw ValidationException::withMessages([
                'status' => 'You cannot deactivate your own account.',
            ]);
        }

        $user->update(['status' => $data['status']]);

        return back()->with('success', "{$user->email} is now {$data['status']}.");
    }

    /**
     * @param  array<int, string>  $selectedModules
     */
    private function syncAccess(User $user, array $selectedModules): void
    {
        $role = Role::query()->updateOrCreate(
            ['slug' => "managed-user-{$user->id}"],
            [
                'name' => 'Custom user access',
                'description' => "User-specific module access for {$user->email}.",
            ],
        );

        $permissionSlugs = collect($selectedModules)
            ->flatMap(fn (string $module): array => SaveManagedUserRequest::MODULES[$module]['permissions'])
            ->unique()
            ->all();
        $permissionIds = Permission::query()->whereIn('slug', $permissionSlugs)->pluck('id');

        $role->permissions()->sync($permissionIds);
        $user->role()->associate($role);
        $user->save();
    }
}
