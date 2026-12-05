<?php
return [
  'name' => 'FitMarket',
  'env' => env('APP_ENV', 'production'),
  'debug' => (bool) env('APP_DEBUG', false),
  'url' => env('APP_URL', 'http://localhost:8000'),
  'timezone' => 'UTC',
  'locale' => 'en',
  'fallback_locale' => 'en',
  'cipher' => 'AES-256-CBC',
  'key' => env('APP_KEY'),
];
