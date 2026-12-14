<div class="d-flex justify-content-end">
    {{ $all_tickets->withQueryString()->links('pagination::bootstrap-5') }}
</div>

<div class="common-table-container">
    <table id="all-loan-unit-part-tickets-table" class="table table-bordered table-responsive table-hover align-middle caption-top" width="100%" >
        <thead class="table-light text-center col-small">
            <tr>
                <th width="5%"></th>
                <th width="15%">Receipt</th>
                <th width="15%">User Owner</th>
                <th width="15%">Status</th>
                <th width="15%">Customer Unit Info</th>
            </tr>
            

        </thead>

        <tbody class="text-center">
            @foreach ($all_tickets as $ticket)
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

                </tr>
            @endforeach
        </tbody>
    </table>
</div>