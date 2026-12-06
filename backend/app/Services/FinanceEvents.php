<?php
namespace App\Services;
use App\Models\BudgetEntry;
use App\Models\Department;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
// Trusted server-to-server/domain interface. Never accept these events from checkout browser data.
class FinanceEvents
{
  public function record(array $event): BudgetEntry
  {
    $v = Validator::make($event, [
      'source' => ['required', Rule::in(['order', 'membership', 'payroll'])],
      'sourceId' => ['required', 'string', 'max:120', 'regex:/^[a-zA-Z0-9_.:-]+$/'],
      'kind' => ['required', Rule::in(['payment', 'refund', 'payroll'])],
      'amount' => ['required', 'numeric', 'min:0.01', 'max:100000000', 'regex:/^\d+(\.\d{1,2})?$/'],
      'date' => ['required', 'date_format:Y-m-d'],
      'department' => ['sometimes', Rule::in(['Training', 'Shop', 'Events'])],
      'originalId' => ['required_if:kind,refund', 'nullable', 'string', 'max:120'],
    ])->validate();
    if (($v['source'] === 'payroll') !== ($v['kind'] === 'payroll')) {
      throw ValidationException::withMessages([
        'kind' =>
          'Payroll sources must post payroll expenses; payment/refund sources must be order or membership.',
      ]);
    }
    if ($v['source'] === 'payroll' && !isset($v['department'])) {
      throw ValidationException::withMessages([
        'department' => 'Payroll requires an explicit department.',
      ]);
    }
    $department = match ($v['source']) {
      'order' => 'Shop',
      'membership' => 'Training',
      'payroll' => $v['department'],
    };
    $cents = (int) round((float) $v['amount'] * 100);
    $canonical = [
      $v['source'],
      $v['sourceId'],
      $v['kind'],
      $cents,
      $v['date'],
      $department,
      $v['originalId'] ?? null,
    ];
    $hash = hash('sha256', json_encode($canonical));
    return DB::transaction(function () use ($v, $department, $cents, $hash) {
      // Lock one stable department row so concurrent retries/refunds serialize on MySQL.
      $d = Department::where('name', $department)->lockForUpdate()->firstOrFail();
      $existing = BudgetEntry::where('source', $v['source'])
        ->where('source_id', $v['sourceId'])
        ->first();
      if ($existing) {
        abort_unless(
          hash_equals($existing->payload_hash, $hash),
          409,
          'Source ID already recorded with a different payload.',
        );
        return $existing;
      }
      $original = null;
      if ($v['kind'] === 'refund') {
        $original = BudgetEntry::where('source', $v['source'])
          ->where('source_id', $v['originalId'])
          ->where('type', 'income')
          ->lockForUpdate()
          ->first();
        if (!$original) {
          throw ValidationException::withMessages([
            'originalId' => 'Refund requires an existing paid transaction.',
          ]);
        }
        if ($v['date'] < $original->date->format('Y-m-d')) {
          throw ValidationException::withMessages(['date' => 'Refund cannot precede the payment.']);
        }
        $refunded = (int) BudgetEntry::where('reverses_id', $original->id)->sum('amount_cents');
        if ($refunded + $cents > $original->amount_cents) {
          throw ValidationException::withMessages([
            'amount' => 'Refunds cannot exceed the original payment.',
          ]);
        }
      }
      return BudgetEntry::create([
        'department_id' => $d->id,
        'amount_cents' => $cents,
        'type' => $v['kind'] === 'payment' ? 'income' : 'expense',
        'category' => $v['kind'],
        'source' => $v['source'],
        'source_id' => $v['sourceId'],
        'payload_hash' => $hash,
        'reverses_id' => $original?->id,
        'date' => $v['date'],
        'description' => ucfirst($v['source']) . ' ' . $v['kind'],
      ]);
    }, 3);
  }
}
