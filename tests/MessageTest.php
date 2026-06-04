<?php

use PHPUnit\Framework\TestCase;
use App\Models\Message;
use App\Core\Database;

class MessageTest extends TestCase
{
    private static $pdo;
    
    public static function setUpBeforeClass(): void
    {
        self::$pdo = new PDO('sqlite::memory:');
        self::$pdo->exec("
            CREATE TABLE messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                from_user_id INTEGER NOT NULL,
                to_user_id INTEGER NOT NULL,
                appointment_id INTEGER,
                message TEXT NOT NULL,
                is_read INTEGER DEFAULT 0,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        self::$pdo->exec("
            CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL
            )
        ");
        
        self::$pdo->exec("INSERT INTO users (id, name) VALUES (1, 'Test User'), (2, 'Test Doctor')");
        
        $reflection = new ReflectionClass(Database::class);
        $prop = $reflection->getProperty('connection');
        $prop->setAccessible(true);
        $prop->setValue(null, self::$pdo);
    }
    
    public function testMessageSave()
    {
        $message = new Message(null, 1, 2, null, 'Hello!', 0);
        $result = $message->save();
        
        $this->assertTrue($result);
    }
    
    public function testGetConversation()
    {
        $message = new Message(null, 1, 2, null, 'Test message', 0);
        $message->save();
        
        $messages = Message::getConversation(1, 2);
        
        $this->assertIsArray($messages);
        $this->assertCount(1, $messages);
    }
}