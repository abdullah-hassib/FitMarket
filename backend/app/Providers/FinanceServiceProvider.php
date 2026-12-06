<?php
namespace App\Providers;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use App\Events\FinancialTransactionPosted;
use App\Services\FinanceEvents;
class FinanceServiceProvider extends ServiceProvider
{
  public function boot(): void
  {
    Event::listen(
      FinancialTransactionPosted::class,
      fn($event) => app(FinanceEvents::class)->record($event->transaction),
    );
  }
}
