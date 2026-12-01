<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';
$request = Request::capture();
$app->instance('request', $request);
$app->make(\Illuminate\Contracts\Http\Kernel::class)->bootstrap();

// One-time safe bootstrap for a newly provisioned production PostgreSQL database.
// The advisory lock prevents parallel serverless cold starts from racing migrations.
if (getenv('VERCEL_ENV') === 'production' && env('DB_CONNECTION') === 'pgsql') {
    $lockAcquired = false;

    try {
        $lock = DB::selectOne('SELECT pg_try_advisory_lock(2026120101) AS locked');
        $lockAcquired = $lock && filter_var($lock->locked, FILTER_VALIDATE_BOOLEAN);

        if ($lockAcquired) {
            $migrationCount = Schema::hasTable('migrations')
                ? DB::table('migrations')->count()
                : 0;

            // This repository currently contains 15 migrations.
            if ($migrationCount < 15) {
                Artisan::call('migrate', ['--force' => true]);
                error_log('Karteng database migrations: '.Artisan::output());
            }

            $adminEmail = env('KARTENG_ADMIN_EMAIL');
            if ($adminEmail && Schema::hasTable('users')
                && ! DB::table('users')->where('email', $adminEmail)->exists()) {
                Artisan::call('db:seed', [
                    '--class' => 'AdminBootstrapSeeder',
                    '--force' => true,
                ]);
                error_log('Karteng initial administrator bootstrap: '.Artisan::output());
            }
        }
    } catch (\Throwable $e) {
        error_log('Karteng bootstrap: '.$e->getMessage());
    } finally {
        if ($lockAcquired) {
            try {
                DB::selectOne('SELECT pg_advisory_unlock(2026120101)');
            } catch (\Throwable $unlockError) {
                error_log('Karteng unlock: '.$unlockError->getMessage());
            }
        }
    }
}

// Handle the request...
$app->handleRequest($request);
