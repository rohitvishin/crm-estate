@extends('layouts.crm')

@section('title', 'Bookings')

@section('content')
    <div class="crumb">Workspace / Bookings</div>
    <div class="title-row">
        <div>
            <h1>Bookings</h1>
            <p>{{ $currentProject?->name ?? 'All projects' }} · {{ $bookings->total() }} {{ str('booking')->plural($bookings->total()) }}</p>
        </div>
        @if(auth()->user()->hasPermission('bookings.create'))
            <div class="actions">
                <a class="btn btn-primary" href="{{ route('bookings.create') }}">＋ New Booking</a>
            </div>
        @endif
    </div>

    <section class="card">
        @if($bookings->isEmpty())
            <div class="empty">No bookings have been created yet.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Booking</th>
                            <th>Date</th>
                            <th>Unit</th>
                            <th>Customer</th>
                            <th>Status</th>
                            <th>Agreement value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($bookings as $booking)
                            <tr>
                                <td><a class="table-link" href="{{ route('bookings.show', $booking->id) }}">{{ $booking->booking_number }}</a></td>
                                <td>{{ \Illuminate\Support\Carbon::parse($booking->booking_date)->format('d M Y') }}</td>
                                <td>{{ $booking->unit_number }}</td>
                                <td>{{ trim($booking->first_name.' '.$booking->last_name) }}</td>
                                <td><span class="pill {{ str($booking->booking_status)->slug('_') }}">{{ str($booking->booking_status)->replace('_', ' ')->title() }}</span></td>
                                <td>Rs. {{ number_format((float) $booking->agreement_value, 2, '.', ',') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $bookings->links() }}</div>
        @endif
    </section>
@endsection
