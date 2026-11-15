@extends('layouts.crm')

@section('title', $user->exists ? 'Edit User' : 'Add User')

@section('content')
    @php($selectedModules = old('modules', $selectedModules))
    @if(! is_array($selectedModules))
        @php($selectedModules = [])
    @endif
    <div class="title-row">
        <div>
            <div class="crumb"><a class="table-link" href="{{ route('users.index') }}">User Management</a></div>
            <h1>{{ $user->exists ? 'Edit User' : 'Add User' }}</h1>
            <p>Set the account details and choose which modules this user can access.</p>
        </div>
        <a class="btn btn-outline" href="{{ route('users.index') }}">Back to Users</a>
    </div>

    <form method="post" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}">
        @csrf
        @if($user->exists)
            @method('PUT')
        @endif

        <section class="card">
            <h2>Account details</h2>
            <div class="grid">
                <div class="field">
                    <label for="name">Name <span class="required">*</span></label>
                    <input class="control" id="name" name="name" value="{{ old('name', $user->name) }}" required autocomplete="name">
                    @error('name')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="email">Email <span class="required">*</span></label>
                    <input class="control" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="email">
                    @error('email')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="password">Password @if(! $user->exists)<span class="required">*</span>@endif</label>
                    <input class="control" id="password" name="password" type="password" @required(! $user->exists) autocomplete="new-password">
                    <div class="help">{{ $user->exists ? 'Leave blank to keep the current password.' : 'Use at least 12 characters.' }}</div>
                    @error('password')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="password_confirmation">Confirm password @if(! $user->exists)<span class="required">*</span>@endif</label>
                    <input class="control" id="password_confirmation" name="password_confirmation" type="password" @required(! $user->exists) autocomplete="new-password">
                </div>
            </div>
        </section>

        <section class="card">
            <h2>Module access</h2>
            <p class="muted">Selecting a module grants the permissions associated with that module.</p>
            <div class="grid">
                @foreach($modules as $moduleKey => $module)
                    <label class="check-line">
                        <input type="checkbox" name="modules[]" value="{{ $moduleKey }}" @checked(in_array($moduleKey, $selectedModules, true))>
                        {{ $module['label'] }}
                    </label>
                @endforeach
            </div>
            @error('modules')<div class="error">{{ $message }}</div>@enderror
            @error('modules.*')<div class="error">{{ $message }}</div>@enderror
        </section>

        <div class="actions">
            <button class="btn btn-primary" type="submit">{{ $user->exists ? 'Save Changes' : 'Create User' }}</button>
            <a class="btn btn-outline" href="{{ route('users.index') }}">Cancel</a>
        </div>
    </form>
@endsection
