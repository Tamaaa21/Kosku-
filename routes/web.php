<?php

use App\Http\Controllers\OpenGraphController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/kos/{id}', [OpenGraphController::class, 'kos'])
    ->whereNumber('id')
    ->name('kos.og');

Route::get('/api-test', function () {
    return view('api-test');
})->name('api.test');

Route::get('/api-docs', function () {
    return view('api-test');
})->name('api.docs');

// Fallback route to serve public storage files when the web server symlink is missing or restricted.
Route::get('/storage/{path}', function (string $path) {
    $cleanPath = ltrim(str_replace(['\\', "\0"], ['/', ''], $path), '/');

    if ($cleanPath === '' || str_contains($cleanPath, '..')) {
        abort(404);
    }

    $disk = Storage::disk('public');

    if (! $disk->exists($cleanPath)) {
        abort(404);
    }

    $fullPath = $disk->path($cleanPath);
    $mimeType = $disk->mimeType($cleanPath) ?: 'application/octet-stream';

    return response()->file($fullPath, [
        'Content-Type' => $mimeType,
        'Cache-Control' => 'public, max-age=31536000',
        'Access-Control-Allow-Origin' => '*',
        'Cross-Origin-Resource-Policy' => 'cross-origin',
    ]);
})->where('path', '.*')->name('storage.serve');
