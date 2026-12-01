<?php

namespace App\Http\Controllers;

use App\Models\User;
use Chatify\Actions\Messages\SendMessage;
use Chatify\Models\Conversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function index(): View
    {
        $supportEmail = (string) config('spa.support_email');
        $supportUser = User::query()->where('email', $supportEmail)->first();

        if (! session('support_authenticated') || Auth::id() !== $supportUser?->getKey()) {
            return view('support.login');
        }

        $conversations = $supportUser->chatifyConversations()
            ->where('type', Conversation::TYPE_DIRECT)
            ->whereHas('participants', fn ($query) => $query
                ->where('user_id', $supportUser->getKey())
                ->whereNull('hidden_at'))
            ->with([
                'participants.user',
                'messages' => fn ($query) => $query->latest()->limit(1),
            ])
            ->get()
            ->sortByDesc(fn (Conversation $conversation) => $conversation->messages->first()?->created_at
                ?? $conversation->updated_at)
            ->values();

        return view('support.index', compact('conversations', 'supportUser'));
    }

    public function login(Request $request): RedirectResponse
    {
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

        $supportUser = User::firstOrCreate(
            ['email' => config('spa.support_email')],
            [
                'name' => 'Hỗ trợ Elys Beauty',
                'password' => Hash::make(Str::random(64)),
            ],
        );

        Auth::logout();
        $request->session()->invalidate();
        Auth::login($supportUser);
        $request->session()->regenerate();
        $request->session()->put('support_authenticated', true);

        return redirect()->route('support.index');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('support.index');
    }

    public function showSupportConversation(Conversation $conversation): View
    {
        $supportUser = $this->authenticatedSupportUser();
        $this->ensureSupportConversation($conversation, $supportUser);
        $customer = $conversation->participants()
            ->with('user')
            ->where('user_id', '!=', $supportUser->getKey())
            ->first()
            ?->user;
        $messages = $conversation->messages()
            ->with('sender')
            ->latest()
            ->limit(100)
            ->get()
            ->reverse()
            ->values();

        return view('support.staff-chat', compact('conversation', 'customer', 'messages', 'supportUser'));
    }

    public function sendSupportMessage(
        Request $request,
        Conversation $conversation,
        SendMessage $sendMessage,
    ): RedirectResponse {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);
        $supportUser = $this->authenticatedSupportUser();
        $this->ensureSupportConversation($conversation, $supportUser);
        $sendMessage->handle($conversation, $supportUser, $validated['body']);

        return redirect()->route('support.conversation', $conversation->getKey())
            ->with('status', 'Tin nhắn đã được gửi.');
    }

    public function chatWithSupport(): View
    {
        $spaUser = $this->authenticatedSpaUser();
        $conversation = $this->supportConversation($spaUser);
        $messages = $conversation->messages()
            ->with('sender')
            ->latest()
            ->limit(100)
            ->get()
            ->reverse()
            ->values();

        return view('support.customer-chat', compact('conversation', 'messages', 'spaUser'));
    }

    public function sendCustomerMessage(Request $request, SendMessage $sendMessage): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);
        $spaUser = $this->authenticatedSpaUser();
        $conversation = $this->supportConversation($spaUser);

        $sendMessage->handle($conversation, $spaUser, $validated['body']);

        return redirect()->route('spa.support-chat')->with('status', 'Tin nhắn đã được gửi.');
    }

    private function authenticatedSpaUser(): User
    {
        $spaUser = Auth::user();

        abort_unless(
            session('spa_authenticated')
                && $spaUser instanceof User
                && $spaUser->email === config('spa.login_email'),
            403,
        );

        return $spaUser;
    }

    private function supportConversation(User $spaUser): Conversation
    {
        $supportUser = User::firstOrCreate(
            ['email' => config('spa.support_email')],
            [
                'name' => 'Hỗ trợ Elys Beauty',
                'password' => Hash::make(Str::random(64)),
            ],
        );

        return DB::transaction(function () use ($spaUser, $supportUser): Conversation {
            // Serialize thread creation because every SPA account shares this support user.
            $supportUser = User::query()->lockForUpdate()->findOrFail($supportUser->getKey());

            return $spaUser->conversationWith($supportUser);
        }, attempts: 3);
    }

    private function authenticatedSupportUser(): User
    {
        $supportUser = Auth::user();

        abort_unless(
            session('support_authenticated')
                && $supportUser instanceof User
                && $supportUser->email === config('spa.support_email'),
            403,
        );

        return $supportUser;
    }

    private function ensureSupportConversation(Conversation $conversation, User $supportUser): void
    {
        abort_unless(
            $conversation->isDirect()
                && $conversation->participants()->where('user_id', $supportUser->getKey())->exists(),
            404,
        );
    }
}
