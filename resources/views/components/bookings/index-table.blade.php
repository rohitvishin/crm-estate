@props(['bookings'])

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
                        <x-bookings.index-row :booking="$booking" />
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $bookings->links() }}</div>
    @endif
</section>
