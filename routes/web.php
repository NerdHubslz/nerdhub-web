<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\EducatorController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\PodpinkController;
use App\Http\Controllers\AtleticaController;
use App\Http\Controllers\AboutController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

// paginas relacionadas a noticias
Route::get('/news', [NewsController::class, 'index'])->name('news.index');
Route::get('/news/{news:slug}', [NewsController::class, 'show'])->name('news.show');

Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event:slug}', [EventController::class, 'show'])->name('events.show');

Route::get('/ltd', [ProjectController::class, 'index'])->name('ltd');
Route::get('/ltd/{project}', [ProjectController::class, 'show'])->name('ltd.show');

Route::get('/educadores', [EducatorController::class, 'index'])->name('educators.index');

Route::get('/podpink', [PodpinkController::class, 'index'])->name('podpink');

Route::get('/atletica', [AtleticaController::class, 'index'])->name('atletica');
Route::get('/sobre', [AboutController::class, 'index'])->name('about');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';