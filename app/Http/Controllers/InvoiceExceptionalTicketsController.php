<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Invoice_Exceptional_Tickets_Model;
use App\Models\Attachments_Model;
use App\Models\Comments_Model;
use App\Models\User;
use App\Services\tracking_info_service;
use DateTime;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;

class InvoiceExceptionalTicketsController extends Controller
{
    //
    public function index(){ 
        if (auth()->user()->hasRole('ROLE_SUPER_ADMIN') || auth()->user()->hasRole('ROLE_INVOICE_EXCEPTIONAL_L1_APPROVER') || auth()->user()->hasRole('ROLE_INVOICE_EXCEPTIONAL_L2_APPROVER')) {
            $pending_tickets = Invoice_Exceptional_Tickets_Model::query()->whereIn('status', ['1', '2', '3'])->paginate(10);
            // $tickets_waiting_approval = Invoice_Exceptional_Tickets_Model::where('status', '3')->get();
            $all_tickets = Invoice_Exceptional_Tickets_Model::query()->orderByDesc('created_at')->paginate(10);
            return view('invoice-exceptional-menu', compact('pending_tickets', 'all_tickets'));
        } 
        else {
            $pending_tickets = Invoice_Exceptional_Tickets_Model::query()
                ->where('user_id', auth()->id()) //lọc ra ticket của user đó
                ->whereIn('status', ['1', '2', '3']) // lọc ra ticket đang pending
                ->paginate(10);

            // $tickets_waiting_approval = Invoice_Exceptional_Tickets_Model::where('user_id', auth()->id())->whereIn('status', [ '2', '3'])
            //     ->get();
            
            $all_tickets = Invoice_Exceptional_Tickets_Model::where('user_id', auth()->id())->orderByDesc('created_at')->paginate(10);

            return view('invoice-exceptional-menu', compact('pending_tickets', 'all_tickets'));

            
        }
        
    }

    public function Filter_Pending_Tickets(Request $request){
        if (auth()->user()->hasRole('ROLE_SUPER_ADMIN') || auth()->user()->hasRole('ROLE_INVOICE_EXCEPTIONAL_L1_APPROVER') || auth()->user()->hasRole('ROLE_INVOICE_EXCEPTIONAL_L2_APPROVER')) {
            $query = Invoice_Exceptional_Tickets_Model::whereIn('status', ['1', '2', '3']);
        } else {
            $query = Invoice_Exceptional_Tickets_Model::with('user_owner')
                ->where('user_id', auth()->id())
                ->whereIn('status', ['1', '2', '3']);
        }

        
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('ticket_receipt', 'like', "%{$search}%")
                    ->orWhere('invoice_number', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('product_number', 'like', "%{$search}%");

                    
            });
        }


        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('support_type')) {
            $query->where('support_type', $request->support_type);
        }


        $pending_tickets = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // AJAX Search
        if ($request->ajax()) {
            return view('tables.pending-invoice-exceptional-tickets-table', compact('pending_tickets'))->render();
        }
    }

    public function Filter_All_Tickets(Request $request){
        if (auth()->user()->hasRole('ROLE_SUPER_ADMIN') || auth()->user()->hasRole('ROLE_INVOICE_EXCEPTIONAL_L1_APPROVER') || auth()->user()->hasRole('ROLE_INVOICE_EXCEPTIONAL_L2_APPROVER')) {
            $query = Invoice_Exceptional_Tickets_Model::query();
        } else {
            $query = Invoice_Exceptional_Tickets_Model::with('user_owner')
                ->where('user_id', auth()->id());
        }

        
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('ticket_receipt', 'like', "%{$search}%")
                    ->orWhere('invoice_number', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('product_number', 'like', "%{$search}%");

                    
            });
        }


        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('support_type')) {
            $query->where('support_type', $request->support_type);
        }


        $all_tickets = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // AJAX Search
        if ($request->ajax()) {
            return view('tables.all-invoice-exceptional-tickets-table', compact('all_tickets'))->render();
        }
    }

    public function Create_Invoice_Exceptional_Tickets(Request $request){
        try {
            $validate_data = $request->validate([
                'ticket_receipt' => 'required',
                'invoice_number' => 'required',
                'serial_number' => 'required',
                'product_number' => 'required',
                'product_model' => 'required',
                'invoice_date' => 'required',
                'expired_date' => 'required',
                'retail_name' => 'required',
                'company_customer_name' => 'required',
                'support_type' => 'required',
                'description' => 'required',
                'attachments.*' => 'file|max:20480|mimetypes:image/jpeg,image/png,application/pdf,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/octet-stream',
            ]);
            
            $validate_data['user_id'] = auth()->id();
            $validate_data['status'] = '2';
            $validate_data['ticket_receipt'] = strip_tags($validate_data['ticket_receipt']);
            $validate_data['invoice_number'] = strip_tags($validate_data['invoice_number']);
            $validate_data['serial_number'] = strip_tags($validate_data['serial_number']);
            $validate_data['product_number'] = strip_tags($validate_data['product_number']);
            $validate_data['product_model'] = strip_tags($validate_data['product_model']);
            $validate_data['invoice_date'] = strip_tags($validate_data['invoice_date']);
            $validate_data['expired_date'] = strip_tags($validate_data['expired_date']);
            $validate_data['retail_name'] = strip_tags($validate_data['retail_name']);
            $validate_data['company_customer_name'] = strip_tags($validate_data['company_customer_name']);
            $validate_data['support_type'] = strip_tags($validate_data['support_type']);
            $validate_data['description'] = strip_tags($validate_data['description']);

            $ticket = Invoice_Exceptional_Tickets_Model::create($validate_data);
            if ($request->hasFile('attachments')) { //Kiểm tra xem có file nào được upload lên không

                foreach ($request->file('attachments') as $file) { //Duyệt qua từng file được upload lên
                    $originalName = $file->getClientOriginalName();
                    $folderPath = '7/'.$ticket->id;
                    $filePath = $file->storeAs($folderPath, $originalName, 'attachments'); // Lưu file vào thư mục '/'
                    
                    Attachments_Model::create([
                        'type_of_ticket' => 7,
                        'ticket_id' => $ticket->id,
                        'file_path' => $filePath,   
                        'name' => $originalName,// Lưu tên gốc của file vào cơ sở dữ liệu
                    ]);
                }
                
            }

            tracking_info_service::add(
                $ticket->id, 
                auth()->id(), 
                7,
                'created ticket at'
            );

            $send_approve_ticket = Invoice_Exceptional_Tickets_Model::with('user_owner', 'active_attachments')->findOrFail($ticket->id);
            $attachments = $ticket->active_attachments->map(function ($file) {
                return [
                    'fileName' => basename($file->file_path),
                    'fileContent' => base64_encode(
                        Storage::disk('attachments')->get(
                            $file->file_path
                        )
                    ),
                ];
            });

            try {
                $send_approval = Http::post(config('services.api_service.invoice_exceptional_create_ticket_request_url'), [
                    'ticket_id' => $ticket->id,
                    'team' => $send_approve_ticket->user_owner->team,
                    'ticket_status' => '2',
                    'ticket_owner' => $send_approve_ticket->user_owner->fullname,
                    'ticket_owner_email' => $send_approve_ticket->user_owner->email,
                    'leader_email' => User::where('id', $send_approve_ticket->user_owner->leader_id)->value('email'),
                    'receipt' => $send_approve_ticket->ticket_receipt,
                    'invoice_number' => $send_approve_ticket->invoice_number,
                    'serial_number' => $send_approve_ticket->serial_number,
                    'product_number' => $send_approve_ticket->product_number,
                    'product_model' => $send_approve_ticket->product_model,
                    'invoice_date' => $send_approve_ticket->invoice_date,
                    'expired_date' => $send_approve_ticket->expired_date,
                    'retail_name' => $send_approve_ticket->retail_name,
                    'company_customer_name' => $send_approve_ticket->company_customer_name,

                    'support_type' => match($send_approve_ticket->support_type)
                    {
                        '1' => 'Hóa đơn xuất sau (1 máy)',
                        '2' => 'Hóa đơn xuất sau (Nhiều máy)',
                        '3' => 'Kích hoạt bảo hành (1 máy)',
                        '4' => 'Kích hoạt bảo hành (Nhiều máy)',
                        default => 'Unknown',
                    },
                    'support_type_id' => $send_approve_ticket->support_type,
                    'description' => $send_approve_ticket->description,
                    'attachments' => $attachments,
                ]);

                if ($send_approval->successful()) {
                    tracking_info_service::add(
                        $ticket->id, 
                        auth()->id(), 
                        7,
                        'sent approval request at'
                    );
                    return response()->json([
                        'success' => true,
                        'message' => 'Ticket created successfully & Approval request sent !',
                        'ticket_receipt' => $ticket->id,
                        'support_type' => match($ticket->support_type)
                        {
                            '1' => 'Hóa đơn xuất sau (1 máy)',
                            '2' => 'Hóa đơn xuất sau (Nhiều máy)',
                            '3' => 'Kích hoạt bảo hành (1 máy)',
                            '4' => 'Kích hoạt bảo hành (Nhiều máy)',
                            default => 'Unknown',
                        },
                        'description' => $ticket->description,
                        'product_model' => $ticket->product_model,
                        'status' => match($ticket->status) {
                            '1' => 'Open',
                            '2' => 'Waiting approve invoice',
                            '3' => 'Waiting re-activate warranty',
                            '4' => 'Completed',
                            '5' => 'Rejected',
                            default => 'Unknown'
                        },
                    ]);
                } else {
                    // Xử lý lỗi nếu phản hồi không thành công
                    return response()->json([
                        'success' => false,
                        'message' => 'Ticket tạo thành công, nhưng API trả lỗi: ' . $send_approval->body(),
                    ], 500);
                } 
                } catch (\Exception $e) {
                    // Xử lý lỗi nếu có
                    return response()->json([
                        'success' => false,
                        'message' => 'Failed to send approve due to ' . $e->getMessage(),
                    ], 500);
                }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create ticket due to ' .$e->getMessage(),
            ], 500);
        }

    }

    public function Show_Invoice_Exceptional_Ticket_Details($id) {
        $ticket = Invoice_Exceptional_Tickets_Model::with(['user_owner', 'active_attachments','ticket_tracking_info','ticket_comments.attachments', 'ticket_comments.user'])->findOrFail($id);
        return view('invoice-exceptional-menu-details', compact('ticket'));
    }

    public function Add_Comment_Invoice_Exceptional_Ticket(Request $request, $id){
        $comment_info_input = $request->validate([
            'comment' => 'required_without_all:attachments|string|nullable',
            'attachments' => 'required_without_all:comment|array|nullable',
            'attachments.*' => 'file|max:20480|mimes:jpg,jpeg,png,pdf,xlsx,docx',
        ]);

        $comment_info_input['comment'] = strip_tags($comment_info_input['comment']);
        $comment_info_input['ticket_id'] = $id;
        $comment_info_input['type_of_ticket'] = 7;
        $comment_info_input['user_id'] = auth()->id();
        
        
        $comment = Comments_Model::create($comment_info_input);
        

        if($request->hasFile('attachments'))
        {
            foreach($request->file('attachments') as $file)
            {
                $originalName = $file->getClientOriginalName();
                $folderPath = '7/'.$id;
                $filePath = $file->storeAs($folderPath, $originalName, 'attachments'); // Lưu file vào thư mục 'attachments' đã được cấu hình trong config/filesystems.php, với đường dẫn là 'attachments/1/{ticket_id}/{original_file_name}'
                
                Attachments_Model::create([
                    'type_of_ticket' => 7,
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

    public function Edit_Invoice_Exceptional_Ticket(Request $request, $id){
        $ticket = Invoice_Exceptional_Tickets_Model::with('user_owner')->findOrFail($id);
        try {
            if ($ticket->status == '1') {
                $validate_data = $request->validate([
                    'ticket_receipt' => 'required',
                    'invoice_number' => 'required',
                    'serial_number' => 'required',
                    'product_number'=> 'required',
                    'expired_date' => 'required',
                    'invoice_date' => 'required',
                    'product_model' => 'required',
                    'description' => 'required',
                    'retail_name' => 'required',
                    'company_customer_name' => 'required',
                    'support_type' => 'required',
                    'attachments.*' => 'file|max:20480|mimetypes:image/jpeg,image/png,application/pdf,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/octet-stream',
            ]);

                $validate_data['ticket_receipt'] = strip_tags($validate_data['ticket_receipt']);
                $validate_data['invoice_number'] = strip_tags($validate_data['invoice_number']);
                $validate_data['serial_number'] = strip_tags($validate_data['serial_number']);
                $validate_data['product_number'] = strip_tags($validate_data['product_number']);
                $validate_data['expired_date'] = strip_tags($validate_data['expired_date']);
                $validate_data['invoice_date'] = strip_tags($validate_data['invoice_date']);
                $validate_data['product_model'] = strip_tags($validate_data['product_model']);
                $validate_data['description'] = strip_tags($validate_data['description']);
                $validate_data['retail_name'] = strip_tags($validate_data['retail_name']);
                $validate_data['company_customer_name'] = strip_tags($validate_data['company_customer_name']);
                $validate_data['support_type'] = strip_tags($validate_data['support_type']);
                
                $ticket->ticket_receipt = $validate_data['ticket_receipt'];
                $ticket->invoice_number = $validate_data['invoice_number'];
                $ticket->serial_number = $validate_data['serial_number'];
                $ticket->product_number = $validate_data['product_number'];
                $ticket->expired_date = $validate_data['expired_date'];
                $ticket->invoice_date = $validate_data['invoice_date'];
                $ticket->product_model = $validate_data['product_model'];
                $ticket->description = $validate_data['description'];
                $ticket->retail_name = $validate_data['retail_name'];
                $ticket->company_customer_name = $validate_data['company_customer_name'];
                $ticket->support_type = $validate_data['support_type'];


                tracking_info_service::add(
                    $ticket->id, 
                    auth()->id(), 
                    7,
                    'edited ticket at'
                );

                $ticket->save();

                if ($request->hasFile('attachments')) { //Kiểm tra xem có file nào được upload lên không

                    foreach ($request->file('attachments') as $file) { //Duyệt qua từng file được upload lên
                        $originalName = $file->getClientOriginalName();
                        $folderPath = '7/'.$id;
                        $filePath = $file->storeAs($folderPath, $originalName, 'attachments'); // Lưu file vào thư mục 'attachments' đã được cấu hình trong config/filesystems.php, với đường dẫn là 'attachments/1/{ticket_id}/{original_file_name}'
                        
                        Attachments_Model::create([
                            'type_of_ticket' => 7, // Giả sử 1 là mã cho software ticket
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
            } else return response()->json([
                'success' => false,
                'message' => 'Chỉ có ticket đang ở trạng thái "Open" mới được phép edit !',
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create ticket due to ' .$e->getMessage(),
            ], 500);
        }
    }

    public function Send_Approve_Invoice_Exceptional($id) {
        $ticket = Invoice_Exceptional_Tickets_Model::with('user_owner', 'active_attachments')->findOrFail($id);
        $attachments = $ticket->active_attachments->map(function ($file) {
            return [
                'fileName' => basename($file->file_path),
                'fileContent' => base64_encode(
                    Storage::disk('attachments')->get(
                        $file->file_path
                    )
                ),
            ];
        });
        try {
            if ($ticket->status == '1' && $ticket->highest_approved_step == '1') {
                
                $ticket->status = '2';
                $ticket->save();
                
                try {
                    $send_approval = Http::post(config('services.api_service.invoice_exceptional_create_ticket_request_url'), [
                        'ticket_id' => $ticket->id,
                        'team' => $ticket->user_owner->team,
                        'ticket_status' => '2',
                        'ticket_owner' => $ticket->user_owner->fullname,
                        'ticket_owner_email' => $ticket->user_owner->email,
                        'leader_email' => User::where('id', $ticket->user_owner->leader_id)->value('email'),
                        'receipt' => $ticket->ticket_receipt,
                        'invoice_number' => $ticket->invoice_number,
                        'serial_number' => $ticket->serial_number,
                        'product_number' => $ticket->product_number,
                        'product_model' => $ticket->product_model,
                        'invoice_date' => $ticket->invoice_date,
                        'expired_date' => $ticket->expired_date,
                        'retail_name' => $ticket->retail_name,
                        'company_customer_name' => $ticket->company_customer_name,

                        'support_type' => match($ticket->support_type)
                        {
                            '1' => 'Hóa đơn xuất sau (1 máy)',
                            '2' => 'Hóa đơn xuất sau (Nhiều máy)',
                            '3' => 'Kích hoạt bảo hành (1 máy)',
                            '4' => 'Kích hoạt bảo hành (Nhiều máy)',
                            default => 'Unknown',
                        },
                        'support_type_id' => $ticket->support_type,
                        'description' => $ticket->description,
                        'attachments' => $attachments,
                    ]);

                    if ($send_approval->successful()) {
                        tracking_info_service::add(
                            $ticket->id, 
                            auth()->id(), 
                            7,
                            'sent approval request at'
                        );
                        
                        return response()->json([
                            'success' => true,
                            'message' => 'Sent approve successfully'
                        ]);
                        
                    } else {
                        // Xử lý lỗi nếu phản hồi không thành công
                        return response()->json([
                            'success' => false,
                            'message' => 'Failed to send approve due to: ' . $send_approval->body(),
                        ], 500);
                    } 
                } catch (\Exception $e) {
                    // Xử lý lỗi nếu có
                    return response()->json([
                        'success' => false,
                        'message' => 'Failed to send approve due to: ',
                        'error' => $e->getMessage(), // Có thể bỏ ở môi trường production
                    ], 500);
                }
                
            } else if ($ticket->status == '1' && $ticket->highest_approved_step == '2') {
                $ticket->status = '3';
                $ticket->save();
                try {
                    $send_approval = Http::post(config('services.api_service.invoice_exceptional_create_ticket_request_url'), [
                        'ticket_id' => $ticket->id,
                        'ticket_status' => '3',
                        'ticket_owner' => $ticket->user_owner->fullname,
                        'ticket_owner_email' => $ticket->user_owner->email,
                        'leader_email' => User::where('id', $ticket->user_owner->leader_id)->value('email'),
                        'receipt' => $ticket->ticket_receipt,
                        'invoice_number' => $ticket->invoice_number,
                        'serial_number' => $ticket->serial_number,
                        'product_number' => $ticket->product_number,
                        'product_model' => $ticket->product_model,
                        'invoice_date' => $ticket->invoice_date,
                        'expired_date' => $ticket->expired_date,
                        'retail_name' => $ticket->retail_name,
                        'company_customer_name' => $ticket->company_customer_name,

                        'support_type' => match($ticket->support_type)
                        {
                            '1' => 'Hóa đơn xuất sau (1 máy)',
                            '2' => 'Hóa đơn xuất sau (Nhiều máy)',
                            '3' => 'Kích hoạt bảo hành (1 máy)',
                            '4' => 'Kích hoạt bảo hành (Nhiều máy)',
                            default => 'Unknown',
                        },
                        'support_type_id' => $ticket->support_type,
                        'description' => $ticket->description,
                        'attachments' => $attachments,
                    ]);

                    if ($send_approval->successful()) {
                        tracking_info_service::add(
                            $ticket->id, 
                            auth()->id(), 
                            7,
                            'sent approval request at'
                        );
                        return response()->json([
                            'success' => true,
                            'message' => 'Sent approve successfully'
                        ]);
                        
                    } else {
                        // Xử lý lỗi nếu phản hồi không thành công
                        return response()->json([
                            'success' => false,
                            'message' => 'Failed to send approve due to: ' . $send_approval->body(),
                        ], 500);
                    } 
                } catch (\Exception $e) {
                    // Xử lý lỗi nếu có
                    return response()->json([
                        'success' => false,
                        'message' => 'Failed to send approve due to: ',
                        'error' => $e->getMessage(), // Có thể bỏ ở môi trường production
                    ], 500);
                }

            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Chỉ có ticket đang ở trạng thái "Open" mới có thể request approve !',
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to send approve due to ' .$e->getMessage(),
                'error' => $e->getMessage(), // Có thể bỏ ở môi trường production
            ], 500);
        }

    }

    public function Invoice_Exceptional_Approve_Lv1($id){
        $ticket = Invoice_Exceptional_Tickets_Model::with('user_owner')->findOrFail($id);
        try {
            if ($ticket->status != '2') {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể approve ticket. Ticket không ở trạng thái đang chờ phê duyệt.',
                ], 400);
            }
            else if ($ticket->status == '2' && ($ticket->support_type == '1' || $ticket->support_type == '2')){
                $ticket->status = '4';
                $ticket->save();

                tracking_info_service::add(
                    $ticket->id,
                    auth()->id(),
                    7, //1 là mã cho software ticket
                    'approved invoice at',
                );

                return response()->json([
                    'success' => true,
                    'message' => 'Invoice approved !',
                ], 200);
            } else if ($ticket->status == '2' && ($ticket->support_type == '3' || $ticket->support_type == '4'))  {
                $ticket->status = '3';
                $ticket->highest_approved_step = '2';
                $ticket->save();

                tracking_info_service::add(
                    $ticket->id,
                    auth()->id(),
                    7, //1 là mã cho software ticket
                    'approved invoice at',
                );

                return response()->json([
                    'success' => true,
                    'message' => 'Invoice approved !',
                ], 200);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to approve due to ',
                'error' => $e->getMessage(), // Có thể bỏ ở môi trường production
            ], 500);
        }
    }

    public function Invoice_Exceptional_Approve_Lv2($id){
        $ticket = Invoice_Exceptional_Tickets_Model::with('user_owner')->findOrFail($id);
        try {
            if ($ticket->status != '3') {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể approve ticket. Ticket không ở trạng thái đang chờ active warranty.',
                ], 400);
            }
            else if ($ticket->status == '3' && ($ticket->support_type == '3' || $ticket->support_type == '4')){
                $ticket->status = '4';
                $ticket->save();

                tracking_info_service::add(
                    $ticket->id,
                    auth()->id(),
                    7, //1 là mã cho software ticket
                    'approved ticket at',
                );

                return response()->json([
                    'success' => true,
                    'message' => 'Re-active warranty completed !',
                ], 200);
            } 
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to approve due to ',
                'error' => $e->getMessage(), // Có thể bỏ ở môi trường production
            ], 500);
        }
    }

    public function Invoice_Exceptional_Reject($id){
        $ticket = Invoice_Exceptional_Tickets_Model::with('user_owner')->findOrFail($id);
        try {
            if ($ticket->status == 1 || $ticket->status == 4 || $ticket->status == 5) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể reject ticket. Ticket không ở trạng thái đang chờ phê duyệt.',
                ], 400);
            }
            else {
                $ticket->status = '5';
                $ticket->save();

                tracking_info_service::add(
                    $ticket->id,
                    auth()->id(),
                    7, //1 là mã cho software ticket
                    'rejected ticket at',
                );

                return response()->json([
                    'success' => true,
                    'message' => 'Ticket rejected !',
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to reject ticket due to: ',
                'error' => $e->getMessage(), // Có thể bỏ ở môi trường production
            ], 500);
        }
        
    }

    public function Re_Open_Invoice_Exceptional_Ticket($id) {
        $ticket = Invoice_Exceptional_Tickets_Model::with('user_owner')->findOrFail($id);
        try {
            if ($ticket->status == '4' || $ticket->status == '5') {
                $ticket->status = '1'; //đổi status thành "Open"
                tracking_info_service::add(
                    $ticket->id,
                    auth()->id(),
                    7, //1 là mã cho software ticket
                    're-opened ticket at',
                );
                $ticket->save();
                return response()->json([
                    'success' => true,
                    'message' => 'Ticket re-opened successfully',
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Chỉ có ticket ở trạng thái "Completed", "Rejected" hoặc "Canceled" mới có thể re-open !',
                ], 400);
            } 
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to re-open ticket due to: ',
                'error' => $e->getMessage(), // Có thể bỏ ở môi trường production
            ], 500);
        }
    }

    public function Request_Sale_Support(Request $request, $id){
        try {
        $request_info = $request->validate([
            'email_request' => 'required|string',
            'deadline_date' => 'required',
        ]);

        // Tách danh sách email bằng dấu ;
        $emails = array_filter(
            array_map('trim', explode(';', $request_info['email_request']))
        );

        // Validate từng email
        foreach ($emails as $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return response()->json([
                    'success' => false,
                    'message' => "Email không hợp lệ: {$email}",
                ], 422);
            }
        }

        // Chuẩn hóa lại danh sách email
        $request_info['email_request'] = strip_tags(implode(';', $emails));
        // $request_info['deadline_date'] = $request_info['deadline_date']->format('Y-m-d H:i:s');
        $date = new DateTime($request_info['deadline_date']); 
        $request_info['deadline_date'] = $date->format('Y-m-d H:i:s');

        $ticket = Invoice_Exceptional_Tickets_Model::with('user_owner', 'active_attachments')->findOrFail($id);
        
            if ($ticket->status == '5' && ($ticket->support_type == '1' || $ticket->support_type == '2')) {
                $attachments = $ticket->active_attachments->map(function ($file) {
                    return [
                        'fileName' => basename($file->file_path),
                        'fileContent' => base64_encode(
                            Storage::disk('attachments')->get(
                                $file->file_path
                            )
                        ),
                    ];
                });

                $send_approval = Http::post(config('services.api_service.invoice_exceptional_request_sale_support_url'), [
                    'ticket_id' => $ticket->id,
                    'ticket_owner' => $ticket->user_owner->fullname,
                    'ticket_owner_email' => $ticket->user_owner->email,
                    'leader_email' => User::where('id', $ticket->user_owner->leader_id)->value('email'),
                    'receipt' => $ticket->ticket_receipt,
                    'invoice_number' => $ticket->invoice_number,
                    'serial_number' => $ticket->serial_number,
                    'product_number' => $ticket->product_number,
                    'product_model' => $ticket->product_model,
                    'invoice_date' => $ticket->invoice_date,
                    'expired_date' => $ticket->expired_date,
                    'retail_name' => $ticket->retail_name,
                    'company_customer_name' => $ticket->company_customer_name,

                    'support_type' => match($ticket->support_type)
                    {
                        '1' => 'Hóa đơn xuất sau (1 máy)',
                        '2' => 'Hóa đơn xuất sau (Nhiều máy)',
                        '3' => 'Kích hoạt bảo hành (1 máy)',
                        '4' => 'Kích hoạt bảo hành (Nhiều máy)',
                        default => 'Unknown',
                    },
                    'support_type_id' => $ticket->support_type,
                    'description' => $ticket->description,
                    'attachments' => $attachments,
                    'email_request' => $request_info['email_request'],
                    'deadline_date' => $request_info['deadline_date'],
                ]);


                if ($send_approval->successful()) {
                    tracking_info_service::add(
                        $ticket->id,
                        auth()->id(),
                        7, //1 là mã cho software ticket
                        'requested sale support at',
                    );
                    return response()->json([
                        'success' => true,
                        'message' => 'Sale support request sent successfully',
                    ]);
                } else {
                    // Xử lý lỗi nếu phản hồi không thành công
                    return response()->json([
                        'success' => false,
                        'message' => 'Sale support request sent failed, API returned error: ' . $send_approval->body(),
                    ], 500);
                }
                
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể request support do ticket không phải ticket hóa đơn xuất sau và đang ở trạng thái "Rejected" !',
                ], 500);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to request sale support due to: ',
                'error' => $e->getMessage(), // Có thể bỏ ở môi trường production
            ], 500);
        }
    }



    
}
