<?php
declare(strict_types=1);

namespace CareerPulse\Controllers;

final class NotificationController extends DatabaseController
{
    public function index(): void
    {
        AuthController::requireRole('user');
        $this->render('front', 'notifications', 'Mes notifications', 'notifications', [
            'notifications' => RewardNotifications::recent($this->db, (int) $_SESSION['user_id']),
        ]);
    }

    public function readAll(): void
    {
        AuthController::requireRole('user');
        if ($this->postIsValid()) {
            RewardNotifications::markAllRead($this->db, (int) $_SESSION['user_id']);
        }
        redirect_to('notifications');
    }

    public function count(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (!AuthController::hasRole('user')) {
            http_response_code(401);
            echo json_encode(['unread' => 0]);
            return;
        }
        echo json_encode(['unread' => RewardNotifications::unreadCount($this->db, (int) $_SESSION['user_id'])]);
    }
}
