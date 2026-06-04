<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Message
{
    private ?int $id;
    private ?int $fromUserId;
    private ?int $toUserId;
    private ?int $appointmentId;
    private ?string $message;
    private ?int $isRead;
    private ?string $createdAt;
    
    public function __construct(
        ?int $id = null,
        ?int $fromUserId = null,
        ?int $toUserId = null,
        ?int $appointmentId = null,
        ?string $message = null,
        ?int $isRead = 0,
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->fromUserId = $fromUserId;
        $this->toUserId = $toUserId;
        $this->appointmentId = $appointmentId;
        $this->message = $message;
        $this->isRead = $isRead;
        $this->createdAt = $createdAt;
    }
    
    public function save(): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO messages (from_user_id, to_user_id, appointment_id, message, is_read)
            VALUES (?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $this->fromUserId,
            $this->toUserId,
            $this->appointmentId,
            $this->message,
            $this->isRead
        ]);
    }
    
    public static function getConversation(int $userId1, int $userId2, ?int $appointmentId = null): array
    {
        $pdo = Database::getConnection();
        
        if ($appointmentId) {
            $stmt = $pdo->prepare("
                SELECT m.*, u.name as from_name 
                FROM messages m
                JOIN users u ON m.from_user_id = u.id
                WHERE (from_user_id = ? AND to_user_id = ?)
                   OR (from_user_id = ? AND to_user_id = ?)
                AND appointment_id = ?
                ORDER BY created_at ASC
            ");
            $stmt->execute([$userId1, $userId2, $userId2, $userId1, $appointmentId]);
        } else {
            $stmt = $pdo->prepare("
                SELECT m.*, u.name as from_name 
                FROM messages m
                JOIN users u ON m.from_user_id = u.id
                WHERE (from_user_id = ? AND to_user_id = ?)
                   OR (from_user_id = ? AND to_user_id = ?)
                ORDER BY created_at ASC
            ");
            $stmt->execute([$userId1, $userId2, $userId2, $userId1]);
        }
        
        return $stmt->fetchAll();
    }
    
    public static function markAsRead(int $messageId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ?");
        $stmt->execute([$messageId]);
    }
}