<?php

use App\Http\Controllers\SpaDataController;
use App\Http\Controllers\SupportController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/login', function () {
    if (session('spa_authenticated')) {
        return redirect('/');
    }

    return view('auth.login');
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required', 'string'],
    ]);
    $passwordHash = config('spa.login_password_hash');

    if (
        ! hash_equals((string) config('spa.login_email'), $credentials['email'])
        || ! is_string($passwordHash)
        || ! Hash::check($credentials['password'], $passwordHash)
    ) {
        return back()
            ->withErrors(['email' => 'Email hoặc mật khẩu không chính xác.'])
            ->onlyInput('email');
    }

    $user = User::firstOrCreate(
        ['email' => $credentials['email']],
        [
            'name' => 'Elys Beauty',
            'password' => Hash::make(Str::random(64)),
        ],
    );

    Auth::login($user);
    $request->session()->regenerate();
    $request->session()->put('spa_authenticated', true);

    return redirect('/');
})->middleware('throttle:5,1');

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->name('logout');

Route::get('/support', [SupportController::class, 'index'])->name('support.index');
Route::post('/support/login', [SupportController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('support.login');
Route::middleware('support.auth')->group(function () {
    Route::post('/support/logout', [SupportController::class, 'logout'])->name('support.logout');
    Route::get('/support/conversations/{conversation}', [SupportController::class, 'showSupportConversation'])
        ->name('support.conversation');
    Route::post('/support/conversations/{conversation}/messages', [SupportController::class, 'sendSupportMessage'])
        ->name('support.conversation.send');
});

Route::get('/', function () {
    if (! session('spa_authenticated')) {
        return redirect()->route('login');
    }

    return view('welcome', [
        'csrfToken' => csrf_token(),
    ]);
});

Route::middleware('spa.auth')->group(function () {
    Route::get('/chat-with-support', [SupportController::class, 'chatWithSupport'])
        ->name('spa.support-chat');
    Route::post('/chat-with-support/messages', [SupportController::class, 'sendCustomerMessage'])
        ->name('spa.support-chat.send');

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
