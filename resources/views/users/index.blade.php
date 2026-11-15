@extends('layouts.crm')

@section('title', 'User Management')

@section('content')
    <div class="title-row">
        <div>
            <div class="crumb">Management</div>
            <h1>Users</h1>
            <p>Manage registered users, module access, and account status.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('users.create') }}">＋ Add User</a>
    </div>

    <section class="card">
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Module access</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                @forelse($users as $user)
                    @php
                        $permissionSlugs = $user->role?->permissions->pluck('slug')->all() ?? [];
                        $userModules = collect($modules)
                            ->filter(fn (array $module): bool => count(array_intersect($module['permissions'], $permissionSlugs)) > 0)
                            ->pluck('label')
                            ->all();
                    @endphp
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $userModules ? implode(', ', $userModules) : 'No module access' }}</td>
                        <td><span class="pill {{ $user->status }}">{{ ucfirst($user->status) }}</span></td>
                        <td>{{ $user->created_at?->format('d M Y') ?? '—' }}</td>
                        <td class="actions-cell">
                            <a class="btn btn-outline btn-small" href="{{ route('users.edit', $user) }}">Edit</a>
                            @if(! $user->is(auth()->user()))
                                <form method="post" action="{{ route('users.status', $user) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $user->status === 'active' ? 'inactive' : 'active' }}">
                                    <button class="btn {{ $user->status === 'active' ? 'btn-danger' : 'btn-soft' }} btn-small" type="submit">
                                        {{ $user->status === 'active' ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td class="empty" colspan="6">No users have been registered.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $users->links() }}</div>
    </section>
@endsection
