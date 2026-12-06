<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * SMS sender for OTPs.
 *
 * Driver `log` (default) writes to the Laravel log — perfect for local
 * development. For production, implement your provider (MSG91, Twilio,
 * Exotel, etc.) in sendOtp() and set SMS_DRIVER accordingly.
 */
class SmsService
{
    public function sendOtp(string $phone, string $otp): void
    {
        $driver = config('services.sms.driver', 'log');
        $from = config('services.sms.from', 'SuryaWC');

        $message = "Your Surya Water Can OTP is {$otp}. Valid for 10 minutes. Do not share.";

        if ($driver === 'log') {
            Log::info("SMS [{$from}] to {$phone}: {$message}");
            return;
        }

        // TODO: wire your SMS provider here, e.g.:
        // $this->sendViaMsg91($phone, $message);
        Log::warning('SMS driver not configured, OTP logged instead', [
            'driver' => $driver,
            'phone' => $phone,
        ]);
        Log::info("SMS [{$from}] to {$phone}: {$message}");
    }
}
