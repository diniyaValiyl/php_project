<?php

use PHPUnit\Framework\TestCase;
use App\Controllers\ChatController;
use App\Core\Database;
use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;

class ChatControllerTest extends TestCase
{
    private $controller;
    private $request;
    private $response;
    private static $pdo;
    private static $originalConnection;
    
    public static function setUpBeforeClass(): void
    {
        // Создаём тестовую БД с таблицей messages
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
            CREATE TABLE messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                from_user_id INTEGER NOT NULL,
                to_user_id INTEGER NOT NULL,
                from_name TEXT NOT NULL,
                appointment_id INTEGER,
                message TEXT NOT NULL,
                is_read INTEGER DEFAULT 0,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        self::$pdo->exec("INSERT INTO doctors (id, name, specialization, experience) VALUES (1, 'Test Doctor', 'Terapevt', 10)");
        self::$pdo->exec("INSERT INTO users (id, name, email, phone, password) VALUES (1, 'Test User', 'test@test.com', '+79991234567', 'hash')");
        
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
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->request = new ServerRequest('GET', '/chat/doctor/1');
        $this->response = new Response();
        $this->controller = new ChatController($this->request, $this->response);
        
        $_SESSION = [];
        
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION = [];
    }
    
    protected function tearDown(): void
    {
        parent::tearDown();
        $_SESSION = [];
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
    }
    
    public function testChatControllerExists()
    {
        $this->assertInstanceOf(ChatController::class, $this->controller);
    }
    
    public function testChatWithDoctorMethodExists()
    {
        $this->assertTrue(method_exists(ChatController::class, 'chatWithDoctor'));
    }
    
    public function testChatWithDoctorRedirectsIfNotLoggedIn()
    {
        $result = $this->controller->chatWithDoctor($this->request, $this->response, ['id' => 1]);
        
        $this->assertInstanceOf(ResponseInterface::class, $result);
        $this->assertEquals(302, $result->getStatusCode());
    }
    
    public function testChatWithDoctorShowsChatWhenLoggedIn()
    {
        $_SESSION['user_id'] = 1;
        $_SESSION['user_name'] = 'Test User';
        
        $result = $this->controller->chatWithDoctor($this->request, $this->response, ['id' => 1]);
        
        $this->assertInstanceOf(ResponseInterface::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
        $body = (string)$result->getBody();
        $this->assertStringContainsString('Чат с врачом', $body);
    }
}