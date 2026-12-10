<?php

/** HTTP boundary for notification endpoints; response shapes remain API-compatible. */
final class NotificationController
{
    public function userIndex(): void
    {
        $user = require_personal();
        json_out(notification_service()->userNotifications((int) $user['user_id']));
    }

    public function markUserRead(int $notificationId): void
    {
        $user = require_personal();
        notification_service()->markUserNotificationRead($notificationId, (int) $user['user_id']);
        json_out(['ok' => true]);
    }

    public function markAllUserRead(): void
    {
        $user = require_personal();
        notification_service()->markAllUserNotificationsRead((int) $user['user_id']);
        json_out(['ok' => true]);
    }

    public function markInstitutionRead(int $notificationId): void
    {
        $institution = require_institution();
        notification_service()->markInstitutionNotificationRead($notificationId, (int) $institution['institution_id']);
        json_out(['ok' => true]);
    }
}
