<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

use App\Http\Controllers\Admin\JournalController;
use App\Http\Controllers\ManuscriptController;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', function () {
        $user = Auth::user();

        if ($user instanceof User) {
            return view($user->getDashboardRoute());
        }

        return redirect('/');
    })->name('dashboard');

    // AUTHOR ROUTES

    // Route to show the submission form
    Route::get('/manuscript/create', function () {
        return view('author.submission_form');
    })->name('manuscript.create');

    Route::post('/manuscripts', [ManuscriptController::class, 'store'])->name('manuscripts.store');


    // ADMIN ROUTES
    // Journal Management Routes
    Route::get('/eic/journals', [JournalController::class, 'index'])->name('journals.index');
    Route::get('/eic/journals/create', [JournalController::class, 'create'])->name('journals.create');
    Route::post('/eic/journals', [JournalController::class, 'store'])->name('journals.store');
    Route::get('/eic/journals/{journal}', [JournalController::class, 'show'])->name('journals.show');
    Route::get('/eic/journals/{journal}/edit', [JournalController::class, 'edit'])->name('journals.edit');
    Route::put('/eic/journals/{journal}', [JournalController::class, 'update'])->name('journals.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
