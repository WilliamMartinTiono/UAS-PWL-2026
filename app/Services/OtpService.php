<?php

namespace App\Services;

use App\Mail\NoticeMail;
use App\Models\OneTimeCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class OtpService
{
    public const PASSWORD_RESET = 'password_reset';

    public const ADMIN_LOGIN = 'admin_login';

    private const MAX_ATTEMPTS = 5;

    private const MINUTES = 10;

    /**
     * Replace any earlier code for this purpose and email the new one.
     */
    public function send(User $user, string $purpose, string $subject, string $line, string $url, string $button): bool
    {
        $code = (string) random_int(100000, 999999);

        OneTimeCode::updateOrCreate(
            ['user_id' => $user->id, 'purpose' => $purpose],
            ['code' => $code, 'attempts' => 0, 'expires_at' => now()->addMinutes(self::MINUTES)],
        );

        return NoticeMail::deliver($user->email, new NoticeMail(
            $subject,
            [$line, __('Kode berlaku :minutes menit. Jangan berikan kode ini kepada siapa pun.', ['minutes' => self::MINUTES])],
            $code,
            $url,
            $button,
        ));
    }

    public function verify(User $user, string $purpose, string $code): bool
    {
        $otp = OneTimeCode::query()->where('user_id', $user->id)->where('purpose', $purpose)->first();

        if (! $otp || $otp->expires_at->isPast()) {
            return false;
        }

        // Count the attempt atomically before checking, so parallel guesses cannot exceed the limit.
        $counted = OneTimeCode::query()->whereKey($otp->id)->where('attempts', '<', self::MAX_ATTEMPTS)->increment('attempts');

        if (! $counted || ! Hash::check($code, $otp->code)) {
            return false;
        }

        return (bool) OneTimeCode::query()->whereKey($otp->id)->delete();
    }
}
