<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Modules\Notification\Infrastructure\TemplatedEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Fortify\Features;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::resetPasswords());
    }

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get(route('password.request'));

        $response->assertOk();
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        Mail::assertSent(TemplatedEmail::class, function (TemplatedEmail $mail) use ($user): bool {
            return $mail->hasTo($user->email) && $mail->template === 'auth.password_reset';
        });
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        $token = null;

        Mail::assertSent(TemplatedEmail::class, function (TemplatedEmail $mail) use ($user, &$token): bool {
            if (! $mail->hasTo($user->email) || $mail->template !== 'auth.password_reset') {
                return false;
            }

            $resetUrl = (string) ($mail->payload['resetUrl'] ?? '');
            $token = basename((string) parse_url($resetUrl, PHP_URL_PATH));

            return $token !== '';
        });

        $response = $this->get(route('password.reset', $token));

        $response->assertOk();
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Mail::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        $token = null;

        Mail::assertSent(TemplatedEmail::class, function (TemplatedEmail $mail) use ($user, &$token): bool {
            if (! $mail->hasTo($user->email) || $mail->template !== 'auth.password_reset') {
                return false;
            }

            $resetUrl = (string) ($mail->payload['resetUrl'] ?? '');
            $token = basename((string) parse_url($resetUrl, PHP_URL_PATH));

            return $token !== '';
        });

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));
    }

    public function test_password_cannot_be_reset_with_invalid_token(): void
    {
        $user = User::factory()->create();

        $response = $this->post(route('password.update'), [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertSessionHasErrors('email');
    }
}
