@props(['currentProject', 'bookingCount', 'canCreate'])

<div class="crumb">Workspace / Bookings</div>
<div class="title-row">
    <div>
        <h1>Bookings</h1>
        <p>{{ $currentProject?->name ?? 'All projects' }} · {{ $bookingCount }} {{ str('booking')->plural($bookingCount) }}</p>
    </div>
    <div class="actions">
        <form method="get" action="{{ route('bookings.export') }}" class="inline-form">
            <div class="field">
                <label for="booking_date_from">Booking date from</label>
                <input class="control" id="booking_date_from" type="date" name="date_from" value="{{ old('date_from', request('date_from')) }}">
            </div>
            <div class="field">
                <label for="booking_date_to">Booking date to</label>
                <input class="control" id="booking_date_to" type="date" name="date_to" value="{{ old('date_to', request('date_to')) }}">
            </div>
            <button class="btn btn-outline" type="submit">↓ Export</button>
        </form>
        @if($canCreate)
            <a class="btn btn-primary" href="{{ route('bookings.create') }}">＋ New Booking</a>
        @endif
    </div>
</div>
