<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\VerifyOtpRequest;
use App\Models\PasswordResetOtp;
use App\Models\User;
use App\Notifications\PasswordResetOtpNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use OpenApi\Attributes as OA;

class PasswordResetController extends Controller
{
    private const MAX_OTP_ATTEMPTS = 3;

    private const OTP_TTL_SECONDS = 60;

    private const RESET_TOKEN_TTL_MINUTES = 5;

    #[OA\Post(
        path: '/api/forgot-password',
        summary: 'Request password reset OTP',
        tags: ['Password Reset'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'test@example.com'),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Generic response (email enumeration safe)',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Jika email terdaftar, OTP telah dikirim ke email.'),
                    ],
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error'),
            new OA\Response(
                response: 429,
                description: 'OTP still active (resend cooldown) or rate limited',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'OTP sebelumnya masih berlaku. Tunggu 60 detik sebelum meminta OTP baru.'),
                        new OA\Property(property: 'retry_after', type: 'integer', example: 42),
                    ],
                ),
            ),
        ],
    )]
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $email = Str::lower(trim((string) $request->validated('email')));
        $genericMessage = 'Jika email terdaftar, OTP telah dikirim ke email.';

        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            return response()->json(['message' => $genericMessage]);
        }

        $activeOtp = PasswordResetOtp::query()
            ->where('email', $email)
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if ($activeOtp) {
            $retryAfter = (int) ceil(now()->diffInSeconds($activeOtp->expires_at));

            return response()->json([
                'message' => 'OTP sebelumnya masih berlaku. Tunggu 60 detik sebelum meminta OTP baru.',
                'retry_after' => max($retryAfter, 1),
            ], 429);
        }

        PasswordResetOtp::query()->where('email', $email)->delete();

        $otp = (string) random_int(100000, 999999);

        PasswordResetOtp::query()->create([
            'email' => $email,
            'otp_hash' => Hash::make($otp),
            'attempts' => 0,
            'expires_at' => now()->addSeconds(self::OTP_TTL_SECONDS),
        ]);

        Notification::route('mail', $email)->notify(new PasswordResetOtpNotification($otp));

        return response()->json(['message' => $genericMessage]);
    }

    #[OA\Post(
        path: '/api/verify-otp',
        summary: 'Verify the 6-digit OTP',
        tags: ['Password Reset'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'otp'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'test@example.com'),
                    new OA\Property(property: 'otp', type: 'string', example: '123456'),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'OTP verified, returns one-time reset token',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'OTP berhasil diverifikasi.'),
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(property: 'reset_token', type: 'string', example: 'a1b2c3...'),
                                new OA\Property(property: 'expires_in', type: 'integer', example: 300),
                            ],
                        ),
                    ],
                ),
            ),
            new OA\Response(
                response: 422,
                description: 'Wrong/expired OTP. After 3 wrong attempts, OTP is deleted and action is redirect_login',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'OTP salah 3 kali. Silakan login kembali.'),
                        new OA\Property(property: 'action', type: 'string', example: 'redirect_login'),
                    ],
                ),
            ),
            new OA\Response(response: 429, description: 'Too many requests'),
        ],
    )]
    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $email = Str::lower(trim((string) $request->validated('email')));
        $otp = (string) $request->validated('otp');

        $record = PasswordResetOtp::query()
            ->where('email', $email)
            ->latest('id')
            ->first();

        if (! $record || $record->expires_at->isPast()) {
            $record?->delete();

            return response()->json([
                'message' => 'OTP sudah kedaluwarsa atau tidak ditemukan. Silakan minta OTP baru.',
            ], 422);
        }

        if ($record->verified_at !== null) {
            return response()->json([
                'message' => 'OTP sudah digunakan. Silakan minta OTP baru.',
            ], 422);
        }

        if (! Hash::check($otp, $record->otp_hash)) {
            $record->increment('attempts');
            $record->refresh();

            if ($record->attempts >= self::MAX_OTP_ATTEMPTS) {
                $record->delete();

                return response()->json([
                    'message' => 'OTP salah 3 kali. Silakan login kembali.',
                    'action' => 'redirect_login',
                ], 422);
            }

            $remaining = self::MAX_OTP_ATTEMPTS - $record->attempts;

            return response()->json([
                'message' => "OTP salah. Sisa percobaan: {$remaining}.",
                'remaining_attempts' => $remaining,
            ], 422);
        }

        $plainResetToken = bin2hex(random_bytes(32));

        $record->update([
            'verified_at' => now(),
            'reset_token_hash' => Hash::make($plainResetToken),
            'reset_token_expires_at' => now()->addMinutes(self::RESET_TOKEN_TTL_MINUTES),
        ]);

        return response()->json([
            'message' => 'OTP berhasil diverifikasi.',
            'data' => [
                'reset_token' => $plainResetToken,
                'expires_in' => self::RESET_TOKEN_TTL_MINUTES * 60,
            ],
        ]);
    }

    #[OA\Post(
        path: '/api/reset-password',
        summary: 'Reset password using verified OTP reset token',
        tags: ['Password Reset'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'reset_token', 'password', 'password_confirmation'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'test@example.com'),
                    new OA\Property(property: 'reset_token', type: 'string', example: 'a1b2c3...'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', minLength: 8, example: 'newpassword123'),
                    new OA\Property(property: 'password_confirmation', type: 'string', format: 'password', example: 'newpassword123'),
                ],
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Password reset successfully',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Password berhasil diubah. Silakan login kembali.'),
                        new OA\Property(property: 'action', type: 'string', example: 'redirect_login'),
                    ],
                ),
            ),
            new OA\Response(
                response: 422,
                description: 'Invalid/expired reset token or validation error',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Token reset tidak valid. Silakan ulangi proses lupa password.'),
                        new OA\Property(property: 'action', type: 'string', example: 'redirect_login'),
                    ],
                ),
            ),
            new OA\Response(response: 429, description: 'Too many requests'),
        ],
    )]
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $email = Str::lower(trim((string) $request->validated('email')));
        $plainResetToken = (string) $request->validated('reset_token');

        $record = PasswordResetOtp::query()
            ->where('email', $email)
            ->whereNotNull('verified_at')
            ->whereNotNull('reset_token_hash')
            ->latest('id')
            ->first();

        if (! $record) {
            return response()->json([
                'message' => 'Sesi reset password tidak valid. Silakan ulangi proses lupa password.',
                'action' => 'redirect_login',
            ], 422);
        }

        if (! $record->reset_token_expires_at || $record->reset_token_expires_at->isPast()) {
            $record->delete();

            return response()->json([
                'message' => 'Token reset sudah kedaluwarsa. Silakan ulangi proses lupa password.',
                'action' => 'redirect_login',
            ], 422);
        }

        if (! Hash::check($plainResetToken, $record->reset_token_hash)) {
            return response()->json([
                'message' => 'Token reset tidak valid. Silakan ulangi proses lupa password.',
                'action' => 'redirect_login',
            ], 422);
        }

        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $record->delete();

            return response()->json([
                'message' => 'Akun tidak ditemukan. Silakan login kembali.',
                'action' => 'redirect_login',
            ], 422);
        }

        $user->password = (string) $request->validated('password');
        $user->save();

        $user->tokens()->delete();
        PasswordResetOtp::query()->where('email', $email)->delete();

        return response()->json([
            'message' => 'Password berhasil diubah. Silakan login kembali.',
            'action' => 'redirect_login',
        ]);
    }
}
