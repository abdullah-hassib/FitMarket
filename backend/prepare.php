<?php
// Create only Laravel's runtime directories; never overwrite local settings.
foreach (['bootstrap/cache', 'storage/app/private', 'storage/framework/cache/data',
    'storage/framework/sessions', 'storage/framework/views', 'storage/logs'] as $directory) {
    $path = __DIR__.'/'.$directory;
    if (!is_dir($path) && !mkdir($path, 0775, true)) {
        throw new RuntimeException('Could not create '.$directory);
    }
}
if (!file_exists(__DIR__.'/.env')) copy(__DIR__.'/.env.example', __DIR__.'/.env');
echo "Runtime directories ready. Configure .env, then run php artisan key:generate.\n";
