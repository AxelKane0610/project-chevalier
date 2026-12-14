<div class="d-flex justify-content-end">
    {{ $tickets->withQueryString()->links('pagination::bootstrap-5') }}
</div>

<div class="common-table-container">
    <table id="pending-loan-unit-part-tickets-table" class="table table-bordered table-responsive table-hover align-middle caption-top" width="100%" >
        <thead class="table-light text-center col-small">
            <tr>
                <th class="col-small"></th>
                <th class="col-medium">Receipt</th>
                <th class="col-medium">User Owner</th>
                <th class="col-small">Status</th>
                <th class="col-medium">Customer Unit Info</th>
                <th class="col-medium">Original Parts</th>
                <th class="col-small">Created At</th>
            </tr>

        </thead>

        <tbody class="text-center">
            @foreach ($tickets as $ticket)
                <tr>
                    <td>
                        
                        <a href="/loan-unit-part-ticket-details/{{ $ticket->id }}">
                            <button><i class="ti-arrow-right" ></i></button>
                        </a>
                        
                    </td>
                    <td>{{ $ticket->ticket_receipt }}</td>
                    <td>{{ $ticket->user_owner->fullname }}</td>
                    <td>
                        <span class="badge rounded-pill bg-{{ $ticket->status_data['color'] ?? 'primary' }} px-3 py-2">
                            {{ $ticket->status_data['text'] }}
                        </span>
                    </td>
                    <td>{{ $ticket->customer_unit_info }}</td>
                    <td>{{ $ticket->all_originals ?: 'N/A' }}</td>
                    <td>{{ $ticket->created_at->format('d/m/Y H:i') }}</td>

                </tr>
            @endforeach
        </tbody>
    </table>
</div>