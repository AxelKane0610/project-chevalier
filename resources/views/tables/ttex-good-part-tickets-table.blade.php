<div class="common-table-container">
<table id="pending-ttex-tickets-table" class="table table-bordered table-responsive table-hover align-middle caption-top" width="100%">
    <thead class="table-light text-center col-small">
        <tr>
            <th class="col-small"></th>
            <th class="col-medium">Shipment Type</th>
            <th class="col-medium">Người gửi</th>
            <th class="col-medium">Người nhận</th>
            <th class="col-large">Mô tả hàng hóa</th>
            <th class="col-medium">Note</th>
            <th class="col-medium">Status</th>
        </tr>

    </thead>

    <tbody class="text-center">
        @foreach ($tickets_good_part_pending as $ticket)
            
            <tr>
                <td>

                    
                    <a href="/ttex-tickets-menu-details/{{ $ticket->id }}">
                        <button><i class="ti-arrow-right" ></i></button>
                    </a>
                </td>
                <td>
                    <span class="badge rounded-pill bg-{{ $ticket->shipment_type_data['color'] ?? 'primary' }} px-3 py-2 text-wrap text-start">
                        {{ $ticket->shipment_type_data['text'] }}
                    </span>
                </td>
                <td>{{ $ticket->sender_info  }}</td>
                <td>{{ $ticket->receiver_info }}</td>
                <td>{{ $ticket->shipment_description }}</td>
                <td>{{ $ticket->note }}</td>
                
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