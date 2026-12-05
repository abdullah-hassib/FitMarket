<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class MembershipSubscription extends Model
{
    use HasUuids;

    protected $fillable = ['user_id', 'plan_id', 'price_cents', 'duration_months', 'status'];

    protected function casts(): array
    {
        return [
            'status' => MembershipStatus::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    public function statusAt(CarbonInterface $now): MembershipStatus
    {
        if ($this->status === MembershipStatus::Active && $this->ends_at?->lte($now)) {
            return MembershipStatus::Expired;
        }

        return $this->status;
    }

    public function canCancelAt(CarbonInterface $now): bool
    {
        return match ($this->statusAt($now)) {
            MembershipStatus::Pending => true,
            MembershipStatus::Active => $this->withinCancellationWindow($now),
            default => false,
        };
    }

    public function wasCancelledWithinWindow(): bool
    {
        return $this->status === MembershipStatus::Cancelled
            && $this->cancelled_at !== null
            && $this->withinCancellationWindow($this->cancelled_at);
    }

    private function withinCancellationWindow(CarbonInterface $at): bool
    {
        return $this->starts_at !== null && $at->gte($this->starts_at)
            && $at->lte($this->starts_at->addHours(168));
    }
}
