<table id="overall-all-hps-warehouse-items-table" class="table table-bordered table-responsive table-hover align-middle overflow-auto ">
    <thead class="table-light text-center col-small">
        <tr>
            <th>T1</th>
            <th>PO Number</th>
            <th>Total</th>
            <th>Remained</th>
            <th>Action</th>

            
        </tr>
    </thead>

    <tbody class="text-center">
        @foreach($purchase_orders as $item)
            <tr>
                <td>
                    <span class="badge rounded-pill bg-{{ $item->t1_data['color'] ?? 'primary' }} px-3 py-2 text-wrap text-start">
                        {{ $item->t1_data['text'] }}
                    </span>
                </td>
                <td>{{ $item->po_number}}</td>
                <td>{{ number_format($item->total_money ?? 0, 0, ',', '.')}}</td>
                <td>{{ number_format($item->remained_money ?? 0, 0, ',', '.')}}</td>
                <td class="text-end justify-content-center" style="width:20%">

                    @php
                        $attachment = $item->active_attachments->first();
                    @endphp

                    @if ($attachment && $attachment->file_path)
                        <a
                            href="{{ asset('attachments/' . $attachment->file_path) }}"
                            target="_blank"
                            class="btn btn-sm btn-outline-primary">
                            <i class="ti-eye"></i>
                        </a>

                        <a
                            href="{{ asset('attachments/' . $attachment->file_path) }}"
                            download="{{ $attachment->name ?? 'attachment.pdf' }}"
                            class="btn btn-sm btn-outline-secondary">
                            <i class="ti-download"></i>
                        </a>
                    @else
                        <span class="text-muted small">Không có file</span>
                    @endif
                    
                    @php
                        $attachmentItems = $item->active_attachments->map(function ($a) {
                            return [
                                'id'   => $a->id,
                                'name' => $a->name,
                                'url'  => asset('attachments/' . $a->file_path),
                            ];
                        })->values();
                    @endphp
                    <button type="button" 
                        class="btn btn-sm btn-outline-danger btn-edit-po js-input-required-btn"
                        data-id="{{ $item->id }}"
                        data-t1="{{ $item->t1 }}"
                        data-po_number="{{ $item->po_number }}"
                        data-total_money="{{ $item->total_money }}"
                        data-remained_money="{{ $item->remained_money }}"
                        data-start_date="{{ $item->start_date }}"
                        data-end_date="{{ $item->end_date }}"
                        data-status="{{ $item->status }}"
                        data-attachments="{{ json_encode($attachmentItems, JSON_UNESCAPED_UNICODE) }}"
                        data-target="edit-hps-purchase-order"><i class="ti-pencil"></i></button>

                </td>
                

            </tr>
        @endforeach
    </tbody>

</table>