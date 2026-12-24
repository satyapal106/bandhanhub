<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPayment extends Model
{
    protected $fillable = [
        'subscription_id', 'price_paid', 'amount_paise', 'currency', 'subtotal', 
        'discount', 'tax', 'grand_total', 'payment_gateway', 
        'payment_method', 'payment_mode', 'bank_name', 'bank_txn_id', 'payment_details',
        'transaction_id', 'webhook_event_id', 'invoice_number', 'paid_at'
    ];

    protected $casts = [
        'price_paid' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'paid_at' => 'datetime',
        'payment_details' => 'array',
    ];

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    public function getFormattedPaymentMethodAttribute(): string
    {
        if (!empty($this->payment_method)) {
            $text = $this->payment_method;
            if (!empty($this->bank_name)) {
                $text .= ' (' . $this->bank_name . ')';
            }
            return $text;
        }

        if (!empty($this->payment_gateway)) {
            return ucfirst($this->payment_gateway);
        }

        return 'Online Payment';
    }
}
