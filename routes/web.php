<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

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

/* Route::get('/arquivos/{folder}/{filename}', function ($folder, $filename) {
    $path = public_path("storage/files/{$folder}/{$filename}");

    return "oi";

    if (!file_exists($path)) {
        return response()->json([
            'message' => 'Arquivo não encontrado',
            'path' => $path
        ], 404);
    }

    return response()->file($path);
}); */
