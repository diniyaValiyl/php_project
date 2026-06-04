<?php

use PHPUnit\Framework\TestCase;
use App\Models\User;
use App\Core\Database;

class UserTest extends TestCase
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
                password TEXT NOT NULL,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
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
        self::$pdo->exec("DELETE FROM users");
    }
    
    public function testCreateUser()
    {
        $user = new User(null, 'Test User', 'test@example.com', '+79991234567', 'password123');
        $result = $user->save();
        
        $this->assertTrue($result);
        $this->assertNotNull($user->getId());
    }
    
    public function testFindUserById()
    {
        $user = new User(null, 'Find Me', 'find@example.com', '+79991112233', 'pass123');
        $user->save();
        $id = $user->getId();
        
        $found = User::find($id);
        
        $this->assertNotNull($found);
        $this->assertEquals('Find Me', $found->getName());
    }
    
    public function testGetEmail()
    {
        $user = new User(1, 'Test', 'test@email.com', '+79991234567', 'hash', '2024-01-01');
        
        $this->assertEquals('test@email.com', $user->getEmail());
    }
    
    public function testGetPhone()
    {
        $user = new User(1, 'Test', 'test@email.com', '+79991234567', 'hash', '2024-01-01');
        
        $this->assertEquals('+79991234567', $user->getPhone());
    }
    
    public function testGetCreatedAt()
    {
        $user = new User(1, 'Test', 'test@email.com', '+79991234567', 'hash', '2024-01-01 12:00:00');
        
        $this->assertEquals('2024-01-01 12:00:00', $user->getCreatedAt());
    }
    

    
    public function testUpdateUser()
    {
        $user = new User(null, 'Original Name', 'update@example.com', '+79991112244', 'pass123');
        $user->save();
        $id = $user->getId();
        
        $found = User::find($id);
        $reflection = new ReflectionClass($found);
        $prop = $reflection->getProperty('name');
        $prop->setAccessible(true);
        $prop->setValue($found, 'Updated Name');
        
        $result = $found->save();
        
        $this->assertTrue($result);
        
        $updated = User::find($id);
        $this->assertEquals('Updated Name', $updated->getName());
    }
    
    public function testFindByEmail()
    {
        $user = new User(null, 'Email Test', 'unique@example.com', '+79991112255', 'pass123');
        $user->save();
        
        $found = User::findByEmail('unique@example.com');
        
        $this->assertNotNull($found);
        $this->assertEquals('Email Test', $found->getName());
    }
    
    public function testFindByPhone()
    {
        $user = new User(null, 'Phone Test', 'phone@example.com', '+79991112266', 'pass123');
        $user->save();
        
        $found = User::findByPhone('+79991112266');
        
        $this->assertNotNull($found);
        $this->assertEquals('Phone Test', $found->getName());
    }
    
    public function testFindAllUsers()
    {
        self::$pdo->exec("DELETE FROM users");
        
        for ($i = 1; $i <= 3; $i++) {
            $user = new User(null, "User $i", "user$i@example.com", "+7999111227$i", 'pass123');
            $user->save();
        }
        
        $users = User::all();
        
        $this->assertCount(3, $users);
    }
    
    public function testDeleteUser()
    {
        $user = new User(null, 'Delete Me', 'delete@example.com', '+79991112288', 'pass123');
        $user->save();
        $id = $user->getId();
        
        $result = $user->delete();
        
        $this->assertTrue($result);
        
        $deleted = User::find($id);
        $this->assertNull($deleted);
    }
    
    public function testVerifyPassword()
    {
        $password = 'secretPassword123';
        $user = new User(null, 'Pass Test', 'pass@example.com', '+79991112299', $password);
        $user->save();
        
        $found = User::findByEmail('pass@example.com');
        
        $this->assertNotNull($found);
        $this->assertTrue($found->verifyPassword($password));
        $this->assertFalse($found->verifyPassword('wrongpassword'));
    }
    
    public function testGetId()
    {
        $user = new User(99, 'Test', 'test@example.com', '+79991234567', 'hash', '2024-01-01');
        
        $this->assertEquals(99, $user->getId());
    }
    
    public function testGetName()
    {
        $user = new User(1, 'Test Name', 'test@example.com', '+79991234567', 'hash', '2024-01-01');
        
        $this->assertEquals('Test Name', $user->getName());
    }
    
    public function testConstructorWithoutId()
    {
        $user = new User(null, 'New User', 'new@example.com', '+79991113333', 'pass123');
        
        $this->assertNull($user->getId());
        $this->assertEquals('New User', $user->getName());
        $this->assertEquals('new@example.com', $user->getEmail());
    }
    
    public function testFindNonExistentUser()
    {
        $user = User::find(99999);
        $this->assertNull($user);
        
        $user = User::findByEmail('nonexistent@example.com');
        $this->assertNull($user);
        
        $user = User::findByPhone('+79999999999');
        $this->assertNull($user);
    }
    
    public function testDeleteReturnsFalseForNoId()
    {
        $user = new User(null, 'No Id', 'noid@example.com', '+79991114444', 'pass123');
        
        $result = $user->delete();
        
        $this->assertFalse($result);
    }
}