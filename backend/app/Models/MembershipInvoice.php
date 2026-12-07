<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MembershipInvoice extends Model
{
    use HasUuids;

    public const UNPAID = 'unpaid';
    public const PAID = 'paid';
    public const VOID = 'void';
    public const REFUNDED = 'refunded';

    protected $fillable = ['subscription_id', 'user_id', 'amount_cents', 'status'];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(MembershipSubscription::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(MembershipPayment::class, 'invoice_id');
    }

    public function canRefund(): bool
    {
        return $this->status === self::PAID
            && $this->payment !== null
            && $this->subscription->wasCancelledWithinWindow();
    }
}
