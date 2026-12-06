<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Log;

/**
 * Firebase Cloud Messaging sender.
 *
 * Uses kreait/firebase-php when a service-account JSON is present at
 * config('firebase.credentials'). When Firebase is not configured the
 * notification is still logged to `notification_logs` and the Laravel
 * log, so order status changes never fail because of push config.
 */
class FcmService
{
    public function sendToUser(int $userId, string $title, string $body, array $data = [], ?int $orderId = null): void
    {
        NotificationLog::create([
            'user_id' => $userId,
            'order_id' => $orderId,
            'title' => $title,
            'body' => $body,
            'data' => $data,
            'sent_at' => now(),
        ]);

        $tokens = DeviceToken::where('user_id', $userId)->pluck('token')->all();
        if (empty($tokens)) {
            Log::info('FCM: no device tokens for user', ['user_id' => $userId]);
            return;
        }

        if (! config('firebase.messaging_enabled', true) || ! file_exists(config('firebase.credentials'))) {
            Log::info('FCM: Firebase not configured, notification logged only', [
                'user_id' => $userId,
                'title' => $title,
                'tokens' => count($tokens),
            ]);
            return;
        }

        try {
            $factory = new \Kreait\Firebase\Factory()
                ->withServiceAccount(config('firebase.credentials'))
                ->withProjectId(config('firebase.project_id'));

            $messaging = $factory->createMessaging();

            foreach ($tokens as $token) {
                try {
                    $message = \Kreait\Firebase\Messaging\CloudMessage::withTarget(
                        'device',
                        $token
                    )->withNotification([
                        'title' => $title,
                        'body' => $body,
                    ])->withData(array_map('strval', $data));

                    $messaging->send($message);
                } catch (\Throwable $e) {
                    Log::warning('FCM send failed for token', ['error' => $e->getMessage()]);
                    // Prune dead tokens.
                    DeviceToken::where('token', $token)->delete();
                }
            }
        } catch (\Throwable $e) {
            Log::error('FCM setup failed', ['error' => $e->getMessage()]);
        }
    }

    public function sendOrderStatus(int $userId, int $orderId, string $trackingNo, string $status): void
    {
        $messages = [
            'Placed' => 'Your order has been placed.',
            'Confirmed' => 'Your order is confirmed.',
            'Out for Delivery' => 'Your water can is out for delivery.',
            'Delivered' => 'Your order has been delivered.',
            'Cancelled' => 'Your order has been cancelled.',
        ];

        $body = $messages[$status] ?? "Order {$trackingNo} status: {$status}";

        $this->sendToUser($userId, 'Surya Water Can', $body, [
            'type' => 'order_status',
            'order_id' => (string) $orderId,
            'tracking_no' => $trackingNo,
            'status' => $status,
        ], $orderId);
    }
}
