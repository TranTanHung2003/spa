<?php

namespace Tests\Feature;

use App\Models\User;
use Chatify\Models\Conversation;
use Database\Seeders\ChatifySupportSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'session.driver' => 'array',
            'spa.login_email' => 'spa@noh.com',
            'spa.login_password_hash' => Hash::make('NOH.dng@23'),
        ]);
    }

    public function test_valid_credentials_open_the_calendar_and_logout_closes_it(): void
    {
        $this->seed(ChatifySupportSeeder::class);

        $this->post('/login', [
            'email' => 'spa@noh.com',
            'password' => 'NOH.dng@23',
        ])->assertRedirect('/');

        $this->assertDatabaseHas('users', ['email' => 'support@noh.com']);
        $this->get('/')
            ->assertOk()
            ->assertSee(route('spa.support-chat'));
        $this->get('/chatify')->assertOk();
        $this->get('/chat-with-support')->assertOk()->assertSee('Gửi tin nhắn');
        $conversationId = Conversation::query()->direct()->value('id');
        $this->get('/chat-with-support')->assertOk()->assertSee('Gửi tin nhắn');
        $this->assertSame(1, Conversation::query()->direct()->count());
        $this->getJson('/api/chatify/v1/conversations')
            ->assertOk()
            ->assertJsonFragment(['id' => $conversationId]);

        $this->post('/chat-with-support/messages', [
            'body' => 'Tin nhắn kiểm tra hỗ trợ',
        ])->assertRedirect(route('spa.support-chat'));
        $this->assertDatabaseHas('ch_messages', [
            'conversation_id' => $conversationId,
            'body' => 'Tin nhắn kiểm tra hỗ trợ',
        ]);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/chatify')->assertRedirect(route('login'));
    }

    public function test_support_staff_can_sign_in_and_manage_incoming_spa_conversations(): void
    {
        $this->seed(ChatifySupportSeeder::class);

        $this->post('/login', [
            'email' => 'spa@noh.com',
            'password' => 'NOH.dng@23',
        ])->assertRedirect('/');

        $this->get('/chat-with-support')->assertOk();
        $conversation = Conversation::query()->firstOrFail();
        $this->post('/chat-with-support/messages', [
            'body' => 'Cần nhân viên hỗ trợ',
        ])->assertRedirect(route('spa.support-chat'));

        $this->post('/support/login', [
            'email' => 'spa@noh.com',
            'password' => 'NOH.dng@23',
        ])->assertRedirect('/support');

        $this->get('/support')
            ->assertOk()
            ->assertSee('spa@noh.com')
            ->assertSee('Cần nhân viên hỗ trợ');
        $this->get("/support/conversations/{$conversation->id}")
            ->assertOk()
            ->assertSee('Cần nhân viên hỗ trợ')
            ->assertSee('Gửi tin nhắn');
        $this->post("/support/conversations/{$conversation->id}/messages", [
            'body' => 'Nhân viên đã phản hồi',
        ])->assertRedirect(route('support.conversation', $conversation->id));
        $this->post('/support/logout')->assertRedirect('/support');
        $this->get('/support')->assertOk()->assertSee('Đăng nhập nhân viên');
        $this->get("/api/chatify/v1/conversations/{$conversation->id}/messages")
            ->assertRedirect(route('login'));

        $this->post('/login', [
            'email' => 'spa@noh.com',
            'password' => 'NOH.dng@23',
        ])->assertRedirect('/');
        $this->get("/api/chatify/v1/conversations/{$conversation->id}/messages")
            ->assertOk()
            ->assertJsonFragment(['body' => 'Nhân viên đã phản hồi']);
        $this->get('/chat-with-support')
            ->assertOk()
            ->assertSee('Cần nhân viên hỗ trợ')
            ->assertSee('Nhân viên đã phản hồi');
    }

    public function test_support_dashboard_requires_support_login(): void
    {
        $this->get('/support')->assertOk()->assertSee('Đăng nhập nhân viên');
        $this->post('/support/logout')->assertForbidden();
        $this->get('/chat-with-support')->assertUnauthorized();

        $this->post('/support/login', [
            'email' => 'spa@noh.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->post('/login', [
            'email' => 'spa@noh.com',
            'password' => 'NOH.dng@23',
        ])->assertRedirect('/');
        $this->get('/support')->assertOk()->assertSee('Đăng nhập nhân viên');
    }

    public function test_support_inbox_does_not_show_conversations_hidden_by_support(): void
    {
        $this->seed(ChatifySupportSeeder::class);
        $this->post('/login', [
            'email' => 'spa@noh.com',
            'password' => 'NOH.dng@23',
        ])->assertRedirect('/');

        $this->get('/chat-with-support');
        $conversation = Conversation::query()->firstOrFail();
        $supportUser = User::query()->where('email', 'support@noh.com')->firstOrFail();
        $conversation->participants()->where('user_id', $supportUser->getKey())
            ->update(['hidden_at' => now()]);

        $this->post('/support/login', [
            'email' => 'spa@noh.com',
            'password' => 'NOH.dng@23',
        ])->assertRedirect('/support');

        $this->get('/support')
            ->assertOk()
            ->assertSee('Chưa có cuộc trò chuyện nào.')
            ->assertDontSee('spa@noh.com');
    }

    public function test_invalid_credentials_do_not_open_the_calendar(): void
    {
        $this->from('/login')->post('/login', [
            'email' => 'spa@noh.com',
            'password' => 'wrong-password',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->get('/')->assertRedirect(route('login'));
    }
}
