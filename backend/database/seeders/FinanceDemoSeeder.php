<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\User;
class FinanceDemoSeeder extends Seeder
{
  public function run(): void
  {
    if (!app()->environment('local', 'testing')) {
      throw new \RuntimeException('Demo accounts are local/test only.');
    }
    $password = env('FINANCE_DEMO_PASSWORD');
    if (!is_string($password) || strlen($password) < 12) {
      throw new \RuntimeException(
        'Set a fictional FINANCE_DEMO_PASSWORD of at least 12 characters.',
      );
    }
    foreach (['admin', 'accountant', 'trainee'] as $role) {
      User::firstOrCreate(
        ['username' => 'finance-' . $role],
        [
          'name' => 'Demo ' . ucfirst($role),
          'email' => $role . '@fitmarket.test',
          'role' => $role,
          'password' => $password,
        ],
      );
    }
  }
}
