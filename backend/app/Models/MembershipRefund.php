<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipRefund extends Model
{
    use HasUuids;

    protected $fillable = ['payment_id', 'amount_cents'];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(MembershipPayment::class);
    }
}
