<?php

use PHPUnit\Framework\TestCase;
use App\Models\Appointment;
use App\Core\Database;

class AppointmentTest extends TestCase
{
    private static $pdo;
    private static $originalConnection;
    
    public static function setUpBeforeClass(): void
    {
        self::$pdo = new PDO('sqlite::memory:');
        self::$pdo->exec("
            CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT UNIQUE NOT NULL,
                phone TEXT UNIQUE NOT NULL,
                password TEXT NOT NULL
            )
        ");
        self::$pdo->exec("
            CREATE TABLE doctors (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                specialization TEXT NOT NULL,
                experience INTEGER NOT NULL
            )
        ");
        self::$pdo->exec("
            CREATE TABLE appointments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                doctor_id INTEGER NOT NULL,
                date TEXT NOT NULL,
                time TEXT NOT NULL,
                status TEXT DEFAULT 'confirmed',
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        $reflection = new ReflectionClass(Database::class);
        $property = $reflection->getProperty('connection');
        $property->setAccessible(true);
        self::$originalConnection = $property->getValue();
        $property->setValue(null, self::$pdo);
        
        // Добавляем тестовые данные
        self::$pdo->exec("INSERT INTO users (id, name, email, phone, password) VALUES (1, 'Test User', 'test@test.com', '+79991112233', 'hash')");
        self::$pdo->exec("INSERT INTO doctors (id, name, specialization, experience) VALUES (1, 'Test Doctor', 'Terapevt', 10)");
    }
    
    public static function tearDownAfterClass(): void
    {
        $reflection = new ReflectionClass(Database::class);
        $property = $reflection->getProperty('connection');
        $property->setAccessible(true);
        $property->setValue(null, self::$originalConnection);
    }
    
    protected function tearDown(): void
    {
        self::$pdo->exec("DELETE FROM appointments");
    }
    
    public function testSaveAppointment(): void
    {
        $appointment = new Appointment(null, 1, 1, '2026-06-15', '10:00', 'confirmed');
        $result = $appointment->save();
        
        $this->assertTrue($result);
        $this->assertNotNull($appointment->getId());
    }
    
    public function testFindAppointmentById(): void
    {
        self::$pdo->exec("INSERT INTO appointments (id, user_id, doctor_id, date, time, status) VALUES (10, 1, 1, '2026-06-15', '10:00', 'confirmed')");
        
        $appointment = Appointment::find(10);
        
        $this->assertNotNull($appointment);
        $this->assertEquals('2026-06-15', $appointment->getDate());
        $this->assertEquals('10:00', $appointment->getTime());
        $this->assertEquals('confirmed', $appointment->getStatus());
    }
    
    public function testFindAllAppointments(): void
    {
        self::$pdo->exec("INSERT INTO appointments (user_id, doctor_id, date, time) VALUES (1, 1, '2026-06-15', '10:00')");
        self::$pdo->exec("INSERT INTO appointments (user_id, doctor_id, date, time) VALUES (1, 1, '2026-06-16', '11:00')");
        
        $appointments = Appointment::all();
        
        $this->assertCount(2, $appointments);
    }
    
    public function testFindAppointmentsByUser(): void
    {
        self::$pdo->exec("INSERT INTO appointments (user_id, doctor_id, date, time) VALUES (1, 1, '2026-06-15', '10:00')");
        self::$pdo->exec("INSERT INTO appointments (user_id, doctor_id, date, time) VALUES (1, 1, '2026-06-16', '11:00')");
        
        $appointments = Appointment::findByUser(1);
        
        $this->assertCount(2, $appointments);
    }
    
    public function testUpdateAppointmentStatus(): void
    {
        self::$pdo->exec("INSERT INTO appointments (id, user_id, doctor_id, date, time, status) VALUES (5, 1, 1, '2026-06-15', '10:00', 'confirmed')");
        
        $appointment = Appointment::find(5);
        $appointment->setStatus('cancelled');
        $appointment->save();
        
        $updated = Appointment::find(5);
        $this->assertEquals('cancelled', $updated->getStatus());
    }
    
    public function testDeleteAppointment(): void
    {
        self::$pdo->exec("INSERT INTO appointments (id, user_id, doctor_id, date, time) VALUES (7, 1, 1, '2026-06-15', '10:00')");
        
        $appointment = Appointment::find(7);
        $result = $appointment->delete();
        
        $this->assertTrue($result);
        
        $deleted = Appointment::find(7);
        $this->assertNull($deleted);
    }
    
    public function testIsTimeBooked(): void
    {
        self::$pdo->exec("INSERT INTO appointments (user_id, doctor_id, date, time, status) VALUES (1, 1, '2026-06-15', '10:00', 'confirmed')");
        
        $isBooked = Appointment::isTimeBooked(1, '2026-06-15', '10:00');
        $isNotBooked = Appointment::isTimeBooked(1, '2026-06-15', '11:00');
        
        $this->assertTrue($isBooked);
        $this->assertFalse($isNotBooked);
    }
    
    public function testGetDoctorName(): void
    {
        self::$pdo->exec("INSERT INTO appointments (id, user_id, doctor_id, date, time) VALUES (8, 1, 1, '2026-06-15', '10:00')");
        
        $appointment = Appointment::find(8);
        
        $this->assertEquals('Test Doctor', $appointment->doctorName);
    }
}