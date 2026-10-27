@extends('layouts.crm')

@section('title', $project->exists ? 'Edit Project' : 'Add Project')

@section('content')
    <div class="title-row">
        <div>
            <div class="crumb"><a class="table-link" href="{{ route('projects.index') }}">Projects</a> / {{ $project->exists ? 'Edit' : 'New' }}</div>
            <h1>{{ $project->exists ? 'Edit project' : 'Add a project' }}</h1>
            <p>Project registration details are informational and do not determine legal compliance.</p>
        </div>
    </div>

    <form class="card" method="post" enctype="multipart/form-data" action="{{ $project->exists ? route('projects.update', $project) : route('projects.store') }}">
        @csrf
        @if($project->exists) @method('PUT') @endif
        <h2>Basic information</h2>
        <div class="grid">
            <div class="field span2">
                <label for="name">Project name <span class="required">*</span></label>
                <input class="control" id="name" name="name" required maxlength="255" value="{{ old('name', $project->name) }}">
                @error('name')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="code">Project code <span class="required">*</span></label>
                <input class="control" id="code" name="code" required maxlength="100" value="{{ old('code', $project->code) }}">
                @error('code')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="project_type">Project type</label>
                <select class="control" id="project_type" name="project_type">
                    <option value="">Select type</option>
                    @foreach(['residential' => 'Residential', 'commercial' => 'Commercial', 'mixed_use' => 'Mixed use', 'other' => 'Other'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('project_type', $project->project_type) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Project status <span class="required">*</span></label>
                <select class="control" id="status" name="status" required>
                    @foreach(['planning', 'active', 'under_construction', 'completed', 'on_hold', 'inactive'] as $status)
                        <option value="{{ $status }}" @selected(old('status', $project->status) === $status)>{{ str($status)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field full">
                <label for="description">Description</label>
                <textarea class="control textarea" id="description" name="description">{{ old('description', $project->description) }}</textarea>
            </div>
        </div>

        <h2 style="margin-top:25px">Location</h2>
        <div class="grid">
            <div class="field span2"><label for="address_line_1">Address line 1</label><input class="control" id="address_line_1" name="address_line_1" value="{{ old('address_line_1', $project->address_line_1) }}"></div>
            <div class="field span2"><label for="address_line_2">Address line 2</label><input class="control" id="address_line_2" name="address_line_2" value="{{ old('address_line_2', $project->address_line_2) }}"></div>
            <div class="field"><label for="city">City</label><input class="control" id="city" name="city" value="{{ old('city', $project->city) }}"></div>
            <div class="field"><label for="state">State</label><input class="control" id="state" name="state" value="{{ old('state', $project->state) }}"></div>
            <div class="field"><label for="pincode">PIN code</label><input class="control" id="pincode" name="pincode" value="{{ old('pincode', $project->pincode) }}"></div>
            <div class="field"><label for="country">Country</label><input class="control" id="country" name="country" value="{{ old('country', $project->country) }}"></div>
            <div class="field"><label for="latitude">Latitude</label><input class="control" id="latitude" type="number" step="0.0000001" min="-90" max="90" name="latitude" value="{{ old('latitude', $project->latitude) }}"></div>
            <div class="field"><label for="longitude">Longitude</label><input class="control" id="longitude" type="number" step="0.0000001" min="-180" max="180" name="longitude" value="{{ old('longitude', $project->longitude) }}"></div>
        </div>

        <h2 style="margin-top:25px">Registration and timeline</h2>
        <div class="grid">
            <div class="field"><label for="rera_number">RERA registration number</label><input class="control" id="rera_number" name="rera_number" value="{{ old('rera_number', $project->rera_number) }}"></div>
            <div class="field"><label for="rera_registration_date">RERA registration date</label><input class="control" id="rera_registration_date" type="date" name="rera_registration_date" value="{{ old('rera_registration_date', $project->rera_registration_date?->format('Y-m-d')) }}"></div>
            <div class="field"><label for="rera_valid_until">RERA valid until</label><input class="control" id="rera_valid_until" type="date" name="rera_valid_until" value="{{ old('rera_valid_until', $project->rera_valid_until?->format('Y-m-d')) }}"></div>
            <div class="field"><label for="launch_date">Launch date</label><input class="control" id="launch_date" type="date" name="launch_date" value="{{ old('launch_date', $project->launch_date?->format('Y-m-d')) }}"></div>
            <div class="field"><label for="construction_start_date">Construction start</label><input class="control" id="construction_start_date" type="date" name="construction_start_date" value="{{ old('construction_start_date', $project->construction_start_date?->format('Y-m-d')) }}"></div>
            <div class="field"><label for="expected_completion_date">Expected completion</label><input class="control" id="expected_completion_date" type="date" name="expected_completion_date" value="{{ old('expected_completion_date', $project->expected_completion_date?->format('Y-m-d') ?? $project->completion_date?->format('Y-m-d')) }}"></div>
            <div class="field"><label for="actual_completion_date">Actual completion</label><input class="control" id="actual_completion_date" type="date" name="actual_completion_date" value="{{ old('actual_completion_date', $project->actual_completion_date?->format('Y-m-d')) }}"></div>
            <div class="field"><label for="possession_start_date">Possession start</label><input class="control" id="possession_start_date" type="date" name="possession_start_date" value="{{ old('possession_start_date', $project->possession_start_date?->format('Y-m-d')) }}"></div>
        </div>

        <h2 style="margin-top:25px">Project contact and settings</h2>
        <div class="grid">
            <div class="field"><label for="contact_name">Contact name</label><input class="control" id="contact_name" name="contact_name" value="{{ old('contact_name', $project->contact_name) }}"></div>
            <div class="field"><label for="contact_email">Contact email</label><input class="control" id="contact_email" type="email" name="contact_email" value="{{ old('contact_email', $project->contact_email) }}"></div>
            <div class="field"><label for="contact_phone">Contact phone</label><input class="control" id="contact_phone" type="tel" name="contact_phone" value="{{ old('contact_phone', $project->contact_phone) }}"></div>
            <div class="field">
                <label for="default_payment_scheme_id">Default payment scheme</label>
                <select class="control" id="default_payment_scheme_id" name="default_payment_scheme_id">
                    <option value="">No default</option>
                    @foreach($schemes as $scheme)
                        <option value="{{ $scheme->id }}" @selected((string) old('default_payment_scheme_id', $project->default_payment_scheme_id) === (string) $scheme->id)>{{ $scheme->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field span2">
                <label for="cover_image">Project cover image</label>
                <input class="control" id="cover_image" type="file" name="cover_image" accept="image/jpeg,image/png,image/webp">
                <div class="help">JPG, PNG, or WebP up to 10 MB. Stored privately; access requires project permission.</div>
                @if($project->cover_image_path)
                    <div class="help"><a class="table-link" href="{{ route('projects.cover.download', $project) }}">Download current cover image</a></div>
                @endif
            </div>
            <div class="field full"><label for="notes">Project notes</label><textarea class="control textarea" id="notes" name="notes">{{ old('notes', $project->notes) }}</textarea></div>
        </div>
        <div class="actions" style="margin-top:20px">
            <button class="btn btn-primary" type="submit">{{ $project->exists ? 'Save changes' : 'Create project' }}</button>
            <a class="btn btn-outline" href="{{ $project->exists ? route('projects.show', $project) : route('projects.index') }}">Cancel</a>
        </div>
    </form>
@endsection
