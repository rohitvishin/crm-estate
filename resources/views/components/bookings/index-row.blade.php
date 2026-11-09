@props(['booking'])

<tr>
    <td><a class="table-link" href="{{ route('bookings.show', $booking->id) }}">{{ $booking->booking_number }}</a></td>
    <td>{{ \Illuminate\Support\Carbon::parse($booking->booking_date)->format('d M Y') }}</td>
    <td>{{ $booking->unit_number }}</td>
    <td>{{ trim($booking->first_name.' '.$booking->last_name) }}</td>
    <td><span class="pill {{ str($booking->booking_status)->slug('_') }}">{{ str($booking->booking_status)->replace('_', ' ')->title() }}</span></td>
    <td>Rs. {{ number_format((float) $booking->agreement_value, 2, '.', ',') }}</td>
</tr>
