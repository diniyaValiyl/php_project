<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class Appointment
{
    private ?int $id;
    private ?int $userId;
    private ?int $doctorId;
    private ?string $date;
    private ?string $time;
    private ?string $status;
    private ?string $createdAt;
    public ?string $doctorName;
    public ?string $userName;

    public function __construct(
        ?int $id = null,
        ?int $userId = null,
        ?int $doctorId = null,
        ?string $date = null,
        ?string $time = null,
        ?string $status = 'confirmed',
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->doctorId = $doctorId;
        $this->date = $date;
        $this->time = $time;
        $this->status = $status;
        $this->createdAt = $createdAt;
        $this->doctorName = null;
        $this->userName = null;
    }

    public function save(): bool
    {
        $pdo = Database::getConnection();

        if ($this->id) {
            $stmt = $pdo->prepare(
                "UPDATE appointments SET status = :status WHERE id = :id"
            );
            return $stmt->execute([':id' => $this->id, ':status' => $this->status]);
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO appointments (user_id, doctor_id, date, time, status) 
                VALUES (:user_id, :doctor_id, :date, :time, :status)"
            );
            $result = $stmt->execute([
                ':user_id' => $this->userId,
                ':doctor_id' => $this->doctorId,
                ':date' => $this->date,
                ':time' => $this->time,
                ':status' => $this->status
            ]);
            if ($result) {
                $this->id = (int)$pdo->lastInsertId();
            }
            return $result;
        }
    }

    public function delete(): bool
    {
        if (!$this->id) {
            return false;
        }
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = :id");
        return $stmt->execute([':id' => $this->id]);
    }

    public static function all(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query(
            "SELECT a.*, d.name as doctor_name, u.name as user_name 
            FROM appointments a 
            LEFT JOIN doctors d ON a.doctor_id = d.id 
            LEFT JOIN users u ON a.user_id = u.id 
            ORDER BY a.created_at DESC"
        );
        $rows = $stmt->fetchAll();

        $appointments = [];
        foreach ($rows as $row) {
            $app = new Appointment(
                (int)$row['id'],
                (int)$row['user_id'],
                (int)$row['doctor_id'],
                $row['date'],
                $row['time'],
                $row['status'],
                $row['created_at']
            );
            $app->doctorName = $row['doctor_name'];
            $app->userName = $row['user_name'];
            $appointments[] = $app;
        }
        return $appointments;
    }

    public static function findByUser(int $userId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT a.*, d.name as doctor_name 
            FROM appointments a 
            LEFT JOIN doctors d ON a.doctor_id = d.id 
            WHERE a.user_id = :user_id 
            ORDER BY a.created_at DESC"
        );
        $stmt->execute([':user_id' => $userId]);
        $rows = $stmt->fetchAll();

        $appointments = [];
        foreach ($rows as $row) {
            $app = new Appointment(
                (int)$row['id'],
                (int)$row['user_id'],
                (int)$row['doctor_id'],
                $row['date'],
                $row['time'],
                $row['status'],
                $row['created_at']
            );
            $app->doctorName = $row['doctor_name'];
            $appointments[] = $app;
        }
        return $appointments;
    }

    public static function find(int $id): ?Appointment
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT a.*, d.name as doctor_name 
            FROM appointments a 
            LEFT JOIN doctors d ON a.doctor_id = d.id 
            WHERE a.id = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if ($row) {
            $app = new Appointment(
                (int)$row['id'],
                (int)$row['user_id'],
                (int)$row['doctor_id'],
                $row['date'],
                $row['time'],
                $row['status'],
                $row['created_at']
            );
            $app->doctorName = $row['doctor_name'];
            return $app;
        }
        return null;
    }

    public static function isTimeBooked(int $doctorId, string $date, string $time): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM appointments 
            WHERE doctor_id = :doctor_id 
            AND date = :date 
            AND time = :time 
            AND status = 'confirmed'"
        );
        $stmt->execute([
            ':doctor_id' => $doctorId,
            ':date' => $date,
            ':time' => $time
        ]);
        return $stmt->fetchColumn() > 0;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function getDoctorId(): ?int
    {
        return $this->doctorId;
    }

    public function getDate(): ?string
    {
        return $this->date;
    }

    public function getTime(): ?string
    {
        return $this->time;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }
}
