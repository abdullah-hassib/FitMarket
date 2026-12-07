<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'alpha_dash:ascii', 'max:100', 'unique:users,username'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            // Limit bytes for bcrypt and reject null bytes before hashing.
            'password' => ['required', 'string', 'min:12', 'regex:/\A[^\x00]{1,72}\z/'],
        ]);

        try {
            $user = User::create([...$data, 'role' => 'trainee']);
        } catch (UniqueConstraintViolationException) {
            // The database also protects against concurrent requests passing validation.
            throw ValidationException::withMessages(['username' => 'The username or email is already in use.']);
        }

        return $this->userResponse($user, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $guard = Auth::guard('web');
        if (!$guard->attempt($credentials)) {
            return response()->json(['message' => 'Invalid username or password.'], 401);
        }

        $request->session()->regenerate(true);

        return $this->userResponse($guard->user());
    }

    public function show(Request $request): JsonResponse
    {
        $response = $this->userResponse(Auth::guard('web')->user());
        if (!in_array($request->cookie('fitmarket_compact_view'), ['0', '1'], true)) {
            $response->withCookie(\Symfony\Component\HttpFoundation\Cookie::create('fitmarket_compact_view', '0')
                ->withExpires(now()->addDays(30))->withSecure($request->isSecure() || config('session.secure'))
                ->withHttpOnly(false)->withSameSite('lax'));
        }

        return $response;
    }

    public function destroy(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Signed out.']);
    }

    private function userResponse(?User $user, int $status = 200): JsonResponse
    {
        return response()->json(['user' => $user?->only(['id', 'username', 'name', 'email', 'role'])], $status)
            ->header('Cache-Control', 'no-store, private');
    }
}
