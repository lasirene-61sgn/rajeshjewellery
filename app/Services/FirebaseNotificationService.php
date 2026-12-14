<?php

namespace App\Services;

use App\Models\Craftsman;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Exception\Messaging\NotFound;
use Kreait\Firebase\Messaging\AndroidConfig;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Throwable;

class FirebaseNotificationService
{
    /**
     * Dispatch a push notification after the HTTP response when a single work order is allocated or reallocated.
     */
    public function notifyWorkOrderAllocated(WorkOrder $workOrder, bool $isReallocated = false): void
    {
        if (! $workOrder->craftsman_id) {
            return;
        }

        $title = $isReallocated ? 'Work Order Reallocated' : 'New Work Order Allocated';
        $productSuffix = $workOrder->product_name ? " ({$workOrder->product_name})" : '';
        $body = "Work Order {$workOrder->work_order_no}{$productSuffix} has been allocated to you.";

        $data = [
            'type'                => $isReallocated ? 'work_order_reallocated' : 'work_order_allocated',
            'work_order_id'       => (string) $workOrder->id,
            'work_order_no'       => (string) $workOrder->work_order_no,
            'craftsman_serial_no' => (string) ($workOrder->craftsman_serial_no ?? ''),
            'count'               => '1',
        ];

        $this->dispatchAfterResponse((int) $workOrder->craftsman_id, $title, $body, $data);
    }

    /**
     * Dispatch a single summary push notification after the HTTP response for bulk or auto-assigned work orders.
     */
    public function notifyBulkWorkOrdersAllocated(int $craftsmanId, int $count, string $source = 'bulk'): void
    {
        if ($count <= 0) {
            return;
        }

        $title = $count === 1 ? 'New Work Order Allocated' : 'New Work Orders Allocated';
        $body = $count === 1
            ? '1 new work order has been allocated to you.'
            : "{$count} new work orders have been allocated to you.";

        $data = [
            'type'  => $source === 'auto_assign' ? 'work_orders_auto_assigned' : 'work_orders_bulk_allocated',
            'count' => (string) $count,
        ];

        $this->dispatchAfterResponse($craftsmanId, $title, $body, $data);
    }

    /**
     * Queue notification delivery to run immediately after the HTTP response is sent.
     *
     * @param array<string, scalar|null> $data
     */
    public function dispatchAfterResponse(int $craftsmanId, string $title, string $body, array $data = []): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        dispatch(function () use ($craftsmanId, $title, $body, $data): void {
            app(self::class)->sendToCraftsman($craftsmanId, $title, $body, $data);
        })->afterResponse();
    }

    /**
     * Send an FCM push notification to a craftsman's registered device token.
     *
     * @param array<string, scalar|null> $data
     */
    public function sendToCraftsman(int $craftsmanId, string $title, string $body, array $data = []): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        $craftsman = Craftsman::find($craftsmanId);
        if (! $craftsman || empty($craftsman->fcm_token)) {
            return false;
        }

        if (! class_exists(CloudMessage::class)) {
            Log::warning('Firebase SDK not installed. Run "composer require kreait/laravel-firebase" to enable push notifications.');

            return false;
        }

        $messaging = $this->resolveMessaging();
        if (! $messaging) {
            return false;
        }

        $stringData = array_map(
            static fn (mixed $value): string => (string) ($value ?? ''),
            $data
        );

        try {
            $message = CloudMessage::new()
                ->withToken($craftsman->fcm_token)
                ->withNotification(Notification::create($title, $body))
                ->withData($stringData)
                ->withAndroidConfig(AndroidConfig::fromArray([
                    'priority'     => 'high',
                    'notification' => [
                        'sound' => 'default',
                    ],
                ]));

            $messaging->send($message);

            return true;
        } catch (NotFound $e) {
            // Clear unregistered/expired token so future allocations skip dead devices cleanly
            $craftsman->forceFill(['fcm_token' => null])->save();

            Log::warning('Cleared expired/unregistered FCM token for craftsman.', [
                'craftsman_id' => $craftsman->id,
                'error'        => $e->getMessage(),
            ]);

            return false;
        } catch (Throwable $e) {
            Log::error('Failed to send Firebase push notification to craftsman.', [
                'craftsman_id' => $craftsman->id,
                'error'        => $e->getMessage(),
            ]);

            return false;
        }
    }

    protected function isEnabled(): bool
    {
        return (bool) config('services.firebase.enabled', true);
    }

    protected function resolveMessaging(): ?Messaging
    {
        if (! interface_exists(Messaging::class)) {
            return null;
        }

        if (! app()->bound(Messaging::class) && ! $this->hasCredentialsFile()) {
            Log::warning('Firebase credentials file is missing or not configured in FIREBASE_CREDENTIALS.');

            return null;
        }

        try {
            return app(Messaging::class);
        } catch (Throwable $e) {
            Log::error('Unable to initialize Firebase Messaging client.', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    protected function hasCredentialsFile(): bool
    {
        $configuredPath = config('services.firebase.credentials')
            ?: config('firebase.projects.app.credentials');

        if (! is_string($configuredPath) || trim($configuredPath) === '') {
            return false;
        }

        return is_file($configuredPath) || is_file(base_path($configuredPath));
    }
}
