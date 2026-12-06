<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class FinanceAccess
{
  public function handle(Request $request, Closure $next)
  {
    abort_unless(
      in_array($request->user()?->role, ['admin', 'accountant'], true),
      403,
      'Accountant or admin access required.',
    );
    return $next($request);
  }
}
