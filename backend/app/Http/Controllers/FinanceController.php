<?php
namespace App\Http\Controllers;
use App\Models\BudgetEntry;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class FinanceController
{
  private function filters(Request $r): array
  {
    $toRules = ['sometimes', 'date_format:Y-m-d'];
    if ($r->filled('from')) {
      $toRules[] = 'after_or_equal:from';
    }
    return $r->validate([
      'department' => ['sometimes', Rule::in(['Training', 'Shop', 'Events'])],
      'from' => ['sometimes', 'date_format:Y-m-d'],
      'to' => $toRules,
      'month' => ['sometimes', 'date_format:Y-m'],
    ]);
  }
  private function query(array $f)
  {
    return BudgetEntry::query()
      ->when(
        isset($f['department']),
        fn($q) => $q->where(
          'department_id',
          Department::where('name', $f['department'])->value('id'),
        ),
      )
      ->when(isset($f['from']), fn($q) => $q->whereDate('date', '>=', $f['from']))
      ->when(isset($f['to']), fn($q) => $q->whereDate('date', '<=', $f['to']))
      ->when(
        isset($f['month']),
        fn($q) => $q->whereBetween('date', [
          $f['month'] . '-01',
          date('Y-m-t', strtotime($f['month'] . '-01')),
        ]),
      );
  }
  public function departments()
  {
    return response()->json(['data' => Department::orderBy('id')->get(['id', 'name'])]);
  }
  public function index(Request $r)
  {
    $f = $this->filters($r);
    $r->validate(['page' => ['sometimes', 'integer', 'min:1']]);
    return response()->json(
      $this->query($f)->with('department')->orderByDesc('date')->orderByDesc('id')->paginate(50),
    );
  }
  public function show(BudgetEntry $entry)
  {
    return response()->json(['data' => $entry->load('department')]);
  }
  public function summary(Request $r)
  {
    $f = $this->filters($r);
    $groups = $this->query($f)
      ->selectRaw(
        "department_id, SUM(CASE WHEN type='income' THEN amount_cents ELSE 0 END) as income, SUM(CASE WHEN type='expense' THEN amount_cents ELSE 0 END) as expenses",
      )
      ->groupBy('department_id')
      ->get()
      ->keyBy('department_id');
    $departments = Department::when(
      isset($f['department']),
      fn($q) => $q->where('name', $f['department']),
    )
      ->orderBy('id')
      ->get();
    $income = 0;
    $expenses = 0;
    $rows = $departments->map(function ($d) use ($groups, &$income, &$expenses) {
      $g = $groups->get($d->id);
      $i = (int) ($g?->getRawOriginal('income') ?? 0);
      $e = (int) ($g?->getRawOriginal('expenses') ?? 0);
      $income += $i;
      $expenses += $e;
      return [
        'department' => $d->name,
        'income' => $i / 100,
        'expenses' => $e / 100,
        'balance' => ($i - $e) / 100,
      ];
    });
    return response()->json([
      'data' => $rows,
      'totals' => [
        'income' => $income / 100,
        'expenses' => $expenses / 100,
        'balance' => ($income - $expenses) / 100,
      ],
      'filters' => $f,
    ]);
  }
  private function validated(Request $r): array
  {
    $v = $r->validate([
      'department' => ['required', Rule::in(['Training', 'Shop', 'Events'])],
      'type' => ['required', Rule::in(['income', 'expense'])],
      'amount' => ['required', 'numeric', 'min:0.01', 'max:100000000', 'regex:/^\d+(\.\d{1,2})?$/'],
      'date' => ['required', 'date_format:Y-m-d'],
      'description' => ['required', 'string', 'max:160'],
      'category' => ['required', Rule::in(['operations', 'equipment', 'event', 'other'])],
      'source' => ['prohibited'],
      'source_id' => ['prohibited'],
      'created_by' => ['prohibited'],
    ]);
    if ($v['department'] === 'Shop' && $v['type'] === 'income') {
      throw \Illuminate\Validation\ValidationException::withMessages([
        'type' => 'Shop income is recorded by the order service.',
      ]);
    }
    return [
      'department_id' => Department::where('name', $v['department'])->firstOrFail()->id,
      'type' => $v['type'],
      'amount_cents' => (int) round((float) $v['amount'] * 100),
      'date' => $v['date'],
      'description' => trim($v['description']),
      'category' => $v['category'],
    ];
  }
  public function store(Request $r)
  {
    $data = $this->validated($r);
    $entry = BudgetEntry::create([...$data, 'source' => 'manual', 'created_by' => $r->user()->id]);
    return response()->json(
      ['data' => $entry->load('department'), 'message' => 'Record added.'],
      201,
    );
  }
  public function update(Request $r, BudgetEntry $entry)
  {
    abort_unless(
      $entry->source === 'manual',
      409,
      'Automatic records must be corrected in their source module.',
    );
    $entry->update($this->validated($r));
    return response()->json([
      'data' => $entry->fresh('department'),
      'message' => 'Record updated.',
    ]);
  }
  public function destroy(BudgetEntry $entry)
  {
    abort_unless($entry->source === 'manual', 409, 'Automatic records cannot be deleted here.');
    $entry->delete();
    return response()->json(['message' => 'Record deleted.']);
  }
}
