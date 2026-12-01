<?php
use Illuminate\Support\Facades\Artisan;
use App\Services\FinanceEvents;
Artisan::command('finance:ingest {file}', function () {
  $events = json_decode(file_get_contents($this->argument('file')), true, 512, JSON_THROW_ON_ERROR);
  foreach ($events as $event) {
    app(FinanceEvents::class)->record($event);
  }
  $this->info('Finance events recorded (retries are idempotent).');
})->purpose('Import trusted server-side finance events, never browser payment claims.');
