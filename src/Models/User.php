<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class User
{
    private ?int $id;
    private ?string $name;
    private ?string $email;
    private ?string $phone;
    private ?string $password;
    private ?string $createdAt;

    public function __construct(
        ?int $id = null,
        ?string $name = null,
        ?string $email = null,
        ?string $phone = null,
        ?string $password = null,
        ?string $createdAt = null
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->email = $email;
        $this->phone = $phone;
        $this->password = $password;
        $this->createdAt = $createdAt;
    }

    public function save(): bool
    {
        $pdo = Database::getConnection();

        if ($this->id) {
            $stmt = $pdo->prepare(
                "UPDATE users SET name = :name, email = :email, phone = :phone WHERE id = :id"
            );
            return $stmt->execute([
                ':id' => $this->id,
                ':name' => $this->name,
                ':email' => $this->email,
                ':phone' => $this->phone
            ]);
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO users (name, email, phone, password) 
                VALUES (:name, :email, :phone, :password)"
            );
            $result = $stmt->execute([
                ':name' => $this->name,
                ':email' => $this->email,
                ':phone' => $this->phone,
                ':password' => password_hash($this->password, PASSWORD_DEFAULT)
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
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute([':id' => $this->id]);
    }

    public static function find(int $id): ?User
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if ($row) {
            return new User(
                (int)$row['id'],
                $row['name'],
                $row['email'],
                $row['phone'],
                null,
                $row['created_at']
            );
        }
        return null;
    }

    public static function findByEmail(string $email): ?User
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();

        if ($row) {
            return new User(
                (int)$row['id'],
                $row['name'],
                $row['email'],
                $row['phone'],
                $row['password'],
                $row['created_at']
            );
        }
        return null;
    }

    public static function findByPhone(string $phone): ?User
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE phone = :phone");
        $stmt->execute([':phone' => $phone]);
        $row = $stmt->fetch();

        if ($row) {
            return new User(
                (int)$row['id'],
                $row['name'],
                $row['email'],
                $row['phone'],
                $row['password'],
                $row['created_at']
            );
        }
        return null;
    }

    public static function all(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT * FROM users");
        $rows = $stmt->fetchAll();

        $users = [];
        foreach ($rows as $row) {
            $users[] = new User(
                (int)$row['id'],
                $row['name'],
                $row['email'],
                $row['phone'],
                null,
                $row['created_at']
            );
        }
        return $users;
    }

    public function verifyPassword(string $password): bool
    {
        return password_verify($password, $this->password);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }
}