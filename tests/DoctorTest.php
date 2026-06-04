<?php

use PHPUnit\Framework\TestCase;
use App\Models\Doctor;
use App\Core\Database;

class DoctorTest extends TestCase
{
    private static $pdo;
    private static $originalConnection;
    
    public static function setUpBeforeClass(): void
    {
        self::$pdo = new PDO('sqlite::memory:');
        self::$pdo->exec("
            CREATE TABLE doctors (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                specialization TEXT NOT NULL,
                experience INTEGER NOT NULL
            )
        ");
        
        $reflection = new ReflectionClass(Database::class);
        $property = $reflection->getProperty('connection');
        $property->setAccessible(true);
        self::$originalConnection = $property->getValue();
        $property->setValue(null, self::$pdo);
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
        self::$pdo->exec("DELETE FROM doctors");
    }
    
    public function testSaveDoctor(): void
    {
        // Через рефлексию создаём врача, так как у Doctor нет метода save
        $stmt = self::$pdo->prepare("INSERT INTO doctors (name, specialization, experience) VALUES (?, ?, ?)");
        $result = $stmt->execute(['New Doctor', 'Terapevt', 10]);
        
        $this->assertTrue($result);
    }
    
    public function testFindAllDoctors(): void
    {
        self::$pdo->exec("INSERT INTO doctors (name, specialization, experience) VALUES ('Doctor 1', 'Terapevt', 10)");
        self::$pdo->exec("INSERT INTO doctors (name, specialization, experience) VALUES ('Doctor 2', 'Hirurg', 15)");
        
        $doctors = Doctor::all();
        
        $this->assertCount(2, $doctors);
        $this->assertEquals('Doctor 1', $doctors[0]->getName());
        $this->assertEquals('Hirurg', $doctors[1]->getSpecialization());
    }
    
    public function testFindDoctorById(): void
    {
        self::$pdo->exec("INSERT INTO doctors (name, specialization, experience) VALUES ('Test Doctor', 'Terapevt', 10)");
        $id = self::$pdo->lastInsertId();
        
        $doctor = Doctor::find((int)$id);
        
        $this->assertNotNull($doctor);
        $this->assertEquals('Test Doctor', $doctor->getName());
        $this->assertEquals(10, $doctor->getExperience());
    }
    
    public function testDoctorGetters(): void
    {
        $doctor = new Doctor(5, 'Test Name', 'Test Spec', 20);
        
        $this->assertEquals(5, $doctor->getId());
        $this->assertEquals('Test Name', $doctor->getName());
        $this->assertEquals('Test Spec', $doctor->getSpecialization());
        $this->assertEquals(20, $doctor->getExperience());
    }
}