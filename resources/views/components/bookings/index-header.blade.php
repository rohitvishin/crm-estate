@props(['currentProject', 'bookingCount', 'canCreate'])

<div class="crumb">Workspace / Bookings</div>
<div class="title-row">
    <div>
        <h1>Bookings</h1>
        <p>{{ $currentProject?->name ?? 'All projects' }} · {{ $bookingCount }} {{ str('booking')->plural($bookingCount) }}</p>
    </div>
    @if($canCreate)
        <div class="actions">
            <a class="btn btn-primary" href="{{ route('bookings.create') }}">＋ New Booking</a>
        </div>
    @endif
</div>
