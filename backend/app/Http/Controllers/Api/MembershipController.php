<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MembershipPlan;
use App\Models\MembershipSubscription;
use App\Services\Memberships;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MembershipController extends Controller
{
    public function __construct(private readonly Memberships $memberships)
    {
    }

    public function plans(): JsonResponse
    {
        $plans = MembershipPlan::orderBy('duration_months')->get()->map(fn (MembershipPlan $plan) => [
            'id' => $plan->id,
            'name' => $plan->name,
            'priceEGP' => $plan->price_cents / 100,
            'durationMonths' => $plan->duration_months,
            'benefits' => $plan->benefits,
        ]);

        return response()->json(['data' => $plans]);
    }

    public function index(Request $request): JsonResponse
    {
        $subscriptions = $this->memberships->ownedBy($request->user()->id)
            ->latest()->orderByDesc('id')->get()->map($this->serialize(...));

        return response()->json(['data' => $subscriptions])->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $subscription = $this->memberships->ownedBy($request->user()->id)->findOrFail($id);

        return $this->respond($subscription);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'trainee', 403, 'Only trainees can request memberships.');
        $data = $request->validate([
            'planId' => ['required', 'string', 'max:32', 'exists:membership_plans,id'],
            'userId' => ['prohibited'],
            'status' => ['prohibited'],
        ]);
        $plan = MembershipPlan::findOrFail($data['planId']);
        $subscription = $this->memberships->request($request->user(), $plan);

        return $this->respond($subscription, 201);
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        return $this->respond($this->memberships->cancel($request->user(), $id));
    }

    private function respond(MembershipSubscription $subscription, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $this->serialize($subscription)], $status)
            ->header('Cache-Control', 'private, no-store');
    }

    private function serialize(MembershipSubscription $subscription): array
    {
        $now = now();

        return [
            'id' => $subscription->id,
            'planId' => $subscription->plan_id,
            'priceEGP' => $subscription->price_cents / 100,
            'durationMonths' => $subscription->duration_months,
            'status' => $subscription->statusAt($now)->value,
            'canCancel' => $subscription->canCancelAt($now),
            'createdAt' => $subscription->created_at->toISOString(),
            'startDate' => $subscription->starts_at?->toISOString(),
            'endDate' => $subscription->ends_at?->toISOString(),
            'cancelledAt' => $subscription->cancelled_at?->toISOString(),
        ];
    }
}
