<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentLog extends Model
{
    use HasFactory;

    protected $table = 'payment_logs';

    protected $fillable = [
        'user_id',
        'subscription_id',
        'gateway',
        'event',
        'status',
        'order_id',
        'transaction_id',
        'amount',
        'currency',
        'payment_method',
        'payment_mode',
        'bank_name',
        'bank_txn_id',
        'response_code',
        'error_message',
        'request_data',
        'response_data',
        'ip_address',
        'user_agent',
        'duration_ms',
    ];

    protected $casts = [
        'amount'        => 'decimal:2',
        'request_data'  => 'array',
        'response_data' => 'array',
        'duration_ms'   => 'integer',
        'created_at'    => 'datetime',
        'updated_at'    => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function scopeGateway($query, ?string $gateway)
    {
        if ($gateway && $gateway !== 'all') {
            return $query->where('gateway', $gateway);
        }
        return $query;
    }

    public function scopeStatus($query, ?string $status)
    {
        if ($status && $status !== 'all') {
            return $query->where('status', $status);
        }
        return $query;
    }

    public function scopeEvent($query, ?string $event)
    {
        if ($event && $event !== 'all') {
            return $query->where('event', $event);
        }
        return $query;
    }

    public function scopeSearch($query, ?string $term)
    {
        if (empty($term)) {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('order_id', 'like', "%{$term}%")
              ->orWhere('transaction_id', 'like', "%{$term}%")
              ->orWhere('bank_txn_id', 'like', "%{$term}%")
              ->orWhere('bank_name', 'like', "%{$term}%")
              ->orWhere('ip_address', 'like', "%{$term}%")
              ->orWhereHas('user', function ($uq) use ($term) {
                  $uq->where('name', 'like', "%{$term}%")
                     ->orWhere('email', 'like', "%{$term}%")
                     ->orWhere('phone', 'like', "%{$term}%");
              });
        });
    }

    /**
     * Get a color badge CSS class for this log status.
     */
    public function getStatusBadgeAttribute(): string
    {
        return match (strtolower($this->status)) {
            'success'  => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'pending'  => 'bg-amber-50 text-amber-700 border-amber-200',
            'failed'   => 'bg-rose-50 text-rose-700 border-rose-200',
            'critical' => 'bg-red-100 text-red-800 border-red-300 font-bold',
            'warning'  => 'bg-yellow-50 text-yellow-800 border-yellow-200',
            default    => 'bg-gray-100 text-gray-700 border-gray-200',
        };
    }
}

