<div class="d-flex justify-content-end sticky common-pagination" >
    {{ $pending_tickets->withQueryString()->links('pagination::bootstrap-5') }}
</div>

<div class="common-table-container">
<table class="table table-bordered table-responsive table-hover align-middle caption-top pending-invoice-exceptional-tickets-table" width="100%" >
    <thead class="table-light text-center col-small">
        <tr>
            <th class="col-small"></th>
            <th class="col-medium">Receipt</th>
            <th class="col-medium">Support Type</th>
            <th class="col-large">Issue Description</th>
            <th class="col-medium">Product Model</th>
            <th class="col-medium">Status</th>
        </tr>
    </thead>

    <tbody class="text-center">
        @foreach ($pending_tickets as $ticket)
            
            <tr>
                <td>
                    <a href="/invoice-exceptional-menu-details/{{ $ticket->id }}">
                        <button><i class="ti-arrow-right" ></i></button>
                    </a>
                </td>
                <td>{{ $ticket->ticket_receipt }}</td>
                <td>
                    
                    <span class="badge rounded-pill bg-{{ $ticket->support_type_data['color'] ?? 'primary' }} px-3 py-2 text-wrap text-start">
                        {{ $ticket->support_type_data['text'] }}
                    </span>
                </td>
                <td>{{ $ticket->description }}</td>
                <td>{{ $ticket->product_model }}</td>
                <td>
                    <span class="badge rounded-pill bg-{{ $ticket->status_data['color'] ?? 'primary' }} px-3 py-2 text-wrap text-start">
                        {{ $ticket->status_data['text'] }}
                    </span>
                </td>
            </tr>
                
        @endforeach
    </tbody>
</table>
</div>