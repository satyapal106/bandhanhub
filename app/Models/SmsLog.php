<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SmsLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id',
        'recipient',
        'sender',
        'message',
        'dlt_content_id',
        'status_code',
        'status',
        'description',
        'pdu',
        'delivered_at',
        'raw_response',
    ];

    protected $casts = [
        'raw_response' => 'array',
        'delivered_at' => 'datetime',
        'status_code'  => 'integer',
        'pdu'          => 'integer',
    ];
}
