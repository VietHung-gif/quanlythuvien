<?php

namespace Tests\Feature\Auth;

use App\Mail\RegisterOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register_with_valid_2fa_otp(): void
    {
        Mail::fake();

        $otpResponse = $this->postJson(route('register.send-otp'), [
            'email' => 'newuser@gmail.com',
        ]);

        $otpResponse->assertOk()->assertJsonPath('ok', true);

        $sentCode = null;
        Mail::assertSent(RegisterOtpMail::class, function (RegisterOtpMail $mail) use (&$sentCode): bool {
            $sentCode = $mail->otpCode;

            return true;
        });

        $this->assertNotNull($sentCode);

        $response = $this->post('/register', [
            'name' => 'docgia_moi',
            'email' => 'newuser@gmail.com',
            'otp_code' => $sentCode,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home', absolute: false));
    }

    public function test_registration_fails_with_wrong_2fa_otp(): void
    {
        Mail::fake();

        $this->postJson(route('register.send-otp'), [
            'email' => 'wrongotp@gmail.com',
        ])->assertOk();

        $response = $this->post('/register', [
            'name' => 'docgia_sai_ma',
            'email' => 'wrongotp@gmail.com',
            'otp_code' => '000000',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('otp_code');
    }

    public function test_duplicate_username_is_rejected(): void
    {
        User::factory()->create(['name' => 'NguoiDungCu']);

        $checkRes = $this->postJson(route('register.check-username'), [
            'name' => 'nguoidungcu',
        ]);

        $checkRes->assertOk()->assertJsonPath('available', false);
    }

    public function test_one_gmail_can_only_register_one_account(): void
    {
        User::factory()->create(['email' => 'onlyone@gmail.com']);

        $otpRes = $this->postJson(route('register.send-otp'), [
            'email' => 'onlyone@gmail.com',
        ]);

        $otpRes->assertStatus(422)->assertJsonPath('ok', false);
    }
}
