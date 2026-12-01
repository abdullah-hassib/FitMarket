<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class BudgetEntry extends Model
{
  protected $guarded = ['id'];
  protected function casts(): array
  {
    return ['amount_cents' => 'integer', 'date' => 'immutable_date'];
  }
  public function department()
  {
    return $this->belongsTo(Department::class);
  }
  public function toArray(): array
  {
    return [
      'id' => (string) $this->id,
      'department' => $this->department->name,
      'type' => $this->type,
      'amount' => $this->amount_cents / 100,
      'category' => $this->category,
      'source' => $this->source,
      'date' => $this->date->format('Y-m-d'),
      'description' => $this->description,
      'createdAt' => $this->created_at?->toISOString(),
      'updatedAt' => $this->updated_at?->toISOString(),
    ];
  }
}
