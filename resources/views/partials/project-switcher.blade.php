@if($availableProjects->isNotEmpty())
    <form class="project-switcher" method="post" action="{{ route('projects.switch') }}">
        @csrf
        @if(request()->routeIs('projects.show', 'projects.edit'))
            <input type="hidden" name="return_to_project" value="{{ request()->routeIs('projects.show') ? 'show' : 'edit' }}">
        @endif
        <label class="sr-only" for="current-project">Current project</label>
        <select id="current-project" name="project_id" aria-label="Switch project" onchange="this.form.submit()">
            @foreach($availableProjects as $project)
                <option value="{{ $project->id }}" @selected($currentProject?->id === $project->id)>
                    {{ $project->name }}{{ $project->code ? ' · '.$project->code : '' }}
                </option>
            @endforeach
        </select>
    </form>
@endif
