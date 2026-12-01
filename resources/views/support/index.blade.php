<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fffdf5">
    <title>Hộp thư hỗ trợ · Elys Beauty</title>
    @vite(['resources/css/app.css'])
    <style>
        .support-page { min-height: 100vh; padding: 38px 24px; background: #faf9fc; }
        .support-container { width: min(100%, 900px); margin: 0 auto; }
        .support-header { display: flex; align-items: center; justify-content: space-between; gap: 20px; margin-bottom: 25px; }
        .support-header h1 { margin: 4px 0 0; color: #393740; font-size: 26px; }
        .support-eyebrow { margin: 0; color: #9a7b35; font-size: 10px; font-weight: 700; letter-spacing: 1.3px; }
        .support-subtitle { margin: 7px 0 0; color: #898591; font-size: 13px; }
        .support-logout { padding: 10px 14px; border: 1px solid #e8e5eb; border-radius: 9px; color: #696571; background: #fff; font: inherit; cursor: pointer; }
        .support-inbox { overflow: hidden; border: 1px solid #efedf1; border-radius: 14px; background: #fff; box-shadow: 0 8px 26px #30243c0a; }
        .support-inbox-heading { padding: 17px 20px; border-bottom: 1px solid #f0eef2; color: #393740; font-size: 13px; font-weight: 650; }
        .support-thread { display: flex; align-items: center; gap: 14px; padding: 17px 20px; border-bottom: 1px solid #f4f2f5; color: inherit; text-decoration: none; }
        .support-thread:last-child { border-bottom: 0; }
        .support-thread:hover { background: #fdfbf6; }
        .support-avatar { display: grid; width: 42px; height: 42px; flex: 0 0 42px; place-items: center; border-radius: 50%; color: #79632b; background: #f7f0db; font-size: 15px; font-weight: 700; }
        .support-thread-copy { min-width: 0; flex: 1; }
        .support-thread-title { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .support-thread-title strong { overflow: hidden; color: #393740; font-size: 13px; text-overflow: ellipsis; white-space: nowrap; }
        .support-thread-title time { flex: 0 0 auto; color: #a09ca6; font-size: 10px; }
        .support-thread-preview { overflow: hidden; margin: 5px 0 0; color: #898591; font-size: 11px; text-overflow: ellipsis; white-space: nowrap; }
        .support-empty { padding: 44px 20px; color: #898591; text-align: center; font-size: 13px; }
        @media (max-width: 560px) {
            .support-page { padding: 24px 14px; }
            .support-header h1 { font-size: 21px; }
            .support-thread { padding: 14px; }
        }
    </style>
</head>
<body>
    <main class="support-page">
        <div class="support-container">
            <header class="support-header">
                <div>
                    <p class="support-eyebrow">ELYS BEAUTY &amp; SPA</p>
                    <h1>Hộp thư hỗ trợ</h1>
                    <p class="support-subtitle">Quản lý các cuộc trò chuyện từ tài khoản spa.</p>
                </div>
                <form method="POST" action="{{ route('support.logout') }}">
                    @csrf
                    <button class="support-logout" type="submit">Đăng xuất</button>
                </form>
            </header>

            <section class="support-inbox" aria-label="Danh sách cuộc trò chuyện">
                <div class="support-inbox-heading">Cuộc trò chuyện ({{ $conversations->count() }})</div>
                @forelse ($conversations as $conversation)
                    @php
                        $customer = $conversation->participants
                            ->first(fn ($participant) => $participant->user_id !== $supportUser->getKey())
                            ?->user;
                        $latestMessage = $conversation->messages->first();
                    @endphp
                    <a class="support-thread" href="{{ route('support.conversation', $conversation->getKey()) }}">
                        <span class="support-avatar" aria-hidden="true">{{ mb_substr($customer?->name ?? '?', 0, 1) }}</span>
                        <span class="support-thread-copy">
                            <span class="support-thread-title">
                                <strong>{{ $customer?->name ?? 'Khách hàng' }} · {{ $customer?->email }}</strong>
                                @if ($latestMessage)
                                    <time datetime="{{ $latestMessage->created_at->toIso8601String() }}">{{ $latestMessage->created_at->format('d/m/Y H:i') }}</time>
                                @endif
                            </span>
                            <span class="support-thread-preview">
                                {{ $latestMessage?->body ?? ($latestMessage ? 'Đã gửi tệp đính kèm' : 'Chưa có tin nhắn') }}
                            </span>
                        </span>
                    </a>
                @empty
                    <p class="support-empty">Chưa có cuộc trò chuyện nào. Tin nhắn của khách sẽ xuất hiện tại đây.</p>
                @endforelse
            </section>
        </div>
    </main>
</body>
</html>
