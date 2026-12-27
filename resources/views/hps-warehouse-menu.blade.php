<!DOCTYPE html>
<html>
    <head>

        <title>CENTRA</title>
        <meta charset="utf-8">
        <link rel="icon" type="image/png" href="{{ asset('imgs/logo.png') }}">
        @vite(['resources/js/app.js', 'resources/js/hps-warehouse.js',  'resources/css/icons/themify-icons.css', ])
    </head>

    <body class="background-enable">

        <x-common-header title="Quản lý kho HPS">
            <li>
                <a href="{{ url('/main-menu') }}" class="button">
                    <button><i class="ti-home"></i>
                    Home
                    </button>
                </a>
            </li>
            <li>
                <div class="search-container">
                    <form action="">
                        <button type="button" id="btn-toggle-search" class="nav-btn search-btn">
                            <i class="ti-search"></i> Search
                        </button>

                        <div id="search-dropdown" class="search-dropdown-box hidden">
                            <div class="search-input-group">
                                
                                @livewire('quick-search-dropdown')
                            </div>
                        </div>
                    </form>
                </div>
            </li>
        </x-common-header>

        @if (auth()->user()->hasRole('ROLE_SUPER_ADMIN') || auth()->user()->hasRole('ROLE_HPS_WAREHOUSE_ADMIN'))
            <div class="d-flex justify-content-end m-3">
                
                <div
                    class="bg-white rounded shadow-sm  p-3 overflow-auto ticket-table always-visible"
                    style="width: 600px; max-width: 100%; max-height: 280px;"
                >
                <span>Current Valid PO</span>
                    <div id="valid-hps-po-table-container">
                        @include('tables.valid-hps-po-table')
                    </div>
                </div>
            </div>

            <div class="bg-white rounded shadow-sm ticket-table m-3 p-3 overflow-auto ticket-table always-visible" id="overall-all-hps-items-container"  >
                                
                <div class="common-table-filter">
                    <div class="filter-group">
                        <h2>All HPS Units</h2>
                        <div class="search-box">
                            <i class="ti-search"></i>
                            <input class="ajax-search" type="text" placeholder="Search model">
                        </div>
                    </div>
                </div>

                <div id="overall-all-hps-items-table-container">
                    @include('tables.overall-all-hps-items-table')
                    
                </div>
                

            </div>
        @endif
        
        <div class="container-fluid p-5 " style="flex: 1; height: calc(100vh - 10vh); ">
            <div class="row" style="height: 100%; flex-wrap: nowrap; align-items: center">
                <div class="col-2 d-flex justify-content-center align-items-center flex-column gap-3">

                    @if (auth()->user()->hasRole('ROLE_SUPER_ADMIN') || auth()->user()->hasRole('ROLE_HPS_WAREHOUSE_ADMIN'))
                        <button type="button" class="js-input-required-btn" data-target="import-hps-warehouse-item-form"><i class="ti-plus"></i> Nhập kho</button>
                        <button type="button" class="js-input-required-btn" data-target="add-hps-purchase-order"><i class="ti-money"></i> Thêm PO</button>

                    @endif

                    <button class="btn btn-primary table-btn w-100 position-relative" id="show-all-items-btn" data-target = "all-hps-items-container">
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            {{$items->total()}}
                        </span>
                        <i class="ti-list"></i> 
                        Show All
                    </button>

                    <button class="btn btn-primary table-btn w-100 position-relative" id="show-pending-items-btn" data-target = "pending-hps-items-container">
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            {{$pending_items->total()}}
                        </span>
                        <i class="ti-timer"></i> 
                        Show Pending Items
                    </button>


                </div>

                <div class="col-10 h-100 overflow-auto">
                    <div class="bg-white p-3 rounded shadow-sm ticket-table" id="all-hps-items-container">
                        <div class="common-table-filter">
                            <div class="filter-group">
                                <div class="search-box">
                                    <i class="ti-search"></i>
                                    <input type="text" placeholder="Search Serial, Box SN, Product Number, Model, Invoice" id="search-hps-warehouse-input" class="ajax-search">
                                </div>
                            </div>
                            
                            <div class="filter-group">
                                <div class="text-gray-500 fs-7 me-2">Current Status:</div>
                                <select name="current_status"  class="ajax-filter">
                                    <option value="">All</option>
                                    <option value="1">Đang lưu kho</option>
                                    <option value="2">Đã hủy</option>
                                    <option value="3">Đã xuất máy, chờ thu hồi</option>
                                    <option value="4">Chờ hủy</option>
                                    <option value="5">Handover</option>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <div class="text-gray-500 fs-7 me-2">Current Site:</div>
                                <select name="current_site" class="ajax-filter">
                                    <option value="">All</option>
                                    <option value="1">HCM</option>
                                    <option value="2">HN</option>
                                    <option value="3">DN</option>
                                    <option value="4">CT</option>
                                </select>
                            </div>

                            <div class="filter-group">
                                <div class="text-gray-500 fs-7 me-2">Tình trạng máy:</div>
                                <select name="unit_re_import_status" class="ajax-filter">
                                    <option value="">All</option>
                                    <option value="1">New</option>
                                    <option value="2">Good</option>
                                    <option value="3">DOA</option>
                                    <option value="4">Not good</option>
                                    <option value="5">Scrap</option>

                                </select>
                            </div>

                            


                        </div>
                        <div id="all-hps-items-table-container">
                            @include('tables.hps-warehouse-items-table')
                        </div>

                    </div>


                    <div class="bg-white p-3 rounded shadow-sm ticket-table d-none" id="pending-hps-items-container" >
                        <div class="common-table-filter">
                            <div class="filter-group">
                                <div class="search-box">
                                    <i class="ti-search"></i>
                                    <input type="text" placeholder="Search Serial, Box SN, Product Number, Model, Invoice" id="search-hps-warehouse-input" class="ajax-search">
                                </div>
                            </div>
                            
                        
                            
                            <div class="filter-group">
                                <div class="text-gray-500 fs-7 me-2">Site:</div>
                                <select name="current_site" class="ajax-filter">
                                    <option value="">All</option>
                                    <option value="1">HCM</option>
                                    <option value="2">HN</option>
                                    <option value="3">DN</option>
                                    <option value="4">CT</option>
                                </select>
                            </div>

                            

                            


                        </div>
                        <div id="pending-hps-items-table-container">
                            @include('tables.hps-warehouse-pending-items-table')
                        </div>

                    </div>
                </div>
            </div>
        </div>
        

    <x-common-ticket-form title="Nhập kho" id="import-hps-warehouse-item-form" action1="/import-asset">
        @method('POST')

        <table class="table" id="items-table">
            <thead>
                <tr>
                    <th width="15%">Serial Number</th>
                    <th width="15%">Product Number</th>
                    <th width="25%">Model</th>
                    <th width="15%">PO Number/E-Claim</th>
                    <th width="15%">Price</th>
                    <th width="15%">Note</th>
                    <th width="10%"></th>
                </tr>
            </thead>

            <tbody id="items-body">
                <tr>
                    <td>
                        <input type="text"
                            name="serial_number[]"
                            class="form-control"
                            required>
                    </td>


                    <td>
                        <input type="text"
                            name="product_number[]"
                            class="form-control"
                            required>
                    </td>

                    <td>
                        <input type="text"
                            name="model[]"
                            class="form-control"
                            readonly
                            required>
                    </td>

                    <td>
                        <input type="text"
                            name="po_number[]"
                            class="form-control"
                            >
                    </td>

                    <td>
                        <input type="text"
                            name="price[]"
                            class="form-control currency-input"
                            >
                    </td>

                    <td>
                        <input type="text"
                            name="note[]"
                            class="form-control"
                            >
                    </td>

                    <td>
                        <button type="button" class="btn btn-danger remove-row">
                            X
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>

        <button type="button" class="btn btn-primary" id="add-row">
            + Add Row
        </button>

        <label>Import Souce</label>
        <select name="import_source" class="ticket-form-body-input" required>
            <option value="1">FPT</option>  
            <option value="2">DGW</option>
            <option value="3">SRFR</option>

        </select>

        <label>PO Type</label>
        <select name="po_type" class="ticket-form-body-input" required>
            <option value="1">E-Claim</option>  
            <option value="2">PO Remaining</option>
            <option value="3">Forecast</option>

        </select>

        <label>Import Status</label>
        <select name="import_status" class="ticket-form-body-input" required>
            <option value="1">New FB</option>  
            <option value="2">RFB</option>

        </select>

        <label>Trạng thái máy</label>
        <select name="unit_re_import_status" class="ticket-form-body-input" required>
            <option value="1">New</option>  
            <option value="2">Good</option>
            <option value="3">DOA</option>  
            <option value="4">Not good</option>
            <option value="5">Scrap</option>

        </select>

        <label>Site</label>
        <select name="site" class="ticket-form-body-input" required>
            <option value="1">HCM</option>  
            <option value="2">HN</option>
            <option value="3">DN</option>  
            <option value="4">CT</option>

        </select>

        <label>Location</label>
        <input type="text"
            name="location"
            class="form-control"
            >

        <label>Invoice</label>
        <input type="text" name="invoice" class="form-control" placeholder="Ví dụ: 1K25TPP_123456_BBBG">

        

        <label>Attach File:</label>
        <div class="upload-group ">
            <input class="ticket-form-body-input file-input" type="file" name="attachments[]" multiple>
            <ul class="file-list"></ul>
        </div>

        <x-slot:footer>
            <button class="ticket-form-body-input" type="submit">Nhập kho</button> 
        </x-slot:footer>
        


    </x-common-ticket-form>

    <x-common-ticket-form title="Thêm PO" id="add-hps-purchase-order" action1="/add-hps-purchase-order">
        @method('POST')
        <label>T1</label>
        <select name="t1" class="ticket-form-body-input" required>
            <option value="1">FPT</option>  
            <option value="2">DGW</option>

        </select>

        <label>PO Number</label>
        <input type="number"
            name="po_number"
            class="ticket-form-body-input"
            required>

        <label>Tổng giá trị PO</label>
        <input type="text"
            name="total_money"
            class="form-control currency-input"
            required>

        <label>Start Date</label>
        <input type="date"
            name="start_date"
            class="ticket-form-body-input"
            required>
        
        <label>End Date</label>
        <input type="date"
            name="end_date"
            class="ticket-form-body-input"
            required>

        <label>Attach File (Đính kèm duy nhất 1 file)</label>
        <div class="upload-group ">
            <input class="ticket-form-body-input file-input" type="file" name="attachments[]" multiple required>
            <ul class="file-list"></ul>
        </div>

        <x-slot:footer>
            <button class="ticket-form-body-input" type="submit">Thêm PO</button> 
        </x-slot:footer>

    </x-common-ticket-form>

    <x-common-ticket-form title="Edit PO" id="edit-hps-purchase-order" action1="">
        @method('PATCH')
        <label>T1</label>
        <select name="t1" class="ticket-form-body-input" id="edit-t1" required>
            <option value="1">FPT</option>  
            <option value="2">DGW</option>

        </select>

        <label>PO Number</label>
        <input type="number"
            name="po_number"
            class="ticket-form-body-input"
            id="edit-po-number"
            required>

        <label>Tổng giá trị PO</label>
        <input type="text"
            name="total_money"
            class="form-control currency-input"
            id="edit-total-money"
            required>

        <label>Số tiền còn lại</label>
        <input type="text"
            name="remained_money"
            class="form-control currency-input"
            id="edit-remained-money"
            required>

        <label>Start Date</label>
        <input type="date"
            name="start_date"
            class="ticket-form-body-input"
            id="edit-start-date"
            required>
        
        <label>End Date</label>
        <input type="date"
            name="end_date"
            class="ticket-form-body-input"
            id="edit-end-date"
            required>

        <label>Status</label>
        <select name="status" class="ticket-form-body-input" id="edit-status" required>
            <option value="1">Valid</option>  
            <option value="2">Invalid</option>

        </select>

        <label><b>Attachments</b></label>
        <x-common-attachments-table>
            <tbody id="edit-attachments-tbody"></tbody>
        </x-common-attachments-table>
                
        <small class="text-muted">Tích vào ô "Xóa" nếu muốn gỡ bỏ file đính kèm trước đó.</small>
       

        <label>Attach File (Đính kèm duy nhất 1 file)</label>
        <div class="upload-group ">
            <input class="ticket-form-body-input file-input" type="file" name="attachments[]" multiple id="edit-attachments">
            <ul class="file-list"></ul>
        </div>

        <x-slot:footer>
            <button class="ticket-form-body-input" type="submit">Edit PO</button> 
        </x-slot:footer>

    </x-common-ticket-form>
    </body>
</html>