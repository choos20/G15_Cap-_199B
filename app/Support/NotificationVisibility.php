<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Schema;

final class NotificationVisibility
{
    public static function query(User $user)
    {
        $query = $user->notifications();

        if (Schema::hasTable('notifications') && Schema::hasColumn('notifications', 'dismissed_at')) {
            $query->whereNull('dismissed_at');
        }

        return $query;
    }

    public static function unreadCount(User $user): int
    {
        return self::query($user)->whereNull('read_at')->count();
    }

    public static function hasAny(User $user): bool
    {
        return self::query($user)->exists();
    }

    public static function supportsDismissal(): bool
    {
        return Schema::hasTable('notifications')
            && Schema::hasColumn('notifications', 'dismissed_at');
    }

    public static function isDismissible(DatabaseNotification $notification): bool
    {
        $data = is_array($notification->data ?? null) ? $notification->data : [];
        $category = strtolower((string) data_get($data, 'category', ''));
        $type = strtolower((string) data_get($data, 'type', $notification->type ?? ''));
        $severity = strtolower((string) data_get($data, 'severity', ''));
        $status = strtolower((string) data_get($data, 'status', ''));

        $requiresAcknowledgment = (bool) data_get($data, 'requires_acknowledgment', false)
            || (bool) data_get($data, 'mandatory_acknowledgment', false)
            || data_get($data, 'dismissible', true) === false;
        $isSecurityAlert = (bool) data_get($data, 'security_alert', false)
            || in_array($category, ['security', 'security_alert'], true)
            || str_contains($type, 'security');
        $isCritical = (bool) data_get($data, 'critical', false)
            || in_array($severity, ['critical', 'high'], true);
        $isResolved = filled(data_get($data, 'resolved_at'))
            || in_array($status, ['resolved', 'closed'], true);

        return ! $requiresAcknowledgment
            && ! ($isSecurityAlert && $isCritical && ! $isResolved);
    }
}
