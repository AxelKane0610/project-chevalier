<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Loan_Unit_Part_Tickets_Model;
use App\Models\Loan_Unit_Ticket_Parts_Details_Model;
use App\Models\Attachments_Model;
use App\Models\Comments_Model;
use App\Services\tracking_info_service;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;


class LoanUnitPartTicketsController extends Controller
{
    //


    public function index()
    {
        if (
            auth()->user()->hasRole('ROLE_SUPER_ADMIN') ||
            auth()->user()->hasRole('ROLE_LOAN_UNIT_ADMIN')
        ) {
            $tickets = Loan_Unit_Part_Tickets_Model::whereIn('status', ['1', '2', '5'])
                ->paginate(10);

            $all_tickets = Loan_Unit_Part_Tickets_Model::paginate(10);

        } else {

            $tickets = Loan_Unit_Part_Tickets_Model::where('user_id', auth()->id())
                ->whereIn('status', ['1', '2'])
                ->paginate(10);

            $all_tickets = Loan_Unit_Part_Tickets_Model::where('user_id', auth()->id())
                ->paginate(10);
        }

        return view('loan-unit-part-menu', compact('tickets', 'all_tickets'));
    }

    public function Filter_Pending_Loan_Unit_Part_Tickets(Request $request){
        $query = Loan_Unit_Part_Tickets_Model::with('parts_details')->whereIn('status', ['1', '2','5']);

        // Search
        if ($request->filled('search')) {

            $search = $request->search;

            $query->where(function ($q) use ($search) {

                $q->orWhereHas('user_owner', function ($user) use ($search) {
                    $user->where('fullname', 'like', "%{$search}%");
                })
                    ->orWhere('ticket_receipt', 'like', "%{$search}%")
                    ->orWhere('customer_unit_info', 'like', "%{$search}%");
            });
        }

        if ($request->filled('original')) {
            $original = $request->original;
            
            $query->whereHas('parts_details', function ($q) use ($original) {
                $q->where('original', $original);
            });
        }

        if ($request->filled('status')) {

            $query->where('status', $request->status);
        }

        $tickets = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {

            return view(
                'tables.pending-loan-unit-part-tickets-table',
                compact('tickets')
            )->render();
        }
    }



    public function Filter_All_Loan_Unit_Part_Tickets(Request $request){
        $query = Loan_Unit_Part_Tickets_Model::query();

        // Search
        if ($request->filled('search')) {

            $search = $request->search;

            $query->where(function ($q) use ($search) {

                $q->orWhereHas('user_owner', function ($user) use ($search) {
                    $user->where('fullname', 'like', "%{$search}%");
                })
                    ->orWhere('ticket_receipt', 'like', "%{$search}%")
                    ->orWhere('customer_unit_info', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {

            $query->where('status', $request->status);
        }

        if ($request->filled('type_of_leave')) {

            $query->where('type_of_leave', $request->type_of_leave);
        }

        if ($request->filled('month')) {
            $query->whereMonth('created_at', $request->month);
        }

        if ($request->filled('year')) {
            $query->whereYear('created_at', $request->year);
        }


        $all_tickets = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {

            return view(
                'tables.all-loan-unit-part-tickets-table',
                compact('all_tickets')
            )->render();
        }
    }

    

    public function Create_Loan_Unit_Part_Ticket(Request $request){
        
        try {
            $validate_data = $request->validate([
                'ticket_receipt' => 'required',
                'customer_unit_info' => 'required',
                'part_request' => 'required',
                'attachments.*' => 'file|max:20480|mimes:jpg,png,pdf,jpeg'

            ]);

            $validate_data['user_id'] = auth()->id();
            $validate_data['status'] = '1';
            $validate_data['ticket_receipt'] = strip_tags($validate_data['ticket_receipt']);
            $validate_data['customer_unit_info'] = strip_tags($validate_data['customer_unit_info']);
            $validate_data['part_request'] = strip_tags($validate_data['part_request']);
            $ticket = Loan_Unit_Part_Tickets_Model::create($validate_data);
            if ($request->hasFile('attachments')) { //Kiểm tra xem có file nào được upload lên không

                foreach ($request->file('attachments') as $file) { //Duyệt qua từng file được upload lên
                    $originalName = $file->getClientOriginalName();
                    $folderPath = '4/'.$ticket->id;
                    $filePath = $file->storeAs($folderPath, $originalName, 'attachments'); // Lưu file vào thư mục '/'
                    
                    Attachments_Model::create([
                        'type_of_ticket' => '4',
                        'ticket_id' => $ticket->id,
                        'file_path' => $filePath,   
                        'name' => $originalName,// Lưu tên gốc của file vào cơ sở dữ liệu
                    ]);
                }
                
            }
            
            
            $validate_data['ticket_id'] = $ticket->id;
            $part_details = Loan_Unit_Ticket_Parts_Details_Model::create($validate_data);
            tracking_info_service::add(
                $ticket->id, 
                auth()->id(), 
                '4',
                'created ticket at'
            );
            try {
                $update_new_ticket_to_excel = Http::post(config('services.api_service.spectre_crown_warehouse_export_details_to_excel_url'), [
                    'id' => $part_details->id,
                    'ticket_id' => $ticket->id,
                    'user_owner' => $ticket->user_owner->fullname,
                    'ticket_receipt' => $ticket->ticket_receipt,
                    'part_request' => $part_details->part_request,
                    'update_type' => 1,
                    'status' => match($part_details->status)
                    {
                        '1' => 'Requested',
                        '2' => 'Borrowed, not returned yet',
                        '3' => 'Returned',
                        '4' => 'Canceled',
                        '5' => 'Will not be returned',
                        default => 'Unknown'
                    },
                    'loan_unit_asset_tag' => "NULL",
                    'loan_unit_serial_number' => "NULL",
                    'ct_loaned' => "NULL",
                    'new_ct_return' => "NULL",
                    'original' => "NULL",
                    'start_date' => "NULL",
                    'end_date' => "NULL",
                    'created_at' => $part_details->created_at,
                    'updated_at' => $part_details->updated_at,
                    'note' => "NULL",
                    

                    
                ]);

                if ($update_new_ticket_to_excel->successful()) { 
                    return response()->json([
                        'success' => true,
                        'message' => 'Ticket created successfully',
                        'ticket_id' => $ticket->id,
                        'ticket_receipt' => $ticket->ticket_receipt,
                        'ticket_owner' => $ticket->user_owner->fullname,
                        'status' => match($ticket->status) {
                            '1' => 'Open',
                            '2' => 'In Progress',
                            '3' => 'Completed',
                            '4' => 'Canceled',
                            '5' => 'Checking',
                            default => 'Unknown'
                        },
                        'customer_unit_info' => $ticket->customer_unit_info,
                    ]);
                } else {
                    // Xử lý lỗi nếu phản hồi không thành công
                    return response()->json([
                        'success' => false,
                        'message' => 'Ticket tạo thành công nhưng thông tin chưa tới được file excel do: ' .$update_new_ticket_to_excel->getMessage(),
                    ], 500);
                } 
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ticket tạo thành công nhưng thông tin chưa tới được file excel do: ' .$e->getMessage(),
                ], 500);
            }
                
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create ticket due to ' .$e->getMessage(),
            ], 500);
        }
    }

    public function Show_Loan_Unit_Part_Ticket_Details($id){
        $ticket = Loan_Unit_Part_Tickets_Model::with(['user_owner', 'active_attachments','ticket_tracking_info','ticket_comments.attachments', 'ticket_comments.user', 'parts_details'])->findOrFail($id);
        return view('loan-unit-part-ticket-details', compact('ticket'));
    }

    public function Add_Comment_Loan_Unit_Part_Ticket(Request $request, $id){
        $comment_info_input = $request->validate([
            'comment' => 'required_without_all:attachments|string|nullable',
            'attachments' => 'required_without_all:comment|array|nullable',
            'attachments.*' => 'file|max:20480|mimes:jpg,jpeg,png,pdf,xlsx,docx',
        ]);

        $comment_info_input['comment'] = strip_tags($comment_info_input['comment']);
        $comment_info_input['ticket_id'] = $id;
        $comment_info_input['type_of_ticket'] = 4;
        $comment_info_input['user_id'] = auth()->id();
        
        
        $comment = Comments_Model::create($comment_info_input);
        

        if($request->hasFile('attachments'))
        {
            foreach($request->file('attachments') as $file)
            {
                $originalName = $file->getClientOriginalName();
                $folderPath = '4/'.$id;
                $filePath = $file->storeAs($folderPath, $originalName, 'attachments'); // Lưu file vào thư mục 'attachments' đã được cấu hình trong config/filesystems.php, với đường dẫn là 'attachments/1/{ticket_id}/{original_file_name}'
                
                Attachments_Model::create([
                    'type_of_ticket' => 4,
                    'ticket_id' => $id,
                    'comment_id' => $comment->id,

                    'file_path' => $filePath,
                    'name' => $originalName,

                    'status' => 1
                ]);
            }
        }
        

        return back()->with('success');
    }

    public function Edit_Loan_Unit_Part_Ticket(Request $request, $id){
        $ticket = Loan_Unit_Part_Tickets_Model::with('user_owner')->findOrFail($id);
        
        try {
            if ($ticket->status != '1' && auth()->user()->hasRole('ROLE_LOAN_UNIT_USER')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Chỉ có ticket đang ở trạng thái "Open" mới được phép edit !',
                ], 400);
            } else {
                $validate_data = $request->validate([
                    'ticket_receipt' => 'required',
                    'customer_unit_info' => 'required',
                    'status' => 'sometimes|required',
                    'attachments.*' => 'file|max:20480|mimes:jpg,png,pdf,jpeg,xlsx'
                ]);

                $validate_data['ticket_receipt'] = strip_tags($validate_data['ticket_receipt']);
                $validate_data['customer_unit_info'] = strip_tags($validate_data['customer_unit_info']);

                if (request()->has('status') && (auth()->user()->hasRole('ROLE_SUPER_ADMIN') || auth()->user()->hasRole('ROLE_LOAN_UNIT_ADMIN'))) {
                    $ticket->status = $validate_data['status'];
                }
                
                $ticket->ticket_receipt = $validate_data['ticket_receipt'];
                $ticket->customer_unit_info = $validate_data['customer_unit_info'];


                tracking_info_service::add(
                    $ticket->id, 
                    auth()->id(), 
                    4,
                    'edited ticket at'
                );

                Loan_Unit_Ticket_Parts_Details_Model::where('ticket_id', $id)
                ->update([
                    'ticket_receipt' => $validate_data['ticket_receipt']
                ]);
                $ticket->save();

                if ($request->hasFile('attachments')) { //Kiểm tra xem có file nào được upload lên không

                    foreach ($request->file('attachments') as $file) { //Duyệt qua từng file được upload lên
                        $originalName = $file->getClientOriginalName();
                        $folderPath = '4/'.$id;
                        $filePath = $file->storeAs($folderPath, $originalName, 'attachments'); // Lưu file vào thư mục 'attachments' đã được cấu hình trong config/filesystems.php, với đường dẫn là 'attachments/1/{ticket_id}/{original_file_name}'
                        
                        Attachments_Model::create([
                            'type_of_ticket' => 4, // Giả sử 1 là mã cho software ticket
                            'ticket_id' => $ticket->id,
                            'file_path' => $filePath,
                            'name' => $originalName,// Lưu tên gốc của file vào cơ sở dữ liệu
                        ]);
                    }
                    
                }

                if ($request->has('delete_files')) {
                // Cập nhật tất cả các ID được tích chọn thành status = 0 trong 1 câu lệnh duy nhất
                    Attachments_Model::whereIn('id', $request->input('delete_files'))->update(['status' => '0']);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Ticket edited successfully',
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to edit ticket due to ' .$e->getMessage(),
            ], 500);
        }
    }

    public function Edit_Loan_Unit_Part_Details (Request $request, $id){
        try {
            $part = Loan_Unit_Ticket_Parts_Details_Model::findOrFail($id);
            $ticket = Loan_Unit_Part_Tickets_Model::with('user_owner')->findOrFail($part->ticket_id);

            if ($part->status != '1' && auth()->user()->hasRole('ROLE_LOAN_UNIT_USER') ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Chỉ có part đang ở trạng thái "Requested" mới được phép edit part details !',
                ], 400);
            } else {
                $validate_data = $request->validate([
                    'part_request'            => 'nullable',
                    'loan_unit_asset_tag'     => 'nullable',
                    'loan_unit_serial_number' => 'nullable',
                    'ct_loaned'               => 'nullable',
                    'new_ct_return'           => 'nullable',
                    'original'                => 'nullable',
                    'start_date'              => 'nullable',
                    'end_date'                => 'nullable',
                    'status'                  => 'nullable',
                    'note'                    => 'nullable|string|max:255',
                ]);

                // 1. Cập nhật phần User thường
                if (array_key_exists('part_request', $validate_data)) {
                    $part->part_request = !empty($validate_data['part_request']) ? strip_tags($validate_data['part_request']) : null;
                }

                // 2. Cập nhật phần Admin
                if (auth()->user()->hasRole('ROLE_SUPER_ADMIN') || auth()->user()->hasRole('ROLE_LOAN_UNIT_ADMIN')) {
                    $part->loan_unit_asset_tag   = !empty($validate_data['loan_unit_asset_tag']) ? strip_tags($validate_data['loan_unit_asset_tag']) : null;
                    $part->loan_unit_serial_number = !empty($validate_data['loan_unit_serial_number']) ? strip_tags($validate_data['loan_unit_serial_number']) : null;
                    $part->ct_loaned             = !empty($validate_data['ct_loaned']) ? strip_tags($validate_data['ct_loaned']) : null;
                    $part->new_ct_return         = !empty($validate_data['new_ct_return']) ? strip_tags($validate_data['new_ct_return']) : null;
                    
                    // Gán null nếu không có giá trị để tránh lỗi INT/ENUM trong MySQL
                    $part->original              = !empty($validate_data['original']) ? strip_tags($validate_data['original']) : null;
                    $part->start_date            = !empty($validate_data['start_date']) ? $validate_data['start_date'] : null;
                    $part->end_date              = !empty($validate_data['end_date']) ? $validate_data['end_date'] : null;
                    $part->note                  = !empty($validate_data['note']) ? strip_tags($validate_data['note']) : null;
                    
                    if (isset($validate_data['status'])) {
                        $part->status = strip_tags($validate_data['status']);
                    }
                }

                $part->save();

                tracking_info_service::add(
                    $ticket->id,
                    auth()->id(),
                    4,
                    'edited part details at'
                );

                try {
                    $update_part_details_to_excel = Http::post(config('services.api_service.spectre_crown_warehouse_export_details_to_excel_url'), [
                        'id' => $part->id,
                        'ticket_id' => $ticket->id,
                        'user_owner' => $ticket->user_owner?->fullname ?? '',
                        'ticket_receipt' => $ticket->ticket_receipt ?? '',
                        'part_request' => $part->part_request ?? '',
                        'update_type' => 2,
                        'status' => match($part->status)
                        {
                            '1' => 'Requested',
                            '2' => 'Borrowed, not returned yet',
                            '3' => 'Returned',
                            '4' => 'Canceled',
                            '5' => 'Will not be returned',
                            default => 'Unknown'
                        },
                        'loan_unit_asset_tag' => $part->loan_unit_asset_tag ?? '',
                        'loan_unit_serial_number' => $part->loan_unit_serial_number ?? '',
                        'ct_loaned' => $part->ct_loaned ?? '',
                        'new_ct_return' => $part->new_ct_return ?? '',
                        'original' => match($part->original)
                        {
                            '1' => 'Crown',
                            '2' => 'Spectre',
                            '3' => 'T1 (FPT, DGW, Elite)',
                            default => 'Unknown'
                        },
                        'start_date' => $part->start_date ?? '',
                        'end_date' => $part->end_date ?? '',
                        'created_at' => $part->created_at ?? '',
                        'updated_at' => $part->updated_at ?? '',
                        'note' => $part->note ?? '',
                        

                        
                    ]);

                    if ($update_part_details_to_excel->successful()) { 
                        return response()->json([
                            'success' => true,
                            'message' => 'Part details edited successfully',
                        ]);
                    } else {
                        // Xử lý lỗi nếu phản hồi không thành công
                        return response()->json([
                            'success' => false,
                            'message' => 'Part edit thành công nhưng thông tin chưa tới được file excel do: ' .$update_part_details_to_excel->getMessage(),
                        ], 500);
                    } 
                } catch (\Exception $e) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Part edit thành công nhưng thông tin chưa tới được file excel do: ' .$e->getMessage(),
                    ], 500);
                }

                
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to edit part detail due to ' .$e->getMessage(),
            ], 500);
        }


    }

    public function Issue_Loan_Unit_Part (Request $request, $id ){
        try {
            $part = Loan_Unit_Ticket_Parts_Details_Model::findOrFail($id);
            $ticket = Loan_Unit_Part_Tickets_Model::with('user_owner')->findOrFail($part->ticket_id);

            if ($part->status != '1') {
                return response()->json([
                    'success' => false,
                    'message' => 'Chỉ có part đang ở trạng thái "Requested" mới được phép issue !',
                ], 400);
            } else {
                $validate_data = $request->validate([
                    'loan_unit_asset_tag' => 'required_without_all:loan_unit_serial_number|string|nullable',
                    'loan_unit_serial_number' => 'required_without_all:loan_unit_asset_tag|string|nullable',
                    'ct_loaned' => 'nullable',
                    'original' => 'nullable',
                    'start_date' => 'nullable',
                    'note' => 'nullable|string|max:255',
                ]);

                $part->status = '2'; //Cập nhật trạng thái part từ "Requested" sang "Borrowed, not return yet"
                $part->loan_unit_asset_tag = strip_tags($validate_data['loan_unit_asset_tag']);
                $part->loan_unit_serial_number = strip_tags($validate_data['loan_unit_serial_number']);
                $part->ct_loaned = strip_tags($validate_data['ct_loaned']);
                $part->original = strip_tags($validate_data['original']);
                $part->start_date = strip_tags($validate_data['start_date']);
                $part->note = strip_tags($validate_data['note']);

                $part->save();
                $ticket->status = '2';
                $ticket->save();

                tracking_info_service::add(
                    $ticket->id,
                    auth()->id(),
                    4,
                    'issued part at'
                );

                try {
                    $update_part_details_to_excel = Http::post(config('services.api_service.spectre_crown_warehouse_export_details_to_excel_url'), [
                        'id' => $part->id,
                        'ticket_id' => $ticket->id,
                        'user_owner' => $ticket->user_owner?->fullname ?? '',
                        'ticket_receipt' => $ticket->ticket_receipt ?? '',
                        'part_request' => $part->part_request ?? '',
                        'update_type' => 2,
                        'status' => match($part->status)
                        {
                            '1' => 'Requested',
                            '2' => 'Borrowed, not returned yet',
                            '3' => 'Returned',
                            '4' => 'Canceled',
                            '5' => 'Will not be returned',
                            default => 'Unknown'
                        },
                        'loan_unit_asset_tag' => $part->loan_unit_asset_tag ?? '',
                        'loan_unit_serial_number' => $part->loan_unit_serial_number ?? '',
                        'ct_loaned' => $part->ct_loaned ?? '',
                        'new_ct_return' => $part->new_ct_return ?? '',
                        'original' => match($part->original)
                        {
                            '1' => 'Crown',
                            '2' => 'Spectre',
                            '3' => 'T1 (FPT, DGW, Elite)',
                            default => 'Unknown'
                        },
                        'start_date' => $part->start_date ?? '',
                        'end_date' => $part->end_date ?? '',
                        'created_at' => $part->created_at ?? '',
                        'updated_at' => $part->updated_at ?? '',
                        'note' => $part->note ?? '',
                        

                        
                    ]);

                    if ($update_part_details_to_excel->successful()) { 
                        return response()->json([
                            'success' => true,
                            'message' => 'Part issued successfully',
                        ]);
                    } else {
                        // Xử lý lỗi nếu phản hồi không thành công
                        return response()->json([
                            'success' => false,
                            'message' => 'Part issued thành công nhưng thông tin chưa tới được file excel do: ' .$update_part_details_to_excel->getMessage(),
                        ], 500);
                    } 
                } catch (\Exception $e) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Part issued thành công nhưng thông tin chưa tới được file excel do: ' .$e->getMessage(),
                    ], 500);
                }


            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to issue part due to ' .$e->getMessage(),
            ], 500);
        }

    }

    public function Add_Loan_Unit_Part (Request $request, $id){
        try {
            $ticket = Loan_Unit_Part_Tickets_Model::with('user_owner')->findOrFail($id);
            if (in_array($ticket->status, ['3', '4'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Chỉ có ticket đang ở trạng thái "Open" hoặc "In progress" mới được add thêm part !',
                ], 400);
            } else {
                $validate_data = $request->validate([
                    'part_request' => 'required'
                ]);

                $validate_data['ticket_id'] = $id;
                $validate_data['user_id'] = auth()->id();
                $validate_data['ticket_receipt'] = $ticket->ticket_receipt;
                $validate_data['part_request'] = strip_tags($validate_data['part_request']);
                $validate_data['status'] = '1';

                $part = Loan_Unit_Ticket_Parts_Details_Model::create($validate_data);

                tracking_info_service::add(
                    $ticket->id,
                    auth()->id(),
                    4,
                    'add another part at'
                );

                try {
                    $update_new_part_to_excel = Http::post(config('services.api_service.spectre_crown_warehouse_export_details_to_excel_url'), [
                        'id' => $part->id,
                        'ticket_id' => $ticket->id,
                        'user_owner' => $ticket->user_owner->fullname,
                        'ticket_receipt' => $ticket->ticket_receipt,
                        'part_request' => $part->part_request,
                        'update_type' => 1,
                        'status' => match($part->status)
                        {
                            '1' => 'Requested',
                            '2' => 'Borrowed, not returned yet',
                            '3' => 'Returned',
                            '4' => 'Canceled',
                            '5' => 'Will not be returned',
                            default => 'Unknown'
                        },
                        'loan_unit_asset_tag' => "NULL",
                        'loan_unit_serial_number' => "NULL",
                        'ct_loaned' => "NULL",
                        'new_ct_return' => "NULL",
                        'original' => "NULL",
                        'start_date' => "NULL",
                        'end_date' => "NULL",
                        'created_at' => $part->created_at,
                        'updated_at' => $part->updated_at,
                        'note' => "NULL",
                        

                        
                    ]);

                    if ($update_new_part_to_excel->successful()) { 
                        return response()->json([
                            'success' => true,
                            'message' => 'Part added successfully',
                        ]);
                    } else {
                        // Xử lý lỗi nếu phản hồi không thành công
                        return response()->json([
                            'success' => false,
                            'message' => 'Part add thêm thành công nhưng thông tin chưa tới được file excel do: ' .$update_new_part_to_excel->getMessage(),
                        ], 500);
                    } 
                } catch (\Exception $e) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Failed to add part due to: ' .$e->getMessage(),
                    ], 500);
                }

                

            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to add part due to ' .$e->getMessage(),
            ], 500);
        }
    }

    public function Return_Loan_Unit_Part (Request $request, $id){
        try {
            $part = Loan_Unit_Ticket_Parts_Details_Model::findOrFail($id);
            $ticket = Loan_Unit_Part_Tickets_Model::with('user_owner')->findOrFail($part->ticket_id);

            if ($part->status != '2') {
                return response()->json([
                    'success' => false,
                    'message' => 'Chỉ có part đang ở trạng thái "Borrowed" mới có thể trả !',
                ], 400);
            } else {
                $validate_data = $request->validate([
                    'new_ct_return' => 'required',
                    'end_date' => 'required'
                ]);

                $part->status = '3';
                $part->new_ct_return = strip_tags($validate_data['new_ct_return']);
                $part->end_date = strip_tags($validate_data['end_date']);

                $part->save();

                tracking_info_service::add(
                    $ticket->id,
                    auth()->id(),
                    4,
                    'confirm part returned at'
                );

                try {
                    $update_part_details_to_excel = Http::post(config('services.api_service.spectre_crown_warehouse_export_details_to_excel_url'), [
                        'id' => $part->id,
                        'ticket_id' => $ticket->id,
                        'user_owner' => $ticket->user_owner?->fullname ?? '',
                        'ticket_receipt' => $ticket->ticket_receipt ?? '',
                        'part_request' => $part->part_request ?? '',
                        'update_type' => 2,
                        'status' => match($part->status)
                        {
                            '1' => 'Requested',
                            '2' => 'Borrowed, not returned yet',
                            '3' => 'Returned',
                            '4' => 'Canceled',
                            '5' => 'Will not be returned',
                            default => 'Unknown'
                        },
                        'loan_unit_asset_tag' => $part->loan_unit_asset_tag ?? '',
                        'loan_unit_serial_number' => $part->loan_unit_serial_number ?? '',
                        'ct_loaned' => $part->ct_loaned ?? '',
                        'new_ct_return' => $part->new_ct_return ?? '',
                        'original' => match($part->original)
                        {
                            '1' => 'Crown',
                            '2' => 'Spectre',
                            '3' => 'T1 (FPT, DGW, Elite)',
                            default => 'Unknown'
                        },
                        'start_date' => $part->start_date ?? '',
                        'end_date' => $part->end_date ?? '',
                        'created_at' => $part->created_at ?? '',
                        'updated_at' => $part->updated_at ?? '',
                        'note' => $part->note ?? '',
                        

                        
                    ]);

                    if ($update_part_details_to_excel->successful()) { 
                        return response()->json([
                            'success' => true,
                            'message' => 'Part confirm returned successfully',
                        ]);
                    } else {
                        // Xử lý lỗi nếu phản hồi không thành công
                        return response()->json([
                            'success' => false,
                            'message' => 'Part return thành công nhưng thông tin chưa tới được file excel do: ' .$update_part_details_to_excel->getMessage(),
                        ], 500);
                    } 
                } catch (\Exception $e) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Part return thành công nhưng thông tin chưa tới được file excel do: ' .$e->getMessage(),
                    ], 500);
                }


            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to confirm return part due to ' .$e->getMessage(),
            ], 500);
        }
    }

    public function Close_Loan_Unit_Part_Ticket (Request $request, $id){
        try {
            $ticket = Loan_Unit_Part_Tickets_Model::with('user_owner')->findOrFail($id);
            // Nếu part đang status 1 thì chuyển sang status 4 canceled
            Loan_Unit_Ticket_Parts_Details_Model::where('ticket_id', $id)
                ->where('status', '1')
                ->update([
                    'status' => '4',
                ]);
            $parts_not_returned = Loan_Unit_Ticket_Parts_Details_Model::where('ticket_id', $id)->whereNotIn('status', ['3', '4', '5'])->exists(); //
            if (in_array($ticket->status, ['3', '4'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Chỉ có ticket đang ở trạng thái "Open" hoặc "In progress" mới có thể đóng !',
                ], 400);
            } else if ($parts_not_returned) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể đóng ticket do vẫn còn part chưa được trả hoặc canceled !',
                ], 400);

            } else {
                
                    $validate_data = $request->validate([
                        'status' => 'required',
                    ]);

                if ($validate_data['status'] == '3') {
                    $ticket->status = $validate_data['status'];
                    $ticket->save();

                    tracking_info_service::add(
                        $ticket->id,
                        auth()->id(),
                        4,
                        'closed ticket at'
                    );

                    $leader_email = User::where('id', $ticket->user_owner->leader_id)->value('email');
                    $originalMap = [
                        '1' => 'Crown',
                        '2' => 'Spectre',
                        '3' => 'T1 (FPT, DGW, Elite)',
                    ];
                    $parts_units_loaned_info = Loan_Unit_Ticket_Parts_Details_Model::where([
                        ['ticket_id', $id],
                        ['status', '3'],
                    ])->get()->map(function ($item) use ($originalMap) {

                        $item->original = $originalMap[$item->original] ?? 'Không xác định';

                        return $item;
                    });
                    ;

                    try {
                        // Gửi dữ liệu qua Http Post
                        $send_approval = Http::post(config('services.api_service.loan_unit_complete_url'), [
                            'ticket_id' => $ticket->id,
                            'ticket_owner' => $ticket->user_owner->fullname,
                            'ticket_owner_email' => $ticket->user_owner->email,
                            'receipt' => $ticket->ticket_receipt,
                            'leader_email' => $leader_email,
                            'parts_units_loaned_info' => $parts_units_loaned_info,
                        ]);

                        

                        if ($send_approval->successful()) {
                            return response()->json([
                                'success' => true,
                                'message' => 'Ticket completed & Notification sent successfully',
                            ]);
                        } else {
                            return response()->json([
                                'success' => false,
                                'message' => 'Ticket completed but notification send failed due to: ' . $send_approval->body(),
                            ], 500);
                        } 
                    } catch (\Exception $e) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Failed to send notification due to: ' . $e->getMessage(),
                        ], 500);
                    }
                } else {
                    $ticket->status = $validate_data['status'];
                    $ticket->save();

                    tracking_info_service::add(
                        $ticket->id,
                        auth()->id(),
                        4,
                        'canceled ticket at'
                    );

                    return response()->json([
                        'success' => true,
                        'message' => 'Ticket canceled successfully !',
                    ]);

                }


            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to close ticket due to ' .$e->getMessage(),
            ], 500);
        }
    }

    public function Cancel_Loan_Unit_Part ($id){
        try {
            // ĐỔI THÀNH ->first() ĐỂ LẤY CHÍNH XÁC 1 ĐỐI TƯỢNG MODEL
            $part_details = Loan_Unit_Ticket_Parts_Details_Model::where('id', $id)->first();
            $ticket = Loan_Unit_Part_Tickets_Model::where('id', $part_details->ticket_id)->first();

            // Kiểm tra xem ID này có tồn tại trong DB không để tránh lỗi Call to a member function on null
            if (!$part_details) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy thông tin part này!',
                ], 404);
            }

            // Bây giờ bạn có thể gọi ->status thoải mái
            if ($part_details->status != '1'){
                return response()->json([
                    'success' => false,
                    'message' => 'Chỉ có part đang ở trạng thái "Open" mới có thể cancel !',
                ], 400);
            } else {
                $part_details->status = '4';
                $part_details->save(); // Hàm này sẽ chạy thành công

                tracking_info_service::add(
                    $part_details->ticket_id, // Lấy được ticket_id chuẩn xác
                    auth()->id(),
                    4,
                    'canceled part at'
                );

                try {
                    $update_part_details_to_excel = Http::post(config('services.api_service.spectre_crown_warehouse_export_details_to_excel_url'), [
                        'id' => $part_details->id,
                        'ticket_id' => $ticket->id,
                        'user_owner' => $ticket->user_owner?->fullname ?? '',
                        'ticket_receipt' => $ticket->ticket_receipt ?? '',
                        'part_request' => $part_details->part_request ?? '',
                        'update_type' => 2,
                        'status' => match($part_details->status)
                        {
                            '1' => 'Requested',
                            '2' => 'Borrowed, not returned yet',
                            '3' => 'Returned',
                            '4' => 'Canceled',
                            '5' => 'Will not be returned',
                            default => 'Unknown'
                        },
                        'loan_unit_asset_tag' => $part_details->loan_unit_asset_tag ?? '',
                        'loan_unit_serial_number' => $part_details->loan_unit_serial_number ?? '',
                        'ct_loaned' => $part_details->ct_loaned ?? '',
                        'new_ct_return' => $part_details->new_ct_return ?? '',
                        'original' => match($part_details->original)
                        {
                            '1' => 'Crown',
                            '2' => 'Spectre',
                            '3' => 'T1 (FPT, DGW, Elite)',
                            default => 'Unknown'
                        },
                        'start_date' => $part_details->start_date ?? '',
                        'end_date' => $part_details->end_date ?? '',
                        'created_at' => $part_details->created_at ?? '',
                        'updated_at' => $part_details->updated_at ?? '',
                        'note' => $part_details->note ?? '',
                        

                        
                    ]);

                    if ($update_part_details_to_excel->successful()) { 
                        return response()->json([
                            'success' => true,
                            'message' => 'Part canceled successfully',
                        ]);
                    } else {
                        // Xử lý lỗi nếu phản hồi không thành công
                        return response()->json([
                            'success' => false,
                            'message' => 'Part cancel thành công nhưng thông tin chưa tới được file excel do: ' .$update_part_details_to_excel->getMessage(),
                        ], 500);
                    } 
                } catch (\Exception $e) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Part cancel thành công nhưng thông tin chưa tới được file excel do: ' .$e->getMessage(),
                    ], 500);
                }

                
            }
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel part due to ' .$e->getMessage(),
            ], 500);
        }
    }

    public function Power_Automate_Cancel_Loan_Unit_Part_Tickets (Request $request){
        if ($request->header('api-key') !== config('services.api_service.power_automate_api_key')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access. Invalid API key.',
            ], 401);
        } else {
            $expiredDate = now()->subDays(5);

            $tickets = Loan_Unit_Part_Tickets_Model::with('user_owner')
                ->where('status', '1')
                ->where('updated_at', '<=', $expiredDate)
                ->get();
            

            $email_list = $tickets->pluck('user_owner.email')->toArray();//
            $email_list = array_unique($email_list);
            $email_list = implode(';', $email_list);

            foreach ($tickets as $ticket) {

                // Cancel ticket
                $ticket->status = '4';
                $ticket->save();

                // Update tất cả part details của ticket
                $part = Loan_Unit_Ticket_Parts_Details_Model::where('ticket_id', $ticket->id)
                    ->update([
                        'status' => '4',
                    ]);

                tracking_info_service::add(
                    $ticket->id,
                    10,
                    4,
                    'auto canceled ticket at'
                );

                Http::post(config('services.api_service.spectre_crown_warehouse_export_details_to_excel_url'), [
                    'id' => $part->id,
                    'ticket_id' => $ticket->id,
                    'user_owner' => $ticket->user_owner?->fullname ?? '',
                    'ticket_receipt' => $ticket->ticket_receipt ?? '',
                    'part_request' => $part->part_request ?? '',
                    'update_type' => 2,
                    'status' => match($part->status)
                    {
                        '1' => 'Requested',
                        '2' => 'Borrowed, not returned yet',
                        '3' => 'Returned',
                        '4' => 'Canceled',
                        '5' => 'Will not be returned',
                        default => 'Unknown'
                    },
                    'loan_unit_asset_tag' => $part->loan_unit_asset_tag ?? '',
                    'loan_unit_serial_number' => $part->loan_unit_serial_number ?? '',
                    'ct_loaned' => $part->ct_loaned ?? '',
                    'new_ct_return' => $part->new_ct_return ?? '',
                    'original' => match($part->original)
                    {
                        '1' => 'Crown',
                        '2' => 'Spectre',
                        '3' => 'T1 (FPT, DGW, Elite)',
                        default => 'Unknown'
                    },
                    'start_date' => $part->start_date ?? '',
                    'end_date' => $part->end_date ?? '',
                    'created_at' => $part->created_at ?? '',
                    'updated_at' => $part->updated_at ?? '',
                    'note' => $part->note ?? '',
                    

                    
                ]);

                
            }

            if (count($tickets) > 0){
                $canceled_tickets = $tickets->map(function ($ticket) {
                    $ticket_id = $ticket->id;
                    $userName = $ticket->user_owner->fullname;
                    $receipt = $ticket->ticket_receipt;
                    $customer_unit_info = $ticket->customer_unit_info;

                    return [
                        'ticket_id' => $ticket_id,
                        'user_name'   => $userName,
                        'receipt' => $receipt,
                        'customer_unit_info' => $customer_unit_info,
                    ];
                })->toArray();

                return response()->json([
                    'success' => true,
                    'email_list' => $email_list,
                    'canceled_tickets' => $canceled_tickets
                ]);
            }
        }
    }


    public function Change_Loan_Unit_Part_Ticket_Status_To_Checking($id) {
        try {
            $ticket = Loan_Unit_Part_Tickets_Model::findOrFail($id);
            $ticket->status = '5';
            $ticket->save();

            return response()->json([
                'success' => true,
                'message' => 'Ticket changed to "Checking" successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to change ticket status due to ' .$e->getMessage(),
            ], 500);
        }
    }


}
