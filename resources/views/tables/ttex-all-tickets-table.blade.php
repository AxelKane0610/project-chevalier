<div class="d-flex justify-content-end sticky common-pagination" >
    {{ $tickets->withQueryString()->links('pagination::bootstrap-5') }}
</div>


<div class="common-table-container" style="overflow-y: scroll; height: 100%">
    <table id="all-ttex-tickets-table" class="table table-bordered table-responsive table-hover align-middle caption-top " width="100%" >
        <thead class="table-light text-center col-small">
            <tr>
                <th class="col-small"></th>
                <th class="col-medium">TTEX Bill</th>
                <th class="col-medium">User Owner</th>
                <th class="col-large">Người gửi</th>
                <th class="col-large">Người nhận</th>
                <th class="col-large">Mô tả hàng hóa</th>
                <th class="col-medium">Note</th>
                <th class="col-medium">Status</th>
            </tr>

        </thead>

        <tbody class="text-center">
            @foreach ($tickets as $ticket)
                
                    <tr>
                        <td>
                            <a href="/ttex-tickets-menu-details/{{ $ticket->id }}">
                                <button><i class="ti-arrow-right" ></i></button>
                            </a>
                        </td>
                        <td>{{ $ticket->ttex_bill }}</td>
                        <td>{{ $ticket->user_owner->fullname ?? 'N/A' }}</td>
                        <td>{{ $ticket->sender_info }}</td>
                        <td>{{ $ticket->receiver_info }}</td>
                        <td>{{ $ticket->shipment_description }}</td>
                        <td>{{ $ticket->note }}</td>
                        <td>
                            <span class="badge rounded-pill bg-{{ $ticket->status_data['color'] ?? 'primary' }} px-3 py-2">
                                {{ $ticket->status_data['text'] }}
                            </span>
                        </td>
                    </tr>
                    
            @endforeach
        </tbody>

        
    </table>

</div>

    
