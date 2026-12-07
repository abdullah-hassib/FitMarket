<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipPayment extends Model
{
    use HasUuids;

    protected $fillable = ['invoice_id', 'amount_cents', 'method'];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(MembershipInvoice::class);
    }
}
