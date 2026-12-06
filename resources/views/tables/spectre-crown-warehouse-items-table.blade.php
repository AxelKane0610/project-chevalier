
<div class="d-flex justify-content-end">
    {{ $items->withQueryString()->links('pagination::bootstrap-5') }}
</div>

<div class="common-table-container">
    <table id="spectre-crown-warehouse-items-table" class="table table-bordered table-responsive table-hover align-middle caption-top" width="100%" >
        <thead class="table-light text-center col-small">
            <tr>
                <th class="col-small"></th>
                <th class="col-medium">Asset Tag</th>
                <th class="col-medium">Serial Number</th>
                <th class="col-medium">Box SN</th>
                <th class="col-medium">Product Number</th>
                <th class="col-large">Model</th>
                <th class="col-medium">Category</th>
                <th class="col-medium">Warehouse</th>
                <th class="col-medium">Available Status</th>
                <th class="col-medium">Condition</th>
            </tr>

        </thead>

        <tbody class="text-center">
            @foreach ($items as $item)
                
                <tr
                    data-category="{{ $item->category }}"
                    data-warehouse="{{ $item->warehouse }}"
                    data-availability="{{ $item->available_status }}"
                    data-condition="{{ $item->condition }}"
                >
                    <td>
                        <a href="/spectre-crown-warehouse-item-details/{{ $item->id }}">
                            <button><i class="ti-arrow-right" ></i></button>
                        </a>
                    </td>
                    <td>{{ $item->asset_tag }}</td>
                    <td>{{ $item->serial_number }}</td>
                    <td>{{ $item->box_serial_number }}</td>
                    <td>{{ $item->product_number }}</td>
                    <td>{{ $item->model }}</td>
                    
                    <td>
                        <span class="badge rounded-pill bg-{{ $item->category_data['color'] ?? 'primary' }} px-3 py-2">
                            {{ $item->category_data['text'] }}
                        </span>
                    </td>
                    <td>
                        <span class="badge rounded-pill bg-{{ $item->warehouse_data['color'] ?? 'primary' }} px-3 py-2">
                            {{ $item->warehouse_data['text'] }}
                        </span>
                    </td>
                    <td>
                        <span class="badge rounded-pill bg-{{ $item->available_status_data['color'] ?? 'primary' }} px-3 py-2">
                            {{ $item->available_status_data['text'] }}
                        </span>
                    </td>
                    <td>
                        <span class="badge rounded-pill bg-{{ $item->condition_data['color'] ?? 'primary' }} px-3 py-2">
                            {{ $item->condition_data['text'] }}
                        </span>
                    </td>

                </tr>
            @endforeach
        </tbody>

    </table>
</div>

    

