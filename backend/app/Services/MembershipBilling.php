<?php

namespace App\Services;

use App\Models\MembershipInvoice;
use App\Models\MembershipPayment;
use App\Models\MembershipRefund;
use App\Models\MembershipStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class MembershipBilling
{
    public const METHODS = ['test-visa', 'test-mastercard', 'test-decline'];

    public function __construct(
        private readonly Memberships $memberships,
        private readonly FinanceEvents $finance,
    ) {
    }

    public function ownedBy(int $ownerId): Builder
    {
        return MembershipInvoice::where('user_id', $ownerId);
    }

    public function issue(int $ownerId, string $subscriptionId): MembershipInvoice
    {
        return DB::transaction(function () use ($ownerId, $subscriptionId): MembershipInvoice {
            $this->memberships->lockOwner($ownerId);
            $subscription = $this->memberships->ownedBy($ownerId)->lockForUpdate()->findOrFail($subscriptionId);
            $existing = $this->ownedBy($ownerId)->where('subscription_id', $subscriptionId)->lockForUpdate()->first();
            if ($existing !== null) {
                return $existing;
            }

            abort_unless($subscription->status === MembershipStatus::Pending, 409, 'Only pending memberships can be invoiced.');

            return MembershipInvoice::create([
                'user_id' => $ownerId,
                'subscription_id' => $subscriptionId,
                'amount_cents' => $subscription->price_cents,
                'status' => MembershipInvoice::UNPAID,
            ]);
        }, 3);
    }

    public function pay(int $ownerId, string $invoiceId, string $method): MembershipPayment
    {
        abort_unless(in_array($method, self::METHODS, true), 422, 'Unsupported simulated payment method.');

        return DB::transaction(function () use ($ownerId, $invoiceId, $method): MembershipPayment {
            $this->memberships->lockOwner($ownerId);
            $invoice = $this->ownedBy($ownerId)->lockForUpdate()->findOrFail($invoiceId);

            if ($invoice->status === MembershipInvoice::PAID) {
                return $invoice->payment()->firstOrFail();
            }

            $subscription = $this->memberships->ownedBy($ownerId)->lockForUpdate()->findOrFail($invoice->subscription_id);
            abort_unless(
                $invoice->status === MembershipInvoice::UNPAID && $subscription->status === MembershipStatus::Pending,
                409,
                'Only unpaid invoices for pending memberships can be paid.',
            );
            abort_if($method === 'test-decline', 422, 'The simulated payment was declined.');

            $payment = $invoice->payment()->create([
                'amount_cents' => $invoice->amount_cents,
                'method' => $method,
            ]);
            $invoice->update(['status' => MembershipInvoice::PAID]);
            $this->memberships->activateAfterPayment($ownerId, $subscription->id);
            $this->postFinance('payment', $invoice->id, $payment->amount_cents, $payment->created_at->toDateString());

            return $payment;
        }, 3);
    }

    public function refund(int $ownerId, string $invoiceId): MembershipRefund
    {
        return DB::transaction(function () use ($ownerId, $invoiceId): MembershipRefund {
            $this->memberships->lockOwner($ownerId);
            $invoice = $this->ownedBy($ownerId)->lockForUpdate()->findOrFail($invoiceId);
            abort_unless($invoice->canRefund(), 409, 'This invoice is not eligible for a refund.');

            $payment = $invoice->payment;
            $refund = MembershipRefund::create([
                'payment_id' => $payment->id,
                'amount_cents' => $payment->amount_cents,
            ]);
            $invoice->update(['status' => MembershipInvoice::REFUNDED]);
            $this->postFinance('refund', $refund->id, $refund->amount_cents, $refund->created_at->toDateString(), $invoice->id);

            return $refund->setRelation('payment', $payment);
        }, 3);
    }

    private function postFinance(string $kind, string $id, int $cents, string $date, ?string $originalId = null): void
    {
        $this->finance->record([
            'source' => 'membership',
            'sourceId' => $id,
            'kind' => $kind,
            'amount' => sprintf('%d.%02d', intdiv($cents, 100), $cents % 100),
            'date' => $date,
            'department' => 'Training',
            'originalId' => $originalId,
        ]);
    }
}
