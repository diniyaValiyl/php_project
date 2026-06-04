<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use App\Core\Config;

class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $config = Config::getInstance();
            $dbPath = __DIR__ . '/../../' . ($config->get('DB_PATH') ?? 'database/kpv_project.db');
            $dbDir = dirname($dbPath);

            if (!is_dir($dbDir)) {
                mkdir($dbDir, 0777, true);
            }

            $isNewDb = !file_exists($dbPath);

            try {
                self::$connection = new PDO("sqlite:{$dbPath}");
                self::$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

                if ($isNewDb) {
                    self::createTables();
                    self::seedDoctors();
                }
            } catch (PDOException $e) {
                $config->logError($e->getMessage());
                throw new \Exception("Ошибка БД: " . $e->getMessage());
            }
        }

        return self::$connection;
    }

    private static function createTables(): void
    {
        self::$connection->exec("
            CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT UNIQUE NOT NULL,
                phone TEXT UNIQUE NOT NULL,
                password TEXT NOT NULL,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            )
        ");

        self::$connection->exec("
            CREATE TABLE doctors (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                specialization TEXT NOT NULL,
                experience INTEGER NOT NULL
            )
        ");

        self::$connection->exec("
            CREATE TABLE appointments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                doctor_id INTEGER NOT NULL,
                date TEXT NOT NULL,
                time TEXT NOT NULL,
                status TEXT DEFAULT 'confirmed',
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
            )
        ");
    }

    private static function seedDoctors(): void
    {
        $doctors = [
            ['name' => 'Эргашев А.Р.', 'specialization' => 'Хирург-имплантолог', 'experience' => 15],
            ['name' => 'Валиуллина Л.Н.', 'specialization' => 'Ортодонт', 'experience' => 12],
            ['name' => 'Вильданов Р.Ш.', 'specialization' => 'Терапевт-стоматолог', 'experience' => 20],
            ['name' => 'Гарифуллина А.М.', 'specialization' => 'Детский стоматолог', 'experience' => 8],
        ];

        $stmt = self::$connection->prepare(
            "INSERT INTO doctors (name, specialization, experience) VALUES (:name, :specialization, :experience)"
        );

        foreach ($doctors as $doctor) {
            $stmt->execute([
                ':name' => $doctor['name'],
                ':specialization' => $doctor['specialization'],
                ':experience' => $doctor['experience']
            ]);
        }
    }
}
