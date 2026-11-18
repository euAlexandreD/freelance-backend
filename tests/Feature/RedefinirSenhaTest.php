<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\RedefinirSenha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class RedefinirSenhaTest extends TestCase
{
    use RefreshDatabase;

    public function test_envia_link_com_endereco_do_frontend(): void
    {
        Notification::fake();
        config(['app.frontend_url' => 'https://freelance.exemplo']);
        $user = User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/forgot-password', ['email' => 'ana@example.com'])->assertOk();

        Notification::assertSentTo($user, RedefinirSenha::class, function (RedefinirSenha $n) use ($user) {
            $mail = $n->toMail($user);

            return str_starts_with($mail->actionUrl, 'https://freelance.exemplo/redefinir-senha?token=')
                && str_contains($mail->actionUrl, 'email=ana%40example.com');
        });
    }

    public function test_email_inexistente_recebe_a_mesma_resposta(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'ana@example.com']);

        $existe = $this->postJson('/api/forgot-password', ['email' => 'ana@example.com'])->json('message');
        $naoExiste = $this->postJson('/api/forgot-password', ['email' => 'ninguem@example.com'])
            ->assertOk()
            ->json('message');

        $this->assertSame($existe, $naoExiste);
        Notification::assertSentTimes(RedefinirSenha::class, 1);
    }

    public function test_redefine_a_senha_e_encerra_as_sessoes(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);
        $user->createToken('api');
        $token = Password::createToken($user);

        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => 'ana@example.com',
            'password' => 'nova-senha-123',
            'password_confirmation' => 'nova-senha-123',
        ])->assertOk();

        $user->refresh();
        $this->assertTrue(Hash::check('nova-senha-123', $user->password));
        $this->assertSame(0, $user->tokens()->count());

        $this->postJson('/api/login', ['email' => 'ana@example.com', 'password' => 'nova-senha-123'])->assertOk();
    }

    public function test_token_invalido_nao_troca_a_senha(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com', 'password' => 'senha-antiga-123']);

        $this->postJson('/api/reset-password', [
            'token' => 'token-falso',
            'email' => 'ana@example.com',
            'password' => 'nova-senha-123',
            'password_confirmation' => 'nova-senha-123',
        ])->assertJsonValidationErrors('email');

        $this->assertTrue(Hash::check('senha-antiga-123', $user->refresh()->password));
    }

    public function test_link_so_vale_uma_vez(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);
        $token = Password::createToken($user);
        $dados = [
            'token' => $token,
            'email' => 'ana@example.com',
            'password' => 'nova-senha-123',
            'password_confirmation' => 'nova-senha-123',
        ];

        $this->postJson('/api/reset-password', $dados)->assertOk();
        $this->postJson('/api/reset-password', $dados)->assertJsonValidationErrors('email');
    }

    public function test_mensagens_de_validacao_em_portugues(): void
    {
        $this->postJson('/api/forgot-password', [])
            ->assertJsonValidationErrors(['email' => 'obrigatória']);
    }
}
