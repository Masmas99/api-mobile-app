<?php

namespace Tests\Feature;

use App\Models\PasswordResetOtp;
use App\Models\User;
use App\Notifications\PasswordResetOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_forgot_password_sends_otp_to_registered_email(): void
    {
        $user = User::factory()->create(['email' => 'user@example.com']);

        $this->postJson('/api/forgot-password', ['email' => 'user@example.com'])
            ->assertOk()
            ->assertJson(['message' => 'Jika email terdaftar, OTP telah dikirim ke email.']);

        $capturedOtp = null;
        $capturedEmail = null;

        Notification::assertSentOnDemand(
            PasswordResetOtpNotification::class,
            function (PasswordResetOtpNotification $notification, array $channels, object $notifiable) use (&$capturedOtp, &$capturedEmail): bool {
                $capturedOtp = $notification->otp;
                $capturedEmail = $notifiable->routes['mail'] ?? null;

                return true;
            },
        );

        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $capturedOtp);
        $this->assertSame('user@example.com', $capturedEmail);

        $record = PasswordResetOtp::query()->where('email', $user->email)->firstOrFail();

        $this->assertSame(0, $record->attempts);
        $this->assertTrue(Hash::check($capturedOtp, $record->otp_hash));
        $this->assertTrue($record->expires_at->between(now()->addSeconds(58), now()->addSeconds(60)));
    }

    public function test_forgot_password_returns_generic_response_for_unknown_email(): void
    {
        $this->postJson('/api/forgot-password', ['email' => 'unknown@example.com'])
            ->assertOk()
            ->assertJson(['message' => 'Jika email terdaftar, OTP telah dikirim ke email.']);

        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_otps', 0);
    }

    public function test_forgot_password_has_resend_cooldown(): void
    {
        User::factory()->create(['email' => 'user@example.com']);

        $this->postJson('/api/forgot-password', ['email' => 'user@example.com'])->assertOk();

        $this->postJson('/api/forgot-password', ['email' => 'user@example.com'])
            ->assertStatus(429)
            ->assertJsonStructure(['message', 'retry_after']);
    }

    public function test_forgot_password_is_rate_limited_per_ip(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->postJson('/api/forgot-password', ['email' => "user{$i}@example.com"])->assertOk();
        }

        $this->postJson('/api/forgot-password', ['email' => 'user11@example.com'])->assertStatus(429);
    }

    public function test_forgot_password_validates_email(): void
    {
        $this->postJson('/api/forgot-password', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_otp_expires_after_60_seconds(): void
    {
        User::factory()->create(['email' => 'user@example.com']);
        $otp = $this->requestOtp('user@example.com');

        $this->travel(61)->seconds();

        $this->postJson('/api/verify-otp', [
            'email' => 'user@example.com',
            'otp' => $otp,
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'OTP sudah kedaluwarsa atau tidak ditemukan. Silakan minta OTP baru.');

        $this->assertDatabaseCount('password_reset_otps', 0);
    }

    public function test_wrong_otp_three_times_deletes_otp_and_returns_redirect_login(): void
    {
        User::factory()->create(['email' => 'user@example.com']);
        $otp = $this->requestOtp('user@example.com');
        $wrongOtp = $otp === '000000' ? '111111' : '000000';

        $this->postJson('/api/verify-otp', ['email' => 'user@example.com', 'otp' => $wrongOtp])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'OTP salah. Sisa percobaan: 2.');

        $this->postJson('/api/verify-otp', ['email' => 'user@example.com', 'otp' => $wrongOtp])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'OTP salah. Sisa percobaan: 1.');

        $this->postJson('/api/verify-otp', ['email' => 'user@example.com', 'otp' => $wrongOtp])
            ->assertUnprocessable()
            ->assertJson([
                'message' => 'OTP salah 3 kali. Silakan login kembali.',
                'action' => 'redirect_login',
            ]);

        $this->assertDatabaseCount('password_reset_otps', 0);

        $this->postJson('/api/verify-otp', ['email' => 'user@example.com', 'otp' => $otp])
            ->assertUnprocessable();
    }

    public function test_verify_otp_returns_reset_token_and_reset_password_changes_password_and_revokes_tokens(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'oldpassword123',
        ]);
        $user->createToken('api-token');
        $otp = $this->requestOtp('user@example.com');

        $verifyResponse = $this->postJson('/api/verify-otp', [
            'email' => 'user@example.com',
            'otp' => $otp,
        ]);

        $verifyResponse->assertOk()
            ->assertJsonPath('message', 'OTP berhasil diverifikasi.')
            ->assertJsonPath('data.expires_in', 300);

        $resetToken = $verifyResponse->json('data.reset_token');
        $this->assertIsString($resetToken);
        $this->assertSame(64, strlen($resetToken));

        $this->postJson('/api/reset-password', [
            'email' => 'user@example.com',
            'reset_token' => $resetToken,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertOk()
            ->assertJson([
                'message' => 'Password berhasil diubah. Silakan login kembali.',
                'action' => 'redirect_login',
            ]);

        $user->refresh();
        $this->assertTrue(Hash::check('newpassword123', $user->password));
        $this->assertFalse(Hash::check('oldpassword123', $user->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseCount('password_reset_otps', 0);
    }

    public function test_reset_password_requires_verified_otp_token(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'oldpassword123',
        ]);

        $this->postJson('/api/reset-password', [
            'email' => 'user@example.com',
            'reset_token' => str_repeat('a', 64),
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertUnprocessable()
            ->assertJsonPath('action', 'redirect_login');

        $this->assertTrue(Hash::check('oldpassword123', $user->refresh()->password));
    }

    public function test_reset_password_rejects_invalid_and_expired_reset_token(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'oldpassword123',
        ]);
        $otp = $this->requestOtp('user@example.com');

        $resetToken = $this->postJson('/api/verify-otp', [
            'email' => 'user@example.com',
            'otp' => $otp,
        ])->assertOk()->json('data.reset_token');

        $this->postJson('/api/reset-password', [
            'email' => 'user@example.com',
            'reset_token' => str_repeat('b', 64),
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertUnprocessable()
            ->assertJsonPath('action', 'redirect_login');

        $this->travel(6)->minutes();

        $this->postJson('/api/reset-password', [
            'email' => 'user@example.com',
            'reset_token' => $resetToken,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertUnprocessable()
            ->assertJsonPath('action', 'redirect_login');
    }

    public function test_verify_otp_validates_input(): void
    {
        $this->postJson('/api/verify-otp', [
            'email' => 'bukan-email',
            'otp' => '123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'otp']);
    }

    private function requestOtp(string $email): string
    {
        $this->postJson('/api/forgot-password', ['email' => $email])->assertOk();

        $capturedOtp = null;

        Notification::assertSentOnDemand(
            PasswordResetOtpNotification::class,
            function (PasswordResetOtpNotification $notification) use (&$capturedOtp): bool {
                $capturedOtp = $notification->otp;

                return true;
            },
        );

        $this->assertNotNull($capturedOtp);

        return (string) $capturedOtp;
    }
}
