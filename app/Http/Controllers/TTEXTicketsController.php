<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\TTEX_Tickets_Model;
use Illuminate\Http\Request;
use App\Models\Attachments_Model;
use App\Models\Comments_Model;
use App\Models\User;
use App\Services\tracking_info_service;

class TTEXTicketsController extends Controller
{
    //
    public function index(){ 
        $tickets = TTEX_Tickets_Model::query()->orderByDesc('created_at')->paginate(10);

        if (auth()->user()->hasRole('ROLE_SUPER_ADMIN') || auth()->user()->hasRole('ROLE_TTEX_TICKET_ADMIN')) {
            
            $tickets_good_part_pending = TTEX_Tickets_Model::where([
                ['status', '1'],
                ['part_status', '1'],
            ])
            ->get();

            $tickets_booked_today = TTEX_Tickets_Model::where('booking_date', now('UTC')->toDateString())->paginate(10);
            // $tickets_def_part_pending = TTEX_Tickets_Model::where('status', '1')
            // ->whereIn('part_status', ['2', '3'])
            // ->orderBy('part_return_deadline', 'asc')
            // ->paginate(10)
            // ->groupBy(function ($ticket) {
            //     return \Carbon\Carbon::parse($ticket->part_return_deadline)
            //         ->format('Y-m-d');
            // });

            $tickets_def_part_pending = TTEX_Tickets_Model::where('status', '1')
                ->whereIn('part_status', ['2', '3'])
                ->orderBy('part_return_deadline', 'asc')
                ->paginate(10);

            // Nhóm dữ liệu và cập nhật lại tập hợp items bên trong Paginator
            $tickets_def_part_pending->setCollection(
                $tickets_def_part_pending->getCollection()->groupBy(function ($ticket) {
                    return \Carbon\Carbon::parse($ticket->part_return_deadline)->format('Y-m-d');
                })
            );
            return view('ttex-tickets-menu', compact('tickets', 'tickets_booked_today', 'tickets_good_part_pending', 'tickets_def_part_pending'));
        } 
        else {
            
            $tickets_good_part_pending = TTEX_Tickets_Model::where([
                ['status', '1'],
                ['part_status', '1'],
                ['user_id', auth()->id()]
            ])->get();

            $tickets_booked_today = TTEX_Tickets_Model::where([
                ['booking_date', now('UTC')->toDateString()],
                ['user_id', auth()->id()],
            ])->paginate(10);

            $tickets_def_part_pending = TTEX_Tickets_Model::where([
                ['status', '1'],
                ['user_id', auth()->id()]
            ])
            ->whereIn('part_status', ['2', '3'])
            ->orderBy('part_return_deadline', 'asc')
            ->paginate(10);

            $tickets_def_part_pending->setCollection(
                $tickets_def_part_pending->getCollection()->groupBy(function ($ticket) {
                    return \Carbon\Carbon::parse($ticket->part_return_deadline)->format('Y-m-d');
                })
            );

            return view('ttex-tickets-menu', compact('tickets', 'tickets_booked_today', 'tickets_good_part_pending', 'tickets_def_part_pending'));

        }
        
    }

    public function Filter_Tickets_Booked_Today_Table(Request $request)
    {
        if (auth()->user()->hasRole('ROLE_SUPER_ADMIN') || auth()->user()->hasRole('ROLE_TTEX_TICKET_ADMIN')) {
            $query = TTEX_Tickets_Model::with('user_owner')->where('booking_date', now('UTC')->toDateString());
        } else {
            $query = TTEX_Tickets_Model::with('user_owner')
                ->where('user_id', auth()->id())
                ->where('booking_date', now('UTC')->toDateString());
        }

        
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('ttex_bill', 'like', "%{$search}%")
                    ->orWhere('shipment_description', 'like', "%{$search}%")
                    ->orWhere('sender_info', 'like', "%{$search}%")
                    ->orWhere('receiver_info', 'like', "%{$search}%")
                    ;
                    
            });
        }


        if ($request->filled('part_status')) {
            $query->where('part_status', $request->part_status);
        }


        $tickets_booked_today = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // AJAX Search
        if ($request->ajax()) {
            return view('tables.ttex-tickets-booked-today', compact('tickets_booked_today'))->render();
        }

    }

    public function Filter_All_Tickets_Table(Request $request)
    {
        
        $query = TTEX_Tickets_Model::with('user_owner');

        
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->orWhereHas('user_owner', function ($user) use ($search) {
                    $user->where('fullname', 'like', "%{$search}%");
                })
                    ->orwhere('ttex_bill', 'like', "%{$search}%")
                    ->orWhere('shipment_description', 'like', "%{$search}%")
                    ->orWhere('sender_info', 'like', "%{$search}%")
                    ->orWhere('receiver_info', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%");
            });
        }

        // Status Filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('part_status')) {
            $query->where('part_status', $request->part_status);
        }


        $tickets = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // AJAX Search
        if ($request->ajax()) {
            return view('tables.ttex-all-tickets-table', compact('tickets'))->render();
        }

    }

    public function Filter_Def_Part_Tickets_Table(Request $request) {
        
        $query = TTEX_Tickets_Model::with('user_owner')
            ->where('status', '1')
            ->whereIn('part_status', ['2', '3']);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('ttex_bill', 'like', "%{$search}%")
                    ->orWhere('shipment_description', 'like', "%{$search}%")
                    ->orWhere('sender_info', 'like', "%{$search}%")
                    ->orWhere('receiver_info', 'like', "%{$search}%");
            });
        }

        if ($request->filled('part_status')) {
            $query->whereIn('part_status', (array)$request->part_status);
        }

        $tickets_def_part_pending = $query
            ->orderBy('part_return_deadline', 'asc')
            ->paginate(10)
            ->withQueryString();

        // Nhóm dữ liệu và cập nhật lại tập hợp items bên trong Paginator
        $tickets_def_part_pending->setCollection(
            $tickets_def_part_pending->getCollection()->groupBy(function ($ticket) {
                return \Carbon\Carbon::parse($ticket->part_return_deadline)->format('Y-m-d');
            })
        );

        // AJAX Search
        if ($request->ajax()) {
            return view('tables.ttex-def-part-tickets-table', compact('tickets_def_part_pending'))->render();
        }
    }

    public function Create_TTEX_Ticket(Request $request){
        try {
            $ticket_info_input = $request->validate([
                'category' => 'required',
                'shipment_type' => 'required',
                'part_status' => 'required',
                'part_return_deadline' => 'required_if:part_status,2,3',
                'sender_info' => 'required',
                'receiver_info' => 'required',
                'shipment_description' => 'required',
                'note' => 'nullable',
                'part_returned_check' => 'required',
                'attachments.*' => 'file|max:20480|mimes:jpg,png,pdf,jpeg,xlsx'
            ]);
            
            $ticket_info_input['user_id'] = auth()->id();
            $ticket_info_input['status'] = '1';
            $ticket_info_input['sender_info'] = strip_tags($ticket_info_input['sender_info']);
            $ticket_info_input['receiver_info'] = strip_tags($ticket_info_input['receiver_info']);
            $ticket_info_input['shipment_description'] = strip_tags($ticket_info_input['shipment_description']);
            $ticket_info_input['note'] = strip_tags($ticket_info_input['note']);
            if($ticket_info_input['part_status'] == '2' || $ticket_info_input['part_status'] == '3' ){
                $ticket_info_input['part_return_deadline'] = strip_tags($ticket_info_input['part_return_deadline']);
            } else {
                $ticket_info_input['part_return_deadline'] = null;
            }


            
            $ticket = TTEX_Tickets_Model::create($ticket_info_input); 
            if ($request->hasFile('attachments')) { 

                    foreach ($request->file('attachments') as $file) { 
                        $originalName = $file->getClientOriginalName();
                        $folderPath = '2/'.$ticket->id;
                        $filePath = $file->storeAs($folderPath, $originalName, 'attachments'); 
                        
                        Attachments_Model::create([
                            'type_of_ticket' => 2, 
                            'ticket_id' => $ticket->id,
                            'file_path' => $filePath,   
                            'name' => $originalName,
                        ]);
                    }
                    
                }

            tracking_info_service::add(
                $ticket->id, 
                auth()->id(), 
                2,
                'created ticket at'
            );

            if ($ticket_info_input['part_returned_check'] == '1') {
                $temp = $ticket_info_input['sender_info'];
                $ticket_info_input['sender_info'] = $ticket_info_input['receiver_info'];
                $ticket_info_input['receiver_info'] = $temp;
                $ticket_info_input['part_return_deadline'] = now('UTC')->addDays(10)->toDateString();
                $ticket_info_input['part_status'] = '2';
                $ticket_def = TTEX_Tickets_Model::create($ticket_info_input);

                if ($request->hasFile('attachments')) { //Kiểm tra xem có file nào được upload lên không

                    foreach ($request->file('attachments') as $file) { //Duyệt qua từng file được upload lên
                        $originalName = $file->getClientOriginalName();
                        $folderPath = '2/'.$ticket->id;
                        $filePath = $file->storeAs($folderPath, $originalName, 'attachments'); // Lưu file vào thư mục '/'
                        
                        Attachments_Model::create([
                            'type_of_ticket' => 2, // Giả sử 1 là mã cho software ticket
                            'ticket_id' => $ticket_def->id,
                            'file_path' => $filePath,   
                            'name' => $originalName,// Lưu tên gốc của file vào cơ sở dữ liệu
                        ]);
                    }
                    
                }

                tracking_info_service::add(
                    $ticket_def->id, 
                    auth()->id(), 
                    2,
                    'created ticket at'
                );

                return response()->json([
                    'success' => true,
                    'message' => 'Ticket điều tin good và thu hồi def tạo thành công !',
                ]);
            } else {
                return response()->json([
                    'success' => true,
                    'message' => 'Ticket điều tin tạo thành công !',
                ]);
            }
                

                

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create ticket due to ' .$e->getMessage(),
            ], 500);
        }
        


        
    }

    public function Show_TTEX_Ticket_Details ($id){
        $ticket = TTEX_Tickets_Model::with(['user_owner', 'active_attachments','ticket_tracking_info','ticket_comments.attachments', 'ticket_comments.user'])->findOrFail($id);
        return view('ttex-ticket-menu-details', compact('ticket'));
    }

    public function Add_Comment_TTEX_Ticket(Request $request, $id){
        $comment_info_input = $request->validate([
            'comment' => 'required_without_all:attachments|string|nullable',
            'attachments' => 'required_without_all:comment|array|nullable',
            'attachments.*' => 'file|max:20480|mimes:jpg,jpeg,png,pdf,xlsx,docx',
        ]);

        $comment_info_input['comment'] = strip_tags($comment_info_input['comment']);
        $comment_info_input['ticket_id'] = $id;
        $comment_info_input['type_of_ticket'] = 2;
        $comment_info_input['user_id'] = auth()->id();
        
        
        $comment = Comments_Model::create($comment_info_input);
        

        if($request->hasFile('attachments'))
        {
            foreach($request->file('attachments') as $file)
            {
                $originalName = $file->getClientOriginalName();
                $folderPath = '2/'.$id;
                $filePath = $file->storeAs($folderPath, $originalName, 'attachments'); // Lưu file vào thư mục 'attachments' đã được cấu hình trong config/filesystems.php, với đường dẫn là 'attachments/1/{ticket_id}/{original_file_name}'
                
                Attachments_Model::create([
                    'type_of_ticket' => 2,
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

    public function Edit_TTEX_Ticket(Request $request, $id){
        $ticket = TTEX_Tickets_Model::with('user_owner')->findOrFail($id);
        try {
            if ($ticket->status != '1' && (auth()->user()->hasRole('ROLE_TTEX_TICKET_USER'))) {
                return response()->json([
                'success' => false,
                'message' => 'Chỉ có ticket đang ở trạng thái "Open - Chưa điều tin" mới được phép edit !',
            ], 400);
            }
            else  {
                $validate_data = $request->validate([
                    'ttex_bill' => 'nullable',
                    'category' => 'required',
                    'shipment_type' => 'required',
                    'part_status'=> 'required',
                    'status'=> 'nullable',
                    'part_return_deadline'=> 'nullable',
                    'sender_info' => 'required',
                    'receiver_info' => 'required',
                    'shipment_description' => 'required',
                    'note' => 'nullable',
                    'booking_date' => 'nullable',
                    'attachments.*' => 'file|max:20480|mimes:jpg,png,jpeg'
            ]);
                $validate_data['ttex_bill'] = strip_tags($validate_data['ttex_bill']);
                $validate_data['category'] = strip_tags($validate_data['category']);
                $validate_data['shipment_type'] = strip_tags($validate_data['shipment_type']);
                $validate_data['part_status'] = strip_tags($validate_data['part_status']);
                if (empty($ticket_info_input['part_return_deadline'])) {
                    $ticket_info_input['part_return_deadline'] = null;
                }
                $validate_data['sender_info'] = strip_tags($validate_data['sender_info']);
                $validate_data['receiver_info'] = strip_tags($validate_data['receiver_info']);
                $validate_data['shipment_description'] = strip_tags($validate_data['shipment_description']);
                $validate_data['note'] = strip_tags($validate_data['note']);

                $ticket->ttex_bill = $validate_data['ttex_bill'];
                $ticket->category = $validate_data['category'];
                $ticket->shipment_type = $validate_data['shipment_type'];
                $ticket->part_status = $validate_data['part_status'];

                $ticket->part_return_deadline = $validate_data['part_return_deadline'];
                $ticket->sender_info = $validate_data['sender_info'];
                $ticket->receiver_info = $validate_data['receiver_info'];
                $ticket->shipment_description = $validate_data['shipment_description'];
                $ticket->note = $validate_data['note'];
                if ($request->has('booking_date')) {
                    $ticket->booking_date = $request->booking_date;
                }
                if ($request->has('status')) {
                    $ticket->status = $request->status;
                }


                tracking_info_service::add(
                    $ticket->id, 
                    auth()->id(), 
                    2,
                    'edited ticket at'
                );

                $ticket->save();

                if ($request->hasFile('attachments')) { //Kiểm tra xem có file nào được upload lên không

                    foreach ($request->file('attachments') as $file) { //Duyệt qua từng file được upload lên
                        $originalName = $file->getClientOriginalName();
                        $folderPath = '2/'.$id;
                        $filePath = $file->storeAs($folderPath, $originalName, 'attachments'); // Lưu file vào thư mục 'attachments' đã được cấu hình trong config/filesystems.php, với đường dẫn là 'attachments/1/{ticket_id}/{original_file_name}'
                        
                        Attachments_Model::create([
                            'type_of_ticket' => 2, // Giả sử 1 là mã cho software ticket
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

    public function Close_TTEX_Ticket(Request $request, $id){
        $ticket = TTEX_Tickets_Model::with('user_owner')->findOrFail($id);
        try {
            if ($ticket->status == '1') {
                $ticket_info_input = $request->validate([
                    'status' => 'required',
                    'booking_date' => 'nullable',
                    'ttex_bill' => 'nullable',
                    'comment' => 'nullable'
                ]);

                $ticket_info_input['ttex_bill'] = strip_tags($ticket_info_input['ttex_bill']);
                $ticket_info_input['comment'] = strip_tags($ticket_info_input['comment']);
                
                
                $ticket->status = $ticket_info_input['status'];
                $ticket->ttex_bill = $ticket_info_input['ttex_bill'];
                

                switch ($ticket_info_input['status']) {
                    case '2':
                        $action = 'completed booking ticket at';
                        $ticket->booking_date = $ticket_info_input['booking_date'];
                        $ticket->save();
                        $status = 'Completed';
                        break;
                    case '3':
                        $action = 'rejected ticket at';
                        $ticket->booking_date = null;
                        $ticket->save();
                        $status = 'Rejected';
                        break;
                    default:
                        $action = 'updated ticket status to ' . $ticket_info_input['status'] . ' at';
                }
                tracking_info_service::add(
                    $ticket->id,
                    auth()->id(),
                    2, //1 là mã cho software ticket
                    $action,
                );

                return response()->json([
                    'success' => true,
                    'message' => 'Ticket closed successfully ',
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể đóng ticket do ticket không ở trạng thái Open ',
                ], 500);
            }

           
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to close ticket due to ' .$e->getMessage(),
            ], 500);
        } 
        
    }

    public function Power_Automate_Good_Part_Booking (Request $request) {
        
        if ($request->header('api-key') !== config('services.api_service.power_automate_api_key')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access. Invalid API key.',
            ], 401);
        } else {
                $tickets_good_part_pending = TTEX_Tickets_Model::with('user_owner')
                    ->where([
                        ['part_status', '1'],
                        ['booking_date', today()]
                    ])
                    ->get();

                foreach ($tickets_good_part_pending as $ticket) {
                    $ticket->category = match ($ticket->category) {
                        '1' => 'ASRC',
                        '2' => 'HPS',
                        '3' => 'Onsite Geox',
                        '4' => 'Part NBD',
                        '5' => 'Others',
                        '6' => 'Văn phòng phẩm/tài liệu',
                        default => 'Unknown',
                    };
                    $ticket->shipment_type = match ($ticket->shipment_type) {
                        '1' => 'Tài liệu',
                        '2' => 'Thiết bị điện/điện tử',
                        '3' => 'Văn phòng phẩm',
                        default => 'Unknown',

                    };

                    $ticket->part_status = match ($ticket->part_status) {
                        '1' => 'Good part',
                        '2' => 'Def part',
                        '3' => 'Good part - Unused',
                        default => 'Unknown',

                    };
                };
                $email_list = $tickets_good_part_pending->pluck('user_owner.email')->toArray();//
                $email_list = array_unique($email_list);
                $email_list = implode(';', $email_list);
            if (count($tickets_good_part_pending) > 0){
                return response()->json([
                    'success' => true,
                    'tickets_good_part_pending' => $tickets_good_part_pending,
                    'email_list' => $email_list,
                ]);
            }
        }
        
    }

    public function Power_Automate_Def_Part_Booking (Request $request) {
        
        if ($request->header('api-key') !== config('services.api_service.power_automate_api_key')) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access. Invalid API key.',
            ], 401);
        } else {
                $tickets_def_part_pending = TTEX_Tickets_Model::with('user_owner')
                ->whereIn('part_status', ['2', '3'])
                ->where('booking_date', today())
                ->get();

                foreach ($tickets_def_part_pending as $ticket) {
                    $ticket->category = match ($ticket->category) {
                        '1' => 'ASRC',
                        '2' => 'HPS',
                        '3' => 'Onsite Geox',
                        '4' => 'Part NBD',
                        '5' => 'Others',
                        '6' => 'Văn phòng phẩm/tài liệu',
                        default => 'Unknown',
                    };
                    $ticket->shipment_type = match ($ticket->shipment_type) {
                        '1' => 'Tài liệu',
                        '2' => 'Thiết bị điện/điện tử',
                        '3' => 'Văn phòng phẩm',
                        default => 'Unknown',

                    };

                    $ticket->part_status = match ($ticket->part_status) {
                        '1' => 'Good part',
                        '2' => 'Def part',
                        '3' => 'Good part - Unused',
                        default => 'Unknown',

                    };
                };
                $email_list = $tickets_def_part_pending->pluck('user_owner.email')->toArray();//
                $email_list = array_unique($email_list);
                $email_list = implode(';', $email_list);
            if (count($tickets_def_part_pending) > 0){
                return response()->json([
                    'success' => true,
                    'tickets_def_part_pending' => $tickets_def_part_pending,
                    'email_list' => $email_list,
                ]);
            }
        }
        
    }

    public function Booking_Def_Part(Request $request) {
        try {
            
            if ($request->has('booking_def') && is_array($request->input('booking_def'))) {
                $def_part_tickets = TTEX_Tickets_Model::whereIn('id', $request->input('booking_def'))->get();
                TTEX_Tickets_Model::whereIn('id', $request->input('booking_def'))->update([
                    'booking_date' => today(),
                    'status' => '2',
                ]);
                foreach ($def_part_tickets as $ticket) {
                    tracking_info_service::add(
                        $ticket->id,
                        auth()->id(),
                        2, // 1 là mã cho software ticket, 2 là mã cho def part ticket
                        'completed booking ticket at'
                    );
                }
                return response()->json([
                    'success' => true,
                    'message' => 'Selected tickets booked successfully.',
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'No tickets selected for booking.',
                ], 400);
            }

            
                
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to book tickets due to: ' . $e->getMessage(),
            ], 500);
        }
    }

    
}
