<?php

use App\Http\Controllers\SpaDataController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/login', function () {
    if (Auth::check()) {
        return redirect('/');
    }

    return view('auth.login');
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required', 'string'],
    ]);

    if (! Auth::attempt($credentials)) {
        return back()
            ->withErrors(['email' => 'Email hoặc mật khẩu không chính xác.'])
            ->onlyInput('email');
    }

    $request->session()->regenerate();

    return redirect('/');
})->middleware('throttle:5,1');

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->name('logout');

Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    return view('welcome', [
        'csrfToken' => csrf_token(),
    ]);
});

Route::middleware('auth')->group(function () {
    Route::get('/api/data', [SpaDataController::class, 'index']);
    Route::post('/api/import-local', [SpaDataController::class, 'importLocalData']);

    Route::post('/api/appointments', [SpaDataController::class, 'storeAppointment']);
    Route::put('/api/appointments/{appointment}', [SpaDataController::class, 'updateAppointment']);
    Route::delete('/api/appointments/{appointment}', [SpaDataController::class, 'destroyAppointment']);

    Route::post('/api/customers', [SpaDataController::class, 'storeCustomer']);
    Route::put('/api/customers/{customer}', [SpaDataController::class, 'updateCustomer']);

    Route::post('/api/services', [SpaDataController::class, 'storeService']);
    Route::put('/api/services/{service}', [SpaDataController::class, 'updateService']);
    Route::post('/api/staff', [SpaDataController::class, 'storeStaff']);
    Route::put('/api/staff/{staff}', [SpaDataController::class, 'updateStaff']);
});
