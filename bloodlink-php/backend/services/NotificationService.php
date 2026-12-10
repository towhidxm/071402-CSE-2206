<?php

require_once dirname(__DIR__) . '/repositories/NotificationRepository.php';

/** Notification operations shared by business workflows and HTTP controllers. */
final class NotificationService
{
    private NotificationRepository $repository;

    public function __construct(NotificationRepository $repository)
    {
        $this->repository = $repository;
    }

    public function notifyUser(int $userId, int $requestId, string $type, string $message): void
    {
        $this->repository->createForUser($userId, $requestId, $type, $message);
    }

    public function notifyInstitution(int $institutionId, int $requestId, string $type, string $message): void
    {
        $this->repository->createForInstitution($institutionId, $requestId, $type, $message);
    }

    public function userNotifications(int $userId, int $limit = 50): array
    {
        return [
            'notifications' => $this->repository->listForUser($userId, $limit),
            'unread' => $this->repository->unreadCountForUser($userId),
        ];
    }

    public function unreadUserNotificationCount(int $userId): int
    {
        return $this->repository->unreadCountForUser($userId);
    }

    public function markUserNotificationRead(int $notificationId, int $userId): void
    {
        $this->repository->markForUser($notificationId, $userId);
    }

    public function markAllUserNotificationsRead(int $userId): void
    {
        $this->repository->markAllForUser($userId);
    }

    public function institutionNotifications(int $institutionId, int $limit = 20): array
    {
        return $this->repository->listForInstitution($institutionId, $limit);
    }

    public function unreadInstitutionNotificationCount(int $institutionId): int
    {
        return $this->repository->unreadCountForInstitution($institutionId);
    }

    public function markInstitutionNotificationRead(int $notificationId, int $institutionId): void
    {
        $this->repository->markForInstitution($notificationId, $institutionId);
    }
}
