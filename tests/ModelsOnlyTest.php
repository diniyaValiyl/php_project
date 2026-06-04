<?php

use PHPUnit\Framework\TestCase;
use App\Models\User;
use App\Models\Doctor;
use App\Models\Appointment;
use App\Core\Database;

final class ModelsOnlyTest extends TestCase
{
    private static $pdo;
    
    public static function setUpBeforeClass(): void
    {
        self::$pdo = new PDO('sqlite::memory:');
        self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        self::$pdo->exec("
            CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT UNIQUE NOT NULL,
                phone TEXT UNIQUE NOT NULL,
                password TEXT NOT NULL,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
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
        
        self::$pdo->exec("
            INSERT INTO doctors (name, specialization, experience) VALUES 
            ('Test Doctor 1', 'Surgeon', 10),
            ('Test Doctor 2', 'Therapist', 5)
        ");
        
        $reflection = new ReflectionClass(Database::class);
        $prop = $reflection->getProperty('connection');
        $prop->setAccessible(true);
        $prop->setValue(null, self::$pdo);
    }
    
    protected function tearDown(): void
    {
        self::$pdo->exec("DELETE FROM appointments");
        self::$pdo->exec("DELETE FROM users");
    }
    
    public function testUserCreateAndRead()
    {
        $user = new User(null, 'Test User', 'test@mail.com', '+79991234567', 'password');
        $this->assertTrue($user->save());
        $id = $user->getId();
        
        $found = User::find($id);
        $this->assertEquals('Test User', $found->getName());
        
        $foundByEmail = User::findByEmail('test@mail.com');
        $this->assertNotNull($foundByEmail);
        
        $foundByPhone = User::findByPhone('+79991234567');
        $this->assertNotNull($foundByPhone);
        
        $this->assertTrue($found->delete());
        $this->assertNull(User::find($id));
    }
    
    public function testDoctorRead()
    {
        $doctors = Doctor::all();
        $this->assertCount(2, $doctors);
        
        $doctor = Doctor::find(1);
        $this->assertEquals('Test Doctor 1', $doctor->getName());
        $this->assertEquals('Surgeon', $doctor->getSpecialization());
        $this->assertEquals(10, $doctor->getExperience());
        $this->assertIsString($doctor->getImage());
        $this->assertIsArray($doctor->getScheduleForDay('Monday'));
        $this->assertIsString($doctor->getScheduleText());
    }
    
    public function testAppointmentCreateAndRead()
    {
        $user = new User(null, 'App User', 'app@mail.com', '+79991111111', 'pass');
        $user->save();
        
        $app = new Appointment(null, $user->getId(), 1, '2026-12-25', '14:00', 'confirmed');
        $this->assertTrue($app->save());
        $id = $app->getId();
        
        $found = Appointment::find($id);
        $this->assertEquals('2026-12-25', $found->getDate());
        $this->assertEquals('14:00', $found->getTime());
        $this->assertEquals('confirmed', $found->getStatus());
        
        $found->setStatus('cancelled');
        $this->assertTrue($found->save());
        
        $updated = Appointment::find($id);
        $this->assertEquals('cancelled', $updated->getStatus());
        
        $this->assertTrue($updated->delete());
        $this->assertNull(Appointment::find($id));
    }
    
    public function testIsTimeBooked()
    {
        $user = new User(null, 'Book User', 'book@mail.com', '+79992222222', 'pass');
        $user->save();
        
        $app = new Appointment(null, $user->getId(), 1, '2026-12-30', '15:00', 'confirmed');
        $app->save();
        
        $this->assertTrue(Appointment::isTimeBooked(1, '2026-12-30', '15:00'));
        $this->assertFalse(Appointment::isTimeBooked(1, '2026-12-30', '16:00'));
    }
    
    public function testFindByUser()
    {
        $user = new User(null, 'Multi User', 'multi@mail.com', '+79993333333', 'pass');
        $user->save();
        
        for ($i = 1; $i <= 3; $i++) {
            $app = new Appointment(null, $user->getId(), 1, '2026-12-2' . $i, '10:00', 'confirmed');
            $app->save();
        }
        
        $apps = Appointment::findByUser($user->getId());
        $this->assertCount(3, $apps);
    }
}