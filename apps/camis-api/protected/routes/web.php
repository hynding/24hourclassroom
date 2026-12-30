<?php

use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome'));

// The link in the verification mail (the old API's routes/auth.php), which a sign-up sends
// (Registered → Laravel's listener, as User is MustVerifyEmail). Signed, so it needs no session: it
// is opened from a mail app.
Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');
