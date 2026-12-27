<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class HPS_PO_Model extends Model
{
    //
    use HasFactory;
    protected $table = 'hps_purchase_order';
    
    protected $fillable = [
        't1',
        'po_number',
        'total_money',
        'remained_money',
        'start_date',
        'end_date',
        'status'
    ];

    public function active_attachments()
    {
        return $this->hasMany(Attachments_Model::class, 'ticket_id', 'id')
            ->where(['type_of_ticket' => 15, 'status' => '1','comment_id' => null]); // Chỉ lấy những attachment có status = 1 (còn hiệu lực)
    }

    public function gett1DataAttribute()
    {
        return match($this->t1){
            "1" => [
                'text' => 'FPT',
                'color' => 'success'
            ],

            "2" => [
                'text' => 'DGW',
                'color' => 'danger'
            ],

            default => [
                'text' => 'Unknown',
                'color' => 'primary'
            ]
        };
    }
}
