<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Session\Middleware\AuthenticateSession;
use App\Http\Middleware\EnsureUserIsAdmin;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            AuthenticateSession::class,
        ]);

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

$storagePath = env('LARAVEL_STORAGE_PATH');

if ($storagePath) {
    $app->useStoragePath($storagePath);

    $directories = [
        $storagePath.'/app/private',
        $storagePath.'/framework/cache/data',
        $storagePath.'/framework/sessions',
        $storagePath.'/framework/testing',
        $storagePath.'/framework/views',
        $storagePath.'/logs',
    ];

    foreach ($directories as $directory) {
        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new RuntimeException("Unable to create storage directory: {$directory}");
        }
    }
}

$databasePath = env('DB_DATABASE');

if ($databasePath && $databasePath !== ':memory:' && env('DB_CONNECTION') === 'sqlite' && ! is_file($databasePath)) {
    $databaseDirectory = dirname($databasePath);

    if (! is_dir($databaseDirectory) && ! mkdir($databaseDirectory, 0775, true) && ! is_dir($databaseDirectory)) {
        throw new RuntimeException("Unable to create database directory: {$databaseDirectory}");
    }

    if (! touch($databasePath)) {
        throw new RuntimeException("Unable to create SQLite database: {$databasePath}");
    }
}

return $app;
