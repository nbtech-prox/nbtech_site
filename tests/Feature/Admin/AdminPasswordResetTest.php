<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_page_is_available(): void
    {
        $response = $this->get(route('password.request'));

        $response->assertOk();
        $response->assertSee('Recuperar password');
    }

    public function test_admin_can_request_and_complete_password_reset(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'nuno.batista@nbtech.pt',
            'password' => Hash::make('old-password'),
        ]);

        $this->post(route('password.email'), ['email' => 'nuno.batista@nbtech.pt'])
            ->assertSessionHas('status');

        $token = null;

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        $this->assertNotNull($token);

        $this->get(route('password.reset', ['token' => $token, 'email' => 'nuno.batista@nbtech.pt']))
            ->assertOk()
            ->assertSee('Definir password');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'nuno.batista@nbtech.pt',
            'password' => 'NovaPasswordForte!2026',
            'password_confirmation' => 'NovaPasswordForte!2026',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NovaPasswordForte!2026', $user->fresh()->password));
    }
}
