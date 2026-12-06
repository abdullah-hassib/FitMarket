<?php

namespace App\Services;

use App\Models\MembershipPlan;
use App\Models\MembershipInvoice;
use App\Models\MembershipStatus;
use App\Models\MembershipSubscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class Memberships
{
    public function ownedBy(int $userId): Builder
    {
        return MembershipSubscription::query()->where('user_id', $userId);
    }

    public function request(User $actor, MembershipPlan $plan): MembershipSubscription
    {
        return DB::transaction(function () use ($actor, $plan): MembershipSubscription {
            // Lock an existing row even for a trainee who has no subscriptions yet.
            $owner = $this->lockOwner($actor->id);
            abort_unless($owner->role === 'trainee', 403, 'Only trainees can request memberships.');

            $existing = $this->ownedBy($owner->id)->where(function (Builder $query): void {
                $query->where('status', MembershipStatus::Pending)
                    ->orWhere(fn (Builder $active) => $active->where('status', MembershipStatus::Active)
                        ->where('ends_at', '>', now()));
            })->lockForUpdate()->first();
            abort_if($existing !== null, 409, 'You already have a pending or active membership.');

            return MembershipSubscription::create([
                'user_id' => $owner->id,
                'plan_id' => $plan->id,
                'price_cents' => $plan->price_cents,
                'duration_months' => $plan->duration_months,
                'status' => MembershipStatus::Pending,
            ]);
        }, 3);
    }

    public function cancel(User $actor, string $id): MembershipSubscription
    {
        return DB::transaction(function () use ($actor, $id): MembershipSubscription {
            $this->lockOwner($actor->id);
            $subscription = $this->ownedBy($actor->id)->lockForUpdate()->findOrFail($id);
            $now = now();
            abort_unless($subscription->canCancelAt($now), 409, 'This membership can no longer be cancelled.');

            $subscription->status = MembershipStatus::Cancelled;
            $subscription->cancelled_at = $now;
            $subscription->save();

            MembershipInvoice::where('subscription_id', $id)
                ->where('status', MembershipInvoice::UNPAID)
                ->update(['status' => MembershipInvoice::VOID]);

            return $subscription;
        }, 3);
    }

    /**
     * Internal payment integration. The caller must verify the invoice and
     * successful payment, then invoke this inside the payment transaction.
     */
    public function activateAfterPayment(int $ownerId, string $id): MembershipSubscription
    {
        return DB::transaction(function () use ($ownerId, $id): MembershipSubscription {
            $this->lockOwner($ownerId);
            $subscription = $this->ownedBy($ownerId)->lockForUpdate()->findOrFail($id);
            abort_unless($subscription->status === MembershipStatus::Pending, 409, 'Only pending memberships can be activated.');

            $start = now()->toImmutable();
            $subscription->status = MembershipStatus::Active;
            $subscription->starts_at = $start;
            $subscription->ends_at = $start->addMonthsNoOverflow($subscription->duration_months);
            $subscription->save();

            return $subscription;
        }, 3);
    }

    public function lockOwner(int $id): User
    {
        return User::query()->lockForUpdate()->findOrFail($id);
    }
}
