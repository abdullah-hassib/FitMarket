<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\MembershipConfirmed;
use App\Models\MembershipInvoice;
use App\Models\MembershipPlan;
use App\Models\MembershipPayment;
use App\Models\MembershipRefund;
use App\Services\MembershipBilling;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MembershipBillingController extends Controller
{
    public function __construct(private readonly MembershipBilling $billing)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $rows = $this->invoices($request)->latest()->orderByDesc('id')->get()->map($this->invoice(...));

        return $this->respond($rows);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return $this->respond($this->invoice($this->invoices($request)->findOrFail($id)));
    }

    public function store(Request $request): JsonResponse
    {
        $this->onlyFields($request, ['subscriptionId']);
        $data = $request->validate(['subscriptionId' => ['required', 'uuid']]);
        $invoice = $this->billing->issue($request->user()->id, $data['subscriptionId']);

        return $this->respond($this->invoice($invoice), $invoice->wasRecentlyCreated ? 201 : 200);
    }

    public function pay(Request $request, string $id): JsonResponse
    {
        $this->onlyFields($request, ['method']);
        $data = $request->validate(['method' => ['required', 'string', Rule::in(MembershipBilling::METHODS)]]);
        $payment = $this->billing->pay($request->user()->id, $id, $data['method']);

        // Only a newly committed, successful payment triggers confirmation.
        // This runs after the finance + membership transaction has completed.
        if ($payment->wasRecentlyCreated) {
            try {
                $subscription = $payment->invoice->subscription;
                $plan = MembershipPlan::findOrFail($subscription->plan_id);

                Mail::to($request->user()->email)->send(new MembershipConfirmed(
                    $request->user()->name,
                    $plan->name,
                    $subscription->duration_months,
                    $payment->amount_cents,
                ));
            } catch (Throwable $exception) {
                // An email transport issue must never undo or obscure a paid invoice.
                // Do not log a recipient email, message body, or transport credentials.
                Log::warning('Membership confirmation email could not be sent.', [
                    'invoice_id' => $id,
                    'exception_type' => get_class($exception),
                ]);
            }
        }

        return $this->respond($this->payment($payment), $payment->wasRecentlyCreated ? 201 : 200);
    }

    public function refund(Request $request, string $id): JsonResponse
    {
        $this->onlyFields($request, []);
        $refund = $this->billing->refund($request->user()->id, $id);

        return $this->respond($this->refundRecord($refund), 201);
    }

    public function payments(Request $request): JsonResponse
    {
        $rows = MembershipPayment::whereIn('invoice_id', $this->billing->ownedBy($request->user()->id)->select('id'))
            ->latest()->orderByDesc('id')->get()->map($this->payment(...));

        return $this->respond($rows);
    }

    public function refunds(Request $request): JsonResponse
    {
        $payments = MembershipPayment::whereIn('invoice_id', $this->billing->ownedBy($request->user()->id)->select('id'));
        $rows = MembershipRefund::whereIn('payment_id', $payments->select('id'))->with('payment')
            ->latest()->orderByDesc('id')->get()->map($this->refundRecord(...));

        return $this->respond($rows);
    }

    private function invoices(Request $request): Builder
    {
        return $this->billing->ownedBy($request->user()->id)->with(['subscription', 'payment']);
    }

    private function onlyFields(Request $request, array $allowed): void
    {
        if (array_diff(array_keys($request->all()), $allowed)) {
            throw ValidationException::withMessages(['request' => 'Unsupported request fields.']);
        }
    }

    private function invoice(MembershipInvoice $invoice): array
    {
        return [
            'id' => $invoice->id,
            'subscriptionId' => $invoice->subscription_id,
            'planId' => $invoice->subscription->plan_id,
            'amountCents' => $invoice->amount_cents,
            'status' => $invoice->status,
            'issuedAt' => $invoice->created_at->toISOString(),
            'canRefund' => $invoice->canRefund(),
        ];
    }

    private function payment(MembershipPayment $payment): array
    {
        return [
            'id' => $payment->id,
            'invoiceId' => $payment->invoice_id,
            'amountCents' => $payment->amount_cents,
            'method' => $payment->method,
            'paidAt' => $payment->created_at->toISOString(),
        ];
    }

    private function refundRecord(MembershipRefund $refund): array
    {
        return [
            'id' => $refund->id,
            'paymentId' => $refund->payment_id,
            'invoiceId' => $refund->payment->invoice_id,
            'amountCents' => $refund->amount_cents,
            'refundedAt' => $refund->created_at->toISOString(),
        ];
    }

    private function respond(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $data], $status)->header('Cache-Control', 'private, no-store');
    }
}
