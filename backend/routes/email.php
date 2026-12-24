<?php

use App\Http\Controllers\EmailRemindersController;
use Illuminate\Support\Facades\Route;

// M6-S20: »no more reminders« of the service e-mails. GET only shows a button (mail scanners open
// links), POST switches (also the mail app's one-click unsubscribe, RFC 8058).
Route::get('/emails/reminders/{user}/{lang}', [EmailRemindersController::class, 'show'])->whereNumber('user')->name('emails.reminders');
Route::post('/emails/reminders/{user}/{lang}', [EmailRemindersController::class, 'update'])->whereNumber('user');
