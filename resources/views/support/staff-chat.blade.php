<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fffdf5">
    <title>Trả lời khách · Elys Beauty</title>
    @vite(['resources/css/app.css'])
    <style>
        .staff-chat-page { min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #faf9fc; }
        .staff-chat { width: min(100%, 820px); height: min(780px, calc(100vh - 48px)); display: flex; flex-direction: column; overflow: hidden; border: 1px solid #efedf1; border-radius: 16px; background: #fff; box-shadow: 0 12px 40px #30243c0d; }
        .staff-chat-header { display: flex; align-items: center; gap: 12px; padding: 17px 20px; border-bottom: 1px solid #f0eef2; }
        .staff-chat-back { color: #947015; font-size: 11px; font-weight: 600; text-decoration: none; }
        .staff-chat-avatar { display: grid; width: 42px; height: 42px; place-items: center; border-radius: 50%; color: #79632b; background: #f7f0db; font-weight: 700; }
        .staff-chat-heading { min-width: 0; flex: 1; }
        .staff-chat-heading strong { display: block; color: #393740; font-size: 13px; }
        .staff-chat-heading span { display: block; margin-top: 4px; color: #898591; font-size: 11px; }
        .staff-chat-messages { flex: 1; overflow-y: auto; padding: 22px; background: #fdfcfe; }
        .staff-chat-intro { margin: 0 0 20px; color: #898591; font-size: 12px; text-align: center; }
        .staff-chat-message { width: fit-content; max-width: min(82%, 500px); margin: 0 0 14px; padding: 11px 14px; border-radius: 13px; background: #f1eff4; }
        .staff-chat-message.mine { margin-left: auto; color: #fff; background: #947015; }
        .staff-chat-message strong { display: block; margin-bottom: 5px; font-size: 10px; opacity: .8; }
        .staff-chat-message p { margin: 0; font-size: 13px; line-height: 1.5; white-space: pre-wrap; overflow-wrap: anywhere; }
        .staff-chat-message time { display: block; margin-top: 6px; font-size: 9px; opacity: .7; text-align: right; }
        .staff-chat-empty { margin: 65px auto; color: #898591; font-size: 13px; text-align: center; }
        .staff-chat-form { padding: 14px 18px 18px; border-top: 1px solid #f0eef2; }
        .staff-chat-form textarea { width: 100%; min-height: 74px; resize: vertical; padding: 11px 12px; border: 1px solid #e8e5eb; border-radius: 10px; outline: none; font: inherit; font-size: 13px; }
        .staff-chat-form textarea:focus { border-color: #b89a50; box-shadow: 0 0 0 3px #b89a501a; }
        .staff-chat-form-footer { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 9px; }
        .staff-chat-form-footer span { color: #898591; font-size: 10px; }
        .staff-chat-send { padding: 10px 18px; border: 0; border-radius: 9px; color: #fff; background: #947015; font: inherit; font-size: 12px; font-weight: 650; cursor: pointer; }
        .staff-chat-error { margin: 7px 0 0; color: #b42318; font-size: 11px; }
        .staff-chat-status { margin: 0 0 10px; color: #38744c; font-size: 11px; }
        .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
        @media (max-width: 560px) {
            .staff-chat-page { padding: 0; }
            .staff-chat { width: 100%; height: 100vh; border: 0; border-radius: 0; }
            .staff-chat-messages { padding: 16px; }
        }
    </style>
</head>
<body>
    <main class="staff-chat-page">
        <section class="staff-chat" aria-label="Trả lời khách hàng">
            <header class="staff-chat-header">
                <a class="staff-chat-back" href="{{ route('support.index') }}">← Hộp thư</a>
                <span class="staff-chat-avatar" aria-hidden="true">{{ mb_substr($customer?->name ?? '?', 0, 1) }}</span>
                <div class="staff-chat-heading">
                    <strong>{{ $customer?->name ?? 'Khách hàng' }}</strong>
                    <span>{{ $customer?->email }}</span>
                </div>
            </header>

            <div class="staff-chat-messages" aria-live="polite">
                <p class="staff-chat-intro">Cuộc trò chuyện hỗ trợ khách hàng.</p>
                @forelse ($messages as $message)
                    @php($isMine = (int) $message->user_id === (int) $supportUser->getKey())
                    <article class="staff-chat-message {{ $isMine ? 'mine' : '' }}">
                        <strong>{{ $isMine ? 'Nhân viên hỗ trợ' : ($message->sender?->name ?? 'Khách hàng') }}</strong>
                        <p>{{ $message->body ?? 'Đã gửi tệp đính kèm' }}</p>
                        <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('d/m/Y H:i') }}</time>
                    </article>
                @empty
                    <p class="staff-chat-empty">Khách hàng chưa gửi tin nhắn.</p>
                @endforelse
            </div>

            <form class="staff-chat-form" method="POST" action="{{ route('support.conversation.send', $conversation->getKey()) }}">
                @csrf
                @if (session('status'))
                    <p class="staff-chat-status" role="status">{{ session('status') }}</p>
                @endif
                <label class="sr-only" for="support-reply">Nội dung trả lời</label>
                <textarea id="support-reply" name="body" maxlength="5000" placeholder="Nhập câu trả lời..." required>{{ old('body') }}</textarea>
                @error('body')
                    <p class="staff-chat-error" role="alert">{{ $message }}</p>
                @enderror
                <div class="staff-chat-form-footer">
                    <span>Câu trả lời sẽ hiển thị trong cuộc trò chuyện của khách.</span>
                    <button class="staff-chat-send" type="submit">Gửi tin nhắn</button>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
