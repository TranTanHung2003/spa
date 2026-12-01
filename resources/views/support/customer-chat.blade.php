<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fffdf5">
    <title>Chat hỗ trợ · Elys Beauty</title>
    @vite(['resources/css/app.css'])
    <style>
        .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
        .customer-chat-page { min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #faf9fc; }
        .customer-chat { width: min(100%, 720px); height: min(760px, calc(100vh - 48px)); display: flex; flex-direction: column; overflow: hidden; border: 1px solid #efedf1; border-radius: 16px; background: #fff; box-shadow: 0 12px 40px #30243c0d; }
        .customer-chat-header { display: flex; align-items: center; gap: 12px; padding: 17px 20px; border-bottom: 1px solid #f0eef2; }
        .customer-chat-avatar { display: grid; width: 42px; height: 42px; place-items: center; border-radius: 50%; color: #79632b; background: #f7f0db; font-weight: 700; }
        .customer-chat-heading { min-width: 0; flex: 1; }
        .customer-chat-heading strong { display: block; color: #393740; font-size: 13px; }
        .customer-chat-heading span { display: block; margin-top: 4px; color: #898591; font-size: 11px; }
        .customer-chat-back { color: #947015; font-size: 11px; font-weight: 600; text-decoration: none; }
        .customer-chat-messages { flex: 1; overflow-y: auto; padding: 22px; background: #fdfcfe; }
        .customer-chat-intro { margin: 0 0 20px; color: #898591; font-size: 12px; text-align: center; }
        .customer-chat-message { width: fit-content; max-width: min(82%, 480px); margin: 0 0 14px; padding: 11px 14px; border-radius: 13px; background: #f1eff4; }
        .customer-chat-message.mine { margin-left: auto; color: #fff; background: #947015; }
        .customer-chat-message strong { display: block; margin-bottom: 5px; font-size: 10px; opacity: .8; }
        .customer-chat-message p { margin: 0; font-size: 13px; line-height: 1.5; white-space: pre-wrap; overflow-wrap: anywhere; }
        .customer-chat-message time { display: block; margin-top: 6px; font-size: 9px; opacity: .7; text-align: right; }
        .customer-chat-empty { margin: 65px auto; color: #898591; font-size: 13px; text-align: center; }
        .customer-chat-form { padding: 14px 18px 18px; border-top: 1px solid #f0eef2; }
        .customer-chat-form textarea { width: 100%; min-height: 74px; resize: vertical; padding: 11px 12px; border: 1px solid #e8e5eb; border-radius: 10px; outline: none; font: inherit; font-size: 13px; }
        .customer-chat-form textarea:focus { border-color: #b89a50; box-shadow: 0 0 0 3px #b89a501a; }
        .customer-chat-form-footer { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 9px; }
        .customer-chat-form-footer span { color: #898591; font-size: 10px; }
        .customer-chat-send { padding: 10px 18px; border: 0; border-radius: 9px; color: #fff; background: #947015; font: inherit; font-size: 12px; font-weight: 650; cursor: pointer; }
        .customer-chat-error { margin: 7px 0 0; color: #b42318; font-size: 11px; }
        .customer-chat-status { margin: 0 0 10px; color: #38744c; font-size: 11px; }
        @media (max-width: 560px) {
            .customer-chat-page { padding: 0; }
            .customer-chat { width: 100%; height: 100vh; border: 0; border-radius: 0; }
            .customer-chat-messages { padding: 16px; }
        }
    </style>
</head>
<body>
    <main class="customer-chat-page">
        <section class="customer-chat" aria-label="Trò chuyện với nhân viên hỗ trợ">
            <header class="customer-chat-header">
                <span class="customer-chat-avatar" aria-hidden="true">E</span>
                <div class="customer-chat-heading">
                    <strong>Hỗ trợ Elys Beauty</strong>
                    <span>Gửi câu hỏi của bạn tại đây</span>
                </div>
                <a class="customer-chat-back" href="/">Quay lại</a>
            </header>

            <div class="customer-chat-messages" aria-live="polite">
                <p class="customer-chat-intro">Nhân viên hỗ trợ sẽ trả lời bạn trong cuộc trò chuyện này.</p>
                @forelse ($messages as $message)
                    @php($isMine = (int) $message->user_id === (int) $spaUser->getKey())
                    <article class="customer-chat-message {{ $isMine ? 'mine' : '' }}">
                        <strong>{{ $isMine ? 'Bạn' : ($message->sender?->name ?? 'Nhân viên hỗ trợ') }}</strong>
                        <p>{{ $message->body ?? 'Đã gửi tệp đính kèm' }}</p>
                        <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('d/m/Y H:i') }}</time>
                    </article>
                @empty
                    <p class="customer-chat-empty">Xin chào! Bạn cần Elys Beauty hỗ trợ điều gì?</p>
                @endforelse
            </div>

            <form class="customer-chat-form" method="POST" action="{{ route('spa.support-chat.send') }}">
                @csrf
                @if (session('status'))
                    <p class="customer-chat-status" role="status">{{ session('status') }}</p>
                @endif
                <label class="sr-only" for="support-message">Tin nhắn</label>
                <textarea id="support-message" name="body" maxlength="5000" placeholder="Nhập tin nhắn của bạn..." required>{{ old('body') }}</textarea>
                @error('body')
                    <p class="customer-chat-error" role="alert">{{ $message }}</p>
                @enderror
                <div class="customer-chat-form-footer">
                    <span>Tin nhắn sẽ được gửi đến nhân viên hỗ trợ.</span>
                    <button class="customer-chat-send" type="submit">Gửi tin nhắn</button>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
