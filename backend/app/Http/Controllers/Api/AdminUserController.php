<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Administrator access required.');
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);
        $users = User::query()->orderBy('id')->get(['id', 'username', 'name', 'email', 'role', 'created_at']);

        return response()->json(['data' => $users])->header('Cache-Control', 'private, no-store');
    }

    public function updateRole(Request $request, User $user): JsonResponse
    {
        $this->authorizeAdmin($request);
        $data = $request->validate(['role' => ['required', Rule::in(['admin', 'accountant', 'trainee'])]]);
        abort_if(array_diff(array_keys($request->all()), ['role']), 422, 'Only role changes are allowed.');

        return DB::transaction(function () use ($request, $user, $data): JsonResponse {
            // Serialize all admin changes against a stable row to avoid two administrators
            // simultaneously removing each other's administrator access.
            User::query()->orderBy('id')->lockForUpdate()->get(['id']);
            $target = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_if($target->id === $request->user()->id && $target->role !== $data['role'], 409,
                'You cannot change your own administrator role.');
            if ($target->role === 'admin' && $data['role'] !== 'admin') {
                abort_if(User::query()->where('role', 'admin')->count() <= 1, 409,
                    'At least one administrator must remain.');
            }
            $target->role = $data['role'];
            $target->save();

            return response()->json(['data' => $target->only(['id', 'username', 'name', 'email', 'role'])])
                ->header('Cache-Control', 'private, no-store');
        }, 3);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->authorizeAdmin($request);

        return DB::transaction(function () use ($request, $user): JsonResponse {
            User::query()->orderBy('id')->lockForUpdate()->get(['id']);
            $target = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_if($target->id === $request->user()->id, 409, 'You cannot delete your own account.');
            if ($target->role === 'admin') {
                abort_if(User::query()->where('role', 'admin')->count() <= 1, 409,
                    'At least one administrator must remain.');
            }

            // Preserve transaction and payment history. These records use restrictive
            // foreign keys; return an explicit conflict rather than deleting records.
            $hasHistory = DB::table('membership_subscriptions')->where('user_id', $target->id)->exists()
                || DB::table('shop_orders')->where('user_id', $target->id)->exists();
            abort_if($hasHistory, 409,
                'This account has membership or order history and cannot be deleted.');

            $target->delete();
            return response()->json(['message' => 'Account deleted.'])
                ->header('Cache-Control', 'private, no-store');
        }, 3);
    }
}
