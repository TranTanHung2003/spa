<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fffdf5">
    <title>Đăng nhập · Elys Beauty &amp; Spa</title>
    @vite(['resources/css/app.css'])
</head>
<body class="login-page">
    <main class="login-card">
        <div class="login-brand-mark" aria-hidden="true">E</div>
        <p class="eyebrow">BEAUTY &amp; SPA</p>
        <h1>Elys</h1>
        <p class="login-subtitle">Đăng nhập để quản lý lịch hẹn của spa.</p>
        <form method="POST" action="{{ route('login') }}" class="login-form">
            @csrf
            <label class="form-field">
                <span>Email</span>
                <input type="email" name="email" value="{{ old('email') }}" placeholder="spa@noh.com" autocomplete="username" required autofocus>
            </label>
            <label class="form-field">
                <span>Mật khẩu</span>
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            @error('email')
                <p class="form-error login-error" role="alert">{{ $message }}</p>
            @enderror
            @error('password')
                <p class="form-error login-error" role="alert">{{ $message }}</p>
            @enderror
            <button class="primary-button login-submit" type="submit">Đăng nhập</button>
        </form>
        <p class="login-footer">Elys Beauty &amp; Spa</p>
    </main>
</body>
</html>
