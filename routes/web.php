<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DemoController;
use League\CommonMark\CommonMarkConverter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Cache;

Route::get('/', function () {
    $readmePath = base_path('README.md');

    if (!File::exists($readmePath)) {
        abort(404, 'README.md not found.');
    }

    // Cache rendered README for performance
    $html = Cache::remember('readme.html', 60, function () use ($readmePath) {
        $markdown = File::get($readmePath);
        $converter = new CommonMarkConverter([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);

        return $converter->convert($markdown)->getContent();
    });

    return Response::make($html);
});

Route::get('/readme', fn() => redirect('/'));

// Public auth routes
Route::get('/login', [LoginController::class, 'showForm'])->name('login');
Route::post('/login', [LoginController::class, 'authenticate']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Protected demo routes (requires login)
Route::middleware('auth')->group(function () {
    Route::get('/demo', [DemoController::class, 'index'])->name('demo.index');

    // Secure POST: only logged-in users can trigger a renewal
    Route::post('/demo/renew/{subscription}', [DemoController::class, 'renew'])
        ->name('demo.renew');
});

Route::fallback(function () {
    return response()->view('errors.custom-404', [
        'message' => 'The page you are looking for does not exist.',
    ], 404);
});