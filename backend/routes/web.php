<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
// Small session bridge until Hassib's shared server auth is merged. No signup or role assignment endpoint.
Route::post('/api/session', function (Request $r) {
  $v = $r->validate([
    'username' => 'required|string|max:100',
    'password' => 'required|string|max:200',
  ]);
  if (!Auth::guard('web')->attempt($v)) {
    return response()->json(['message' => 'Invalid username or password.'], 401);
  }
  $r->session()->regenerate();
  return response()->json([
    'user' => Auth::guard('web')
      ->user()
      ->only(['id', 'name', 'role']),
  ]);
})->middleware('throttle:6,1');
Route::get(
  '/api/session',
  fn(Request $r) => response()->json([
    'user' => Auth::guard('web')
      ->user()
      ?->only(['id', 'name', 'role']),
  ]),
);
// Sanctum can become the default guard during API calls; logout belongs to the session guard.
Route::delete('/api/session', function (Request $r) {
  Auth::guard('web')->logout();
  $r->session()->invalidate();
  $r->session()->regenerateToken();
  return response()->json(['message' => 'Signed out.']);
});
