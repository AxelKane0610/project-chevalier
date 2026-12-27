<?php

use App\Http\Controllers\UserController;
use App\Http\Controllers\EEGTicketsController;
use App\Models\EEG_Software_Ticket;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rules\Can;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\BBNTPartnerOnsiteController;
use App\Http\Controllers\HPSWarehouseController;
use App\Http\Controllers\InvoiceExceptionalTicketsController;
use App\Models\Laser_Engraving_Tickets_Model;
use App\Http\Controllers\LaserEngravingTicketsController;
use App\Http\Controllers\OutOfOfficeTicketsController;
use App\Models\Out_Of_Office_Tickets_Model;
use App\Http\Controllers\ThermalEventExceptionalTicketsController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SpectreCrownWarehouseController;
use App\Http\Controllers\LoanUnitPartTicketsController;
use App\Http\Controllers\ScrapRequestController;
use App\Http\Controllers\TrainingController;
use App\Http\Controllers\TTEXTicketsController;
use App\Http\Controllers\TestFetchXml;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect('/main-menu');
    }

    return redirect('/login');
});


Route::get('/login', [UserController::class, 'login'])->name('login');
Route::post('/login', [UserController::class, 'authenticate']);
Route::get('/eeg_sso_authenticate', [UserController::class, 'EEG_SSO_Authenticate'])->name('eeg_sso_authenticate');



Route::middleware(['auth'])->group(function () {
    Route::get('/search-receipt', [SearchController::class, 'search'])->name('search.receipt');
    Route::get('/main-menu', function () {
        return view('main-menu');
    });

    // Route::get('/user-profile', [UserController::class,'User_Profile'])->name('user-profile');
    Route::get('/user-profile/{id}', [UserController::class, 'User_Profile'])
    ->middleware('auth')
    ->name('user-profile');

    Route::get('/user-profile/filter-all-certificates/{id}', [UserController::class, 'Filter_All_Certificates'])
    ->middleware('auth');

    Route::post('/user/change-password', [UserController::class, 'Change_Password'])
    ->middleware('auth')
    ->name('user.change-password');

    Route::post('/user/edit-upload-certificates/{id}', [UserController::class, 'Edit_Upload_Training_Ticket_Profile_Page'])->name('user.edit-upload-certificates');

    // Route::get('/attachments/{folder}/{id}/{filename}', [AttachmentController::class, 'show']);
    Route::get('/attachments/{path}', [AttachmentController::class, 'show'])
    ->where('path', '.*');

    
    //1. EEG Ticket
    Route::middleware(['role:ROLE_SUPER_ADMIN,ROLE_SW_TICKET_USER,ROLE_SW_TICKET_ADMIN,ROLE_APPROVE_ROLLBACK,ROLE_APPROVE_EXPORT_DATA'])->group(function () {
    
        Route::get('/software-tickets-menu', [EEGTicketsController::class, 'index']);
        
        Route::get('/software-tickets-menu-details/{id}', [EEGTicketsController::class, 'Show_Software_Ticket_Details']);
        
        Route::post('/create-software-ticket', [EEGTicketsController::class, 'Create_Software_Ticket']);
        Route::post('/send-approval-request/{id}', [EEGTicketsController::class, 'Send_Approval_Request']) ->name('send-approval-request');
        Route::post('/add-comment-software-ticket/{id}', [EEGTicketsController::class, 'Add_Comment_Software_Ticket']) ->name('add-comment-software-ticket');
        Route::patch('/re-open-ticket/{id}', [EEGTicketsController::class, 'Re_Open_Ticket']) ->name('re-open-ticket');
        Route::patch('/close-software-ticket/{id}', [EEGTicketsController::class, 'Close_Software_Ticket']) ->name('close-software-ticket');
        Route::patch('/edit-software-ticket/{id}',[EEGTicketsController::class, 'Edit_Software_Ticket'])->name('edit-software-ticket');
        Route::patch('/change-ticket-software-status-to-in-progress/{id}', [EEGTicketsController::class, 'Change_Ticket_Software_Status_To_In_Progress'])->name('change-ticket-software-status-to-in-progress');
        Route::post('/approve-ticket/{id}', [EEGTicketsController::class, 'Approve_Ticket'])->name('approve-ticket');
        Route::post('/reject-ticket/{id}', [EEGTicketsController::class, 'Reject_Ticket'])->name('reject-ticket');

        Route::get('/software-tickets-menu/filter-all-tickets', [EEGTicketsController::class, 'Filter_All_Tickets']);
    });

    //2. TTEX Ticket
    Route::middleware(['role:ROLE_SUPER_ADMIN,ROLE_TTEX_TICKET_ADMIN,ROLE_TTEX_TICKET_USER'])->group(function () {
    
        Route::get('/ttex-tickets-menu', [TTEXTicketsController::class, 'index']);
        Route::get('/ttex-tickets-menu/filter-all-tickets-table', [TTEXTicketsController::class, 'Filter_All_Tickets_Table']);
        Route::get('/ttex-tickets-menu/filter-tickets-booked-today-table', [TTEXTicketsController::class, 'Filter_Tickets_Booked_Today_Table']);
        Route::get('/ttex-tickets-menu/filter-pending-def-part-tickets-table', [TTEXTicketsController::class, 'Filter_Def_Part_Tickets_Table']);

        Route::post('/create-ttex-ticket', [TTEXTicketsController::class, 'Create_TTEX_Ticket']);
        Route::get('/ttex-tickets-menu-details/{id}', [TTEXTicketsController::class, 'Show_TTEX_Ticket_Details']);
        Route::patch('/edit-ttex-ticket/{id}',[TTEXTicketsController::class, 'Edit_TTEX_Ticket'])->name('edit-ttex-ticket');
        Route::post('/add-comment-ttex-ticket/{id}', [TTEXTicketsController::class, 'Add_Comment_TTEX_Ticket']) ->name('add-comment-ttex-ticket');
        Route::patch('/close-ttex-ticket/{id}', [TTEXTicketsController::class, 'Close_TTEX_Ticket']) ->name('close-ttex-ticket');
        Route::post('/booking-def-part', [TTEXTicketsController::class, 'Booking_Def_Part']) ->name('booking-def-part');


    });

    //3. Khắc base
    Route::middleware(['role:ROLE_LASER_ENGRAVING_USER,ROLE_LASER_ENGRAVING_ADMIN,ROLE_SUPER_ADMIN'])->group(function () {
        Route::get('/laser-engraving-menu', [LaserEngravingTicketsController::class, 'index']);
        Route::get('/laser-engraving-menu-details/{id}', [LaserEngravingTicketsController::class, 'Show_Laser_Engraving_Ticket_Details']);
        Route::post('/create-laser-engraving-ticket', [LaserEngravingTicketsController::class, 'Create_Laser_Engraving_Ticket']);
        Route::patch('/edit-laser-engraving-ticket/{id}', [LaserEngravingTicketsController::class, 'Edit_Laser_Engraving_Ticket'])->name('edit-laser-engraving-ticket');
        Route::patch('/re-open-laser-engraving-ticket/{id}', [LaserEngravingTicketsController::class,'Re_Open_Laser_Engraving_Ticket'])->name('re-open-laser-engraving-ticket');
        Route::post('/add-comment-laser-engraving-ticket/{id}', [LaserEngravingTicketsController::class, 'Add_Comment_Laser_Engraving_Ticket']) ->name('add-comment-laser-engraving-ticket');
        Route::patch('/change-laser-engraving-status-to-in-progress/{id}', [LaserEngravingTicketsController::class, 'Change_Laser_Engraving_Status_To_In_Progress'])->name('change-laser-engraving-status-to-in-progress');
        Route::patch('/close-laser-engraving-ticket/{id}', [LaserEngravingTicketsController::class, 'Close_Laser_Engraving_Ticket'])->name('close-laser-engraving-ticket');

        Route::get('/laser-engraving-menu/filter-all-tickets', [LaserEngravingTicketsController::class, 'Filter_All_Tickets']);
    });


    //4. Ticket mượn máy & mượn part
    Route::middleware(['role:ROLE_SUPER_ADMIN,ROLE_LOAN_UNIT_ADMIN,ROLE_LOAN_UNIT_USER'])->group(function () {
        Route::get('/loan-unit-part-menu',[LoanUnitPartTicketsController::class, 'index']);
        Route::get('/loan-unit-part-ticket-details/{id}', [LoanUnitPartTicketsController::class, 'Show_Loan_Unit_Part_Ticket_Details']) ->name('loan-unit-part-ticket-details');
        Route::post('/create-loan-unit-part-ticket', [LoanUnitPartTicketsController::class, 'Create_Loan_Unit_Part_Ticket']);
        Route::post('/add-comment-loan-unit-part-ticket/{id}', [LoanUnitPartTicketsController::class, 'Add_Comment_Loan_Unit_Part_Ticket']) ->name('add-comment-loan-unit-part-ticket');
        Route::patch('/edit-loan-unit-part-ticket/{id}', [LoanUnitPartTicketsController::class, 'Edit_Loan_Unit_Part_Ticket'])->name('edit-loan-unit-part-ticket');
        Route::patch('/edit-loan-unit-part-details/{id}', [LoanUnitPartTicketsController::class, 'Edit_Loan_Unit_Part_Details'])->name('edit-loan-unit-part-details');
        Route::patch('/issue-loan-unit-part/{id}', [LoanUnitPartTicketsController::class, 'Issue_Loan_Unit_Part'])->name('issue-loan-unit-part');
        Route::post('/add-loan-unit-part/{id}', [LoanUnitPartTicketsController::class, 'Add_Loan_Unit_Part'])->name('add-loan-unit-part');
        Route::patch('/return-loan-unit-part/{id}', [LoanUnitPartTicketsController::class, 'Return_Loan_Unit_Part'])->name('return-loan-unit-part');
        Route::patch('/close-loan-unit-part-ticket/{id}', [LoanUnitPartTicketsController::class, 'Close_Loan_Unit_Part_Ticket'])->name('close-loan-unit-part-ticket');
        Route::patch('/cancel-loan-unit-part/{id}', [LoanUnitPartTicketsController::class, 'Cancel_Loan_Unit_Part'])->name('cancel-loan-unit-part');

        Route::get('/loan-unit-part-menu/filter-all-loan-unit-part-tickets-table', [LoanUnitPartTicketsController::class, 'Filter_All_Loan_Unit_Part_Tickets']);
        Route::get('/loan-unit-part-menu/filter-pending-loan-unit-part-tickets-table', [LoanUnitPartTicketsController::class, 'Filter_Pending_Loan_Unit_Part_Tickets']);

        Route::patch('/change-loan-unit-part-ticket-status-to-checking/{id}', [LoanUnitPartTicketsController::class, 'Change_Loan_Unit_Part_Ticket_Status_To_Checking'])->name('change-loan-unit-part-ticket-status-to-checking');

    });


    //5. Training Ticket
    Route::middleware(['role:ROLE_SUPER_ADMIN,ROLE_SUBMIT_TRAINING_USER,ROLE_TRAINING_ADMIN'])->group(function () {
        Route::get('/submit-training-menu', [TrainingController::class, 'index']);
        Route::post('/request-training', [TrainingController::class, 'Request_Training']);
        Route::get('/training-ticket-details/{id}', [TrainingController::class, 'Show_Training_Ticket_Details']);
        Route::post('/add-comment-training-ticket/{id}', [TrainingController::class, 'Add_Comment_Training_Ticket']) ->name('add-comment-training-ticket');
        Route::post('/send-verify-training-ticket/{id}', [TrainingController::class, 'Send_Verify_Training_Ticket'])->name('send-verify-training-ticket');
        Route::patch('/edit-upload-training-ticket/{id}', [TrainingController::class, 'Edit_Upload_Training_Ticket'])->name('edit-upload-training-ticket');
        Route::post('/confirm-training-completed/{id}', [TrainingController::class,'Confirm_Training_Completed'])->name('confirm-training-completed');
        Route::post('/reject-training-completed/{id}', [TrainingController::class,'Reject_Training_Completed'])->name('reject-training-completed');

        Route::get('/submit-training-menu/filter-all-courses-table', [TrainingController::class, 'Filter_All_Courses_Table']);
        Route::get('/submit-training-menu/filter-all-country-team-training-tickets-table', [TrainingController::class, 'Filter_All_Country_Team_Training_Tickets_Table']);
        Route::get('/submit-training-menu/filter-all-your-training-tickets-table', [TrainingController::class, 'Filter_Your_Training_Tickets_Table']);

        

        
    });


    //6. Quản lý SubK
    Route::middleware(['role:ROLE_SUPER_ADMIN'])->group(function () {
        // Các route chỉ dành cho ROLE_SUPER_ADMIN
        Route::get('/subk-management', [UserController::class, 'index']);
        
        Route::post('/create-new-user', [UserController::class,'Create_New_User']) ->name('create-new-user');
        Route::patch('/edit-user-info/{id}', [UserController::class,'Edit_User_Info'])->name('edit-user-info');
        Route::post('/reset-password-user/{id}', [UserController::class, 'Reset_Password'])->name('reset-password-user');
    });


    //7. Invoice Exceptional
    Route::middleware(['role:ROLE_INVOICE_EXCEPTIONAL_USER,ROLE_SUPER_ADMIN,ROLE_INVOICE_EXCEPTIONAL_L1_APPROVER,ROLE_INVOICE_EXCEPTIONAL_L2_APPROVER'])->group(function () {
        Route::get('/invoice-exceptional-menu', [InvoiceExceptionalTicketsController::class, 'index']);
        Route::get('/invoice-exceptional-menu-details/{id}', [InvoiceExceptionalTicketsController::class, 'Show_Invoice_Exceptional_Ticket_Details']);
        Route::post('/create-invoice-exceptional-ticket', [InvoiceExceptionalTicketsController::class, 'Create_Invoice_Exceptional_Tickets']);
        Route::post('/add-comment-invoice-exceptional-ticket/{id}', [InvoiceExceptionalTicketsController::class, 'Add_Comment_Invoice_Exceptional_Ticket']) ->name('add-comment-invoice-exceptional-ticket');
        Route::patch('/edit-invoice-exceptional-ticket/{id}', [InvoiceExceptionalTicketsController::class, 'Edit_Invoice_Exceptional_Ticket'])->name('edit-invoice-exceptional-ticket');
        Route::post('/send-approve-invoice-exceptional/{id}', [InvoiceExceptionalTicketsController::class, 'Send_Approve_Invoice_Exceptional']) ->name('send-approve-invoice-exceptional');
        Route::post('/invoice-exceptional-approve-lv1/{id}', [InvoiceExceptionalTicketsController::class,'Invoice_Exceptional_Approve_Lv1'])->name('invoice-exceptional-approve-lv1');
        Route::post('/invoice-exceptional-approve-lv2/{id}', [InvoiceExceptionalTicketsController::class,'Invoice_Exceptional_Approve_Lv2'])->name('invoice-exceptional-approve-lv2');
        Route::post('/invoice-exceptional-reject/{id}', [InvoiceExceptionalTicketsController::class,'Invoice_Exceptional_Reject'])->name('invoice-exceptional-reject');
        Route::patch('/re-open-invoice-exceptional-ticket/{id}', [InvoiceExceptionalTicketsController::class,'Re_Open_Invoice_Exceptional_Ticket'])->name('re-open-invoice-exceptional-ticket');
        Route::post('/request-sale-support-invoice-exceptional-ticket/{id}', [InvoiceExceptionalTicketsController::class, 'Request_Sale_Support'])->name('request-sale-support-invoice-exceptional-ticket');

        Route::get('/invoice-exceptional-menu/filter-all-tickets', [InvoiceExceptionalTicketsController::class, 'Filter_All_Tickets']);
        Route::get('/invoice-exceptional-menu/filter-pending-tickets', [InvoiceExceptionalTicketsController::class, 'Filter_Pending_Tickets']);

    });


    //9. Nghỉ phép
    Route::middleware(['role:ROLE_SUPER_ADMIN,ROLE_OUT_OF_OFFICE_USER,ROLE_OUT_OF_OFFICE_ADMIN'])->group(function () {
        Route::get('/out-of-office-tickets-menu', [OutOfOfficeTicketsController::class, 'index']);
        Route::post('/create-out-of-office-ticket', [OutOfOfficeTicketsController::class, 'Create_Out_Of_Office_Ticket']);
        Route::get('/out-of-office-tickets-menu-details/{id}', [OutOfOfficeTicketsController::class, 'Show_Out_Of_Office_Ticket_Details']);
        Route::patch('/edit-out-of-office-ticket/{id}', [OutOfOfficeTicketsController::class, 'Edit_Out_Of_Office_Ticket'])->name('edit-out-of-office-ticket');
        Route::post('/add-comment-out-of-office-ticket/{id}', [OutOfOfficeTicketsController::class, 'Add_Comment_Out_Of_Office_Ticket']) ->name('add-comment-out-of-office-ticket');
        Route::post('/send-approve-out-of-office-ticket/{id}', [OutOfOfficeTicketsController::class, 'Send_Approve_Out_Of_Office_Ticket']) ->name('send-approve-out-of-office-ticket');
        Route::post('/approve-out-of-office-ticket/{id}', [OutOfOfficeTicketsController::class, 'Approve_Out_Of_Office_Ticket']) ->name('approve-out-of-office-ticket');
        Route::post('/reject-out-of-office-ticket/{id}', [OutOfOfficeTicketsController::class, 'Reject_Out_Of_Office_Ticket']) ->name('reject-out-of-office-ticket');
        Route::post('/re-open-out-of-office-ticket/{id}', [OutOfOfficeTicketsController::class,'Out_Of_Office_Re_Open'])->name('re-open-out-of-office-ticket');

        Route::get('/out-of-office-tickets-menu/filter-all-tickets', [OutOfOfficeTicketsController::class, 'Filter_All_Tickets']);

    });

    //10. Thermal Event
    Route::middleware(['role:ROLE_THERMAL_EVENT_USER,ROLE_THERMAL_EVENT_LV1_APPROVER,ROLE_THERMAL_EVENT_LV2_APPROVER,ROLE_SUPER_ADMIN'])->group(function () {
        Route::get('/thermal-event-tickets-menu', [ThermalEventExceptionalTicketsController::class, 'index']);
        Route::get('/thermal-event-tickets-menu-details/{id}', [ThermalEventExceptionalTicketsController::class, 'Show_Thermal_Event_Ticket_Details']);
        Route::post('/create-thermal-event-ticket', [ThermalEventExceptionalTicketsController::class, 'Create_Thermal_Event_Ticket']);
        Route::patch('/edit-thermal-event-ticket/{id}', [ThermalEventExceptionalTicketsController::class, 'Edit_Thermal_Event_Ticket'])->name('edit-thermal-event-ticket');
        Route::post('/send-approve-thermal-event/{id}', [ThermalEventExceptionalTicketsController::class, 'Send_Approve_Thermal_Event'])->name('send-approve-thermal-event');
        
        Route::post('/add-comment-thermal-event-ticket/{id}', [ThermalEventExceptionalTicketsController::class, 'Add_Comment_Thermal_Event_Ticket']) ->name('add-comment-thermal-event-ticket');
        Route::patch('/close-thermal-event-ticket/{id}', [ThermalEventExceptionalTicketsController::class, 'Close_Thermal_Event_Ticket'])->name('close-thermal-event-ticket');
        Route::post('/thermal-event-approve-lv1/{id}', [ThermalEventExceptionalTicketsController::class,'Thermal_Event_Approve_Lv1'])->name('thermal-event-approve-lv1');
        Route::post('/thermal-event-approve-lv2/{id}', [ThermalEventExceptionalTicketsController::class,'Thermal_Event_Approve_Lv2'])->name('thermal-event-approve-lv2');
        Route::post('/thermal-event-reject/{id}', [ThermalEventExceptionalTicketsController::class,'Thermal_Event_Reject'])->name('thermal-event-reject');
        Route::patch('/re-open-thermal-event-ticket/{id}', [ThermalEventExceptionalTicketsController::class,'Thermal_Event_Re_Open'])->name('re-open-thermal-event-ticket');
        Route::post('/add-thermal-event-part/{id}',[ThermalEventExceptionalTicketsController::class,'Add_Thermal_Event_Part'])->name('add-thermal-event-part');

        Route::patch('/edit-thermal-event-part-details/{id}', [ThermalEventExceptionalTicketsController::class, 'Edit_Thermal_Event_Part_Details'])->name('edit-thermal-event-part-details');
        Route::patch('/delete-thermal-event-part-details/{id}', [ThermalEventExceptionalTicketsController::class, 'Delete_Thermal_Event_Part_Details'])->name('delete-thermal-event-part-details');

        Route::get('/thermal-event-tickets-menu/filter-all-tickets', [ThermalEventExceptionalTicketsController::class, 'Filter_All_Tickets']);

    });

    

    

    //11. Quản lý kho Crown - Spectre
    Route::middleware(['role:ROLE_SUPER_ADMIN,ROLE_SPECTRE_CROWN_WAREHOUSE_ADMIN'])->group(function () {
        Route::post('/import-asset', [SpectreCrownWarehouseController::class, 'Import_Asset']);
        Route::get('/spectre-crown-warehouse-menu', [SpectreCrownWarehouseController::class, 'index']);
        Route::get('/spectre-crown-warehouse-menu/filter-all-spectre-crown-items', [SpectreCrownWarehouseController::class, 'Filter_All_Spectre_Crown_Items'])->name('filter-all-spectre-crown-items');

        Route::get('/spectre-crown-warehouse-item-details/{id}', [SpectreCrownWarehouseController::class, 'Item_Details']);
        Route::post('/add-comment-spectre-crown-warehouse/{id}', [SpectreCrownWarehouseController::class, 'Add_Comment_Spectre_Crown_Warehouse']) ->name('add-comment-spectre-crown-warehouse');
        Route::patch('/edit-asset-details/{id}', [SpectreCrownWarehouseController::class, 'Edit_Asset_Details'])->name('edit-asset-details');
        Route::post('/asset-export/{id}', [SpectreCrownWarehouseController::class, 'Asset_Export'])->name('asset-export');
        Route::patch('/edit-asset-export/{id}', [SpectreCrownWarehouseController::class, 'Edit_Asset_Export'])->name('edit-asset-export');
        
    });


    //12. Quản lý kho HPS
    Route::middleware(['role:ROLE_SUPER_ADMIN,ROLE_HPS_WAREHOUSE_ADMIN,ROLE_HPS_WAREHOUSE_USER'])->group(function () {
        Route::post('/import-hps-asset', [HPSWarehouseController::class, 'Import_Asset']);
        Route::get('/hps-warehouse-menu', [HPSWarehouseController::class, 'index']);
        Route::get('/hps-warehouse-item-details/{id}', [HPSWarehouseController::class, 'Item_Details']);
        Route::get('/hps-warehouse-menu/get-model-name', [HPSWarehouseController::class, 'Get_Model_Name']);
        Route::post('/add-comment-hps-warehouse/{id}', [HPSWarehouseController::class, 'Add_Comment_HPS_Warehouse']) ->name('add-comment-hps-warehouse');

        // Route::get('/spectre-crown-warehouse-item-details/{id}', [SpectreCrownWarehouseController::class, 'Item_Details']);
        Route::patch('/edit-hps-asset-details/{id}', [HPSWarehouseController::class, 'Edit_HPS_Asset_Details'])->name('edit-hps-asset-details');
        Route::post('/export-hps-asset/{id}', [HPSWarehouseController::class, 'Export_HPS_Asset'])->name('export-hps-asset');
        Route::patch('/re-import-hps-asset/{id}', [HPSWarehouseController::class, 'Re_Import_HPS_Asset'])->name('re-import-hps-asset');

        Route::get('/hps-warehouse-menu/filter-all-hps-items', [HPSWarehouseController::class, 'Filter_All_HPS_Items'])->name('filter-all-hps-items');
        Route::get('/hps-warehouse-menu/filter-pending-hps-items', [HPSWarehouseController::class, 'Filter_Pending_HPS_Items'])->name('filter-pending-hps-items');

        Route::post('/add-hps-purchase-order', [HPSWarehouseController::class, 'Add_HPS_Purchase_Order']);
        Route::patch('/edit-hps-purchase-order/{id}', [HPSWarehouseController::class, 'Edit_HPS_Purchase_Order'])->name('edit-hps-purchase-order');

        Route::get('/hps-warehouse-menu/filter-overall-hps-items', [HPSWarehouseController::class, 'Filter_Overall_HPS_Items']);


        
    });


    //13. Biên bản nghiệm thu partner onsite
    Route::middleware(['role:ROLE_SUPER_ADMIN,ROLE_BBNT_PARTNER_ONSITE_USER,ROLE_BBNT_PARTNER_ONSITE_ADMIN'])->group(function () {
        Route::get('/bbnt-partner-onsite-menu', [BBNTPartnerOnsiteController::class, 'index']);
        Route::post('/create-bbnt-ticket', [BBNTPartnerOnsiteController::class, 'Create_BBNT_Ticket'])->name('create-bbnt-ticket');
        Route::post('/add-comment-bbnt-ticket/{id}', [BBNTPartnerOnsiteController::class, 'Add_Comment_BBNT_Ticket']) ->name('add-comment-bbnt-ticket');
        Route::patch('/change-bbnt-ticket-status-to-in-progress/{id}', [BBNTPartnerOnsiteController::class, 'Change_BBNT_Ticket_Status_To_In_Progress'])->name('change-bbnt-ticket-status-to-in-progress');
        Route::patch('/edit-bbnt-ticket-details/{id}', [BBNTPartnerOnsiteController::class, 'Edit_BBNT_Ticket_Details'])->name('edit-bbnt-ticket-details');
        
        Route::post('/close-bbnt-ticket/{id}', [BBNTPartnerOnsiteController::class, 'Close_BBNT_Ticket'])->name('close-bbnt-ticket');
        Route::get('/bbnt-ticket-details/{id}', [BBNTPartnerOnsiteController::class, 'Ticket_Details']);
        Route::get('/bbnt-partner-onsite-menu/filter-pending-bbnt-tickets', [BBNTPartnerOnsiteController::class, 'Filter_Pending_BBNT_Tickets'])->name('filter-pending-bbnt-tickets');
        Route::get('/bbnt-partner-onsite-menu/filter-all-bbnt-tickets', [BBNTPartnerOnsiteController::class, 'Filter_All_BBNT_Tickets'])->name('filter-all-bbnt-tickets');

    });


    //14. Hủy hàng
    Route::middleware(['role:ROLE_SUPER_ADMIN,ROLE_SCRAP_USER,ROLE_SCRAP_LV1_APPROVER,ROLE_SCRAP_LV2_APPROVER'])->group(function () {
        Route::get('/scrap-request-menu', [ScrapRequestController::class, 'index']);
        Route::post('/create-scrap-ticket', [ScrapRequestController::class, 'Create_Scrap_Ticket'])->name('create-scrap-ticket');
        Route::get('/scrap-request-details/{id}', [ScrapRequestController::class, 'Ticket_Details']);
        Route::patch('/edit-scrap-ticket-details/{id}', [ScrapRequestController::class, 'Edit_Scrap_Ticket_Details'])->name('edit-scrap-ticket-details');
        Route::post('/send-approve-scrap-request/{id}', [ScrapRequestController::class, 'Send_Approve_Scrap_Request'])->name('send-approve-scrap-request');
        Route::post('/add-comment-scrap-ticket/{id}', [ScrapRequestController::class, 'Add_Comment_Scrap_Ticket']) ->name('add-comment-scrap-ticket');
        Route::get('/scrap-request-menu/filter-all-scrap-tickets', [ScrapRequestController::class, 'Filter_All_Scrap_Tickets'])->name('filter-all-scrap-tickets');
        Route::patch('/re-open-scrap-ticket/{id}', [ScrapRequestController::class, 'Re_Open_Scrap_Ticket']) ->name('re-open-scrap-ticket');
    });

    Route::middleware(['role:ROLE_SUPER_ADMIN'])->group(function () {
        Route::get('/test-fetch-xml', [TestFetchXml::class, 'index']);
        Route::post('/test-fetch-xml/run', [TestFetchXml::class, 'runPythonScript'])->name('test-fetch-xml-run-python-script');
    });


    

    Route::post('/logout', [UserController::class, 'logout'])->name('logout');
    

});