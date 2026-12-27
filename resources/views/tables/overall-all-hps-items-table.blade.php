<div class="common-table-container">



    <table id="overall-all-hps-warehouse-items-table" class="table table-bordered table-responsive table-hover align-middle overflow-auto ">
        <thead class="table-light text-center col-small">
            <tr>
                <th class="col-medium">Product</th>
                <th class="col-small">Status</th>
                <th class="col-small">HCM</th>
                <th class="col-small">HN</th>
                <th class="col-small">DN</th>
                <th class="col-small">CT</th>
            </tr>
        </thead>

        <tbody class="text-center">
            @foreach ($all_hps_items as $productNumber => $statuses)
                @php
                    $byStatus = $statuses->keyBy(fn ($r) => (string) $r->unit_re_import_status);
                @endphp

                @foreach ($statusMap as $statusCode => $statusLabel)
                    @php
                        $row = $byStatus->get((string) $statusCode);
                    @endphp
                    <tr>
                        <td class="text-start">
                            @if ($loop->first)
                                {{ $productNumber }}  - {{ $statuses->first()?->model }} 
                            @endif
                        </td>
                        <td>{{ $statusLabel }}</td>
                        <td>{{ $row->HCM ?? '' }}</td>
                        <td>{{ $row->HN ?? '' }}</td>
                        <td>{{ $row->DN ?? '' }}</td>
                        <td>{{ $row->CT ?? '' }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>
</div>