<!DOCTYPE html>
<html>
    <head>
        <title>CENTRA</title>
        <meta charset="utf-8">
        <link rel="icon" type="image/png" href="{{ asset('imgs/logo.png') }}">
        @vite([ 'resources/js/app.js', 'resources/css/icons/themify-icons.css', 'resources/js/invoice-exceptional.js'])
        
    </head>

    <body>

        

        <x-common-header title="Invoice Exceptional">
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

            
        <div class="container-fluid p-5 " style="flex: 1; height: calc(100vh - 10vh); overflow: hidden;">
            <div class="row" style="height: 100%; flex-wrap: nowrap; align-items: center">
                <div class="col-2 d-flex justify-content-center align-items-center flex-column gap-3">
                    <button type="button" class="js-input-required-btn" id="create-invoice-exceptional-ticket-btn" data-target="create-invoice-exceptional-ticket-form"><i class="ti-plus"></i> Create Ticket</button>
                    
                    <button class="btn btn-primary table-btn w-100 position-relative" id="show-pending-invoice-exceptional-tickets-btn" data-target = "pending-invoice-exceptional-tickets-container">
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            {{$pending_tickets->count()}}
                        </span>
                        <i class="ti-timer"></i> 
                        Show Pending Tickets
                    </button>
                    <button class="btn btn-primary table-btn w-100 position-relative" id="show-all-invoice-exceptional-tickets-btn" data-target = "all-invoice-exceptional-tickets-container">
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            {{$all_tickets->total()}}
                        </span>
                        <i class="ti-check"></i> 
                        Show All Tickets
                    </button>

                </div>

                <div class="col-10 h-100 overflow-auto">
                    <div class="bg-white p-3 rounded shadow-sm ticket-table" id="pending-invoice-exceptional-tickets-container">
                        <div class="common-table-filter">
                            <div class="filter-group">
                                <h2>Pending Tickets</h2>
                                <div class="search-box">
                                    <i class="ti-search"></i>
                                    <input class="ajax-search" type="text" placeholder="Search Receipt, số Invoice, SN & PN" id="search-invoice-exceptional-receipt-input">
                                </div>
                            </div>

                            <div class="filter-group">
                                <div class="text-gray-500 fs-7 me-2">Support Type</div>
                                <select class="ajax-filter" name="support_type">
                                    <option value="">All</option>
                                    <option value="1">Hóa đơn xuất sau (1 máy)</option>
                                    <option value="2">Hóa đơn xuất sau (Nhiều máy)</option>
                                    <option value="3">Kích hoạt bảo hành (1 máy)</option>
                                    <option value="4">Kích hoạt bảo hành (Nhiều máy)</option>


                                    
                                </select>
                            </div>

                            <div class="filter-group">
                                <div class="text-gray-500 fs-7 me-2">Ticket Status</div>
                                <select class="ajax-filter" name="status">
                                    <option value="">All</option>
                                    <option value="1">Open</option>
                                    <option value="2">Waiting approve invoice</option>
                                    <option value="3">Waiting re-activate warranty</option>

                                    
                                </select>
                            </div>

                        </div>

                        <div id="pending-invoice-exception-tickets-table-container">
                            @include('tables.pending-invoice-exceptional-tickets-table')
                        </div>

                        

                        
                    </div>

                    <div class="bg-white p-3 rounded shadow-sm ticket-table d-none" id="all-invoice-exceptional-tickets-container">
                        
                        <div class="common-table-filter">
                            <div class="filter-group">
                                <h2>All Tickets</h2>
                                <div class="search-box">
                                    <i class="ti-search"></i>
                                    <input class="ajax-search" type="text" placeholder="Search Receipt, số Invoice, SN & PN" id="search-invoice-exceptional-receipt-input">
                                </div>
                            </div>

                            <div class="filter-group">
                                <div class="text-gray-500 fs-7 me-2">Support Type</div>
                                <select class="ajax-filter" name="support_type">
                                    <option value="">All</option>
                                    <option value="1">Hóa đơn xuất sau (1 máy)</option>
                                    <option value="2">Hóa đơn xuất sau (Nhiều máy)</option>
                                    <option value="3">Kích hoạt bảo hành (1 máy)</option>
                                    <option value="4">Kích hoạt bảo hành (Nhiều máy)</option>


                                    
                                </select>
                            </div>

                            <div class="filter-group">
                                <div class="text-gray-500 fs-7 me-2">Ticket Status</div>
                                <select class="ajax-filter" name="status">
                                    <option value="">All</option>
                                    <option value="1">Open</option>
                                    <option value="2">Waiting approve invoice</option>
                                    <option value="3">Waiting re-activate warranty</option>
                                    <option value="4">Completed</option>
                                    <option value="5">Rejected</option>

                                    
                                </select>
                            </div>

                        </div>

                        <div id="all-invoice-exception-tickets-table-container">
                            @include('tables.all-invoice-exceptional-tickets-table')
                        </div>

                        
                    </div>

                </div>
            </div>
        </div>
            

            

        <x-common-ticket-form title="Invoice Exceptional Ticket Form" action1="/create-invoice-exceptional-ticket" id="create-invoice-exceptional-ticket-form">

            <label class="ticket-form-body-input">Receipt</label>
            <input type="text" class="ticket-form-body-input" placeholder="Nhập số phiếu" name="ticket_receipt" required>

            <label class="ticket-form-body-input">Invoice Number</label>
            <input type="text" class="ticket-form-body-input" placeholder="Nhập số hóa đơn" name="invoice_number" required>

            <label class="ticket-form-body-input">Serial Number</label>
            <input type="text" class="ticket-form-body-input" placeholder="Nhập số serial" name="serial_number" required>

            <label class="ticket-form-body-input">Product Number</label>
            <input type="text" class="ticket-form-body-input" placeholder="Nhập số product" name="product_number" required>

            <label class="ticket-form-body-input">Product Model</label>
            <input type="text" class="ticket-form-body-input" placeholder="Nhập model máy" name="product_model" required>

            <label class="ticket-form-body-input">Invoice Date</label>
            <input type="date" class="ticket-form-body-input" placeholder="Nhập ngày của hóa đơn" name="invoice_date" required>

            <label class="ticket-form-body-input">Expired Date</label>
            <input type="date" class="ticket-form-body-input" placeholder="Nhập ngày expired" name="expired_date" required>

            <label class="ticket-form-body-input">Retail Name</label>
            <input type="text" class="ticket-form-body-input" placeholder="Nhập tên retail" name="retail_name" required>

            <label class="ticket-form-body-input">Company/Customer Name</label>
            <input type="text" class="ticket-form-body-input" placeholder="Nhập tên công ty/tên khách hàng" name="company_customer_name" required>

            <label class="ticket-form-body-input">Support Type</label>
            <select name="support_type" class="ticket-form-body-input">
                <option value="1">Hóa đơn xuất sau (1 máy)</option>
                <option value="2">Hóa đơn xuất sau (Nhiều máy)</option>
                <option value="3">Kích hoạt bảo hành (1 máy)</option>
                <option value="4">Kích hoạt bảo hành (Nhiều máy)</option>
            </select>


            <label class="ticket-form-body-input">Description</label>
            <textarea name="description" class="ticket-form-body-input multiple-row" placeholder="Nhập lỗi máy của KH" required></textarea>
            
            <label class="ticket-form-body-input">Attach File:</label>
            <div class="upload-group ">
                <input class="ticket-form-body-input file-input" type="file" name="attachments[]" multiple required>
                <ul class="file-list"></ul>
            </div>
            
            <x-slot:footer>
                <button class="ticket-form-body-input" type="submit" id="invoice-exceptional-ticket-submit-btn">Submit</button> 
            </x-slot:footer>
            
            <!-- class="ticket-form-body-input" id="software-ticket-submit-btn"-->

        </x-common-ticket-form>
    </body>

</html>