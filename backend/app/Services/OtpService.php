<?php

namespace App\Services;

use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class OtpService
{
    public function __construct(private SmsService $sms)
    {
    }

    /**
     * Generate and store a new OTP for the phone number.
     * Returns the plain OTP (only exposed in local/dev via API config).
     */
    public function generate(string $phone): string
    {
        $plain = (string) random_int(100000, 999999);
        $ttl = (int) config('services.otp.ttl_minutes', 10);

        OtpCode::create([
            'phone' => $phone,
            'code_hash' => Hash::make($plain),
            'expires_at' => now()->addMinutes($ttl),
            'attempts' => 0,
        ]);

        $this->sms->sendOtp($phone, $plain);
        Log::info('OTP generated', ['phone' => $phone, 'otp' => $plain]);

        return $plain;
    }

    public function verify(string $phone, string $otp): bool
    {
        $maxAttempts = (int) config('services.otp.max_attempts', 5);
        $record = OtpCode::where('phone', $phone)
            ->whereNull('verified_at')
            ->orderByDesc('created_at')
            ->first();

        if (! $record) {
            return false;
        }

        if ($record->isExpired()) {
            return false;
        }

        if ($record->attempts >= $maxAttempts) {
            return false;
        }

        $record->increment('attempts');

        if (! Hash::check($otp, $record->code_hash)) {
            return false;
        }

        $record->update(['verified_at' => now()]);
        return true;
    }
}
