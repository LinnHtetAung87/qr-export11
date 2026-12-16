<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

// Auth routes
require __DIR__.'/auth.php';
// Admin Routes
require('admin.php');
// Temporary token-protected migration endpoint (removed after use).
Route::get('/__migrate', function (\Illuminate\Http\Request $request) {
    $token = env('MIGRATE_TOKEN_V2');
    if (!$token || !hash_equals($token, (string) $request->header('X-Migrate-Token'))) {
        abort(403);
    }
    $action = $request->input('action', 'migrate');
    try {
    if ($action === 'migrate') {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
    } elseif ($action === 'seed-permissions') {
        \Illuminate\Support\Facades\Artisan::call('db:seed', ['--class' => 'Database\Seeders\PermissionTableSeeder', '--force' => true]);
    } elseif ($action === 'seed-countries') {
        \Illuminate\Support\Facades\Artisan::call('db:seed', ['--class' => 'Database\Seeders\CountryStateCityTableSeeder', '--force' => true]);
    } elseif ($action === 'status') {
        \Illuminate\Support\Facades\Artisan::call('migrate:status');
        return response(\Illuminate\Support\Facades\Artisan::output() . "\nTABLES: " . implode(',', array_column(\Illuminate\Support\Facades\DB::select("select tablename from pg_tables where schemaname='public' order by tablename"), 'tablename')), 200, ['Content-Type' => 'text/plain']);
    } elseif ($action === 'test-countries') {
        \Illuminate\Support\Facades\Schema::create('countries', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 255);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();
            $table->softDeletes();
        });
        return response('countries created', 200, ['Content-Type' => 'text/plain']);
    } elseif ($action === 'drop-countries') {
        \Illuminate\Support\Facades\Schema::dropIfExists('countries');
        return response('countries dropped', 200, ['Content-Type' => 'text/plain']);
    } else {
        abort(400);
    }
    return response(\Illuminate\Support\Facades\Artisan::output(), 200, ['Content-Type' => 'text/plain']);
    } catch (\Throwable $e) {
        $msg = get_class($e) . ': ' . $e->getMessage(); $prev = $e->getPrevious(); while ($prev) { $msg .= "\nPREV: " . get_class($prev) . ': ' . $prev->getMessage(); $prev = $prev->getPrevious(); } return response($msg, 500, ['Content-Type' => 'text/plain']);
    }
});
