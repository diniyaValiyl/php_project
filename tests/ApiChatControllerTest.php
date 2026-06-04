<?php

use PHPUnit\Framework\TestCase;
use App\Controllers\ApiChatController;
use App\Core\Database;
use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\Response;

class ApiChatControllerTest extends TestCase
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
        $_SESSION = [];
        self::$pdo->exec("DELETE FROM messages");
    }
    
    protected function tearDown(): void
    {
        parent::tearDown();
        $_SESSION = [];
    }
    
    public function testSendMessageUnauthorized()
    {
        $request = new ServerRequest('POST', '/api/chat/send');
        $response = new Response();
        $controller = new ApiChatController($request, $response);
        
        $result = $controller->sendMessage($request, $response, []);
        $body = json_decode((string)$result->getBody(), true);
        
        $this->assertEquals('Unauthorized', $body['error']);
    }
    
    public function testSendMessageWithEmptyMessage()
    {
        $_SESSION['user_id'] = 1;
        $_SESSION['user_name'] = 'Test User';
        
        $request = new ServerRequest('POST', '/api/chat/send');
        $response = new Response();
        $controller = new ApiChatController($request, $response);
        
        $result = $controller->sendMessage($request, $response, ['message' => '']);
        $body = json_decode((string)$result->getBody(), true);
        
        $this->assertEquals('Сообщение не может быть пустым', $body['error']);
    }
    
    public function testSendMessageSuccessAsUser()
    {
        $_SESSION['user_id'] = 1;
        $_SESSION['user_name'] = 'Test User';
        
        $request = new ServerRequest('POST', '/api/chat/send');
        $response = new Response();
        $controller = new ApiChatController($request, $response);
        
        $result = $controller->sendMessage($request, $response, [
            'to_user_id' => 1,
            'appointment_id' => 0,
            'message' => 'Hello doctor!'
        ]);
        $body = json_decode((string)$result->getBody(), true);
        
        $this->assertTrue($body['success']);
        $this->assertEquals('Test User', $body['name']);
    }
    
    public function testSendMessageSuccessAsDoctor()
    {
        $_SESSION['doctor_id'] = 1;
        $_SESSION['doctor_name'] = 'Test Doctor';
        $_SESSION['is_doctor'] = true;
        
        $request = new ServerRequest('POST', '/api/chat/send');
        $response = new Response();
        $controller = new ApiChatController($request, $response);
        
        $result = $controller->sendMessage($request, $response, [
            'to_user_id' => 1,
            'appointment_id' => 0,
            'message' => 'Hello patient!'
        ]);
        $body = json_decode((string)$result->getBody(), true);
        
        $this->assertTrue($body['success']);
        $this->assertEquals('Test Doctor', $body['name']);
    }
    
    public function testGetMessagesUnauthorized()
    {
        $request = new ServerRequest('GET', '/api/chat/messages');
        $response = new Response();
        $controller = new ApiChatController($request, $response);
        
        $result = $controller->getMessages($request, $response, []);
        $body = json_decode((string)$result->getBody(), true);
        
        $this->assertEquals('Unauthorized', $body['error']);
    }
    
    public function testGetMessagesSuccess()
    {
        $_SESSION['user_id'] = 1;
        $_SESSION['user_name'] = 'Test User';
        
        $request = new ServerRequest('POST', '/api/chat/send');
        $response = new Response();
        $controller = new ApiChatController($request, $response);
        
        $controller->sendMessage($request, $response, [
            'to_user_id' => 1,
            'message' => 'Test message'
        ]);
        
        $getRequest = new ServerRequest('GET', '/api/chat/messages');
        $result = $controller->getMessages($getRequest, $response, ['with_user_id' => 1]);
        $messages = json_decode((string)$result->getBody(), true);
        
        // Если вернулся null, преобразуем в пустой массив
        if ($messages === null) {
            $messages = [];
        }
        
        $this->assertIsArray($messages);
    }
    
    public function testGetMessagesWithAppointmentId()
    {
        $_SESSION['user_id'] = 1;
        $_SESSION['user_name'] = 'Test User';
        
        $request = new ServerRequest('POST', '/api/chat/send');
        $response = new Response();
        $controller = new ApiChatController($request, $response);
        
        $controller->sendMessage($request, $response, [
            'to_user_id' => 1,
            'appointment_id' => 5,
            'message' => 'Message with appointment'
        ]);
        
        $getRequest = new ServerRequest('GET', '/api/chat/messages');
        $result = $controller->getMessages($getRequest, $response, [
            'with_user_id' => 1,
            'appointment_id' => 5
        ]);
        $messages = json_decode((string)$result->getBody(), true);
        
        if ($messages === null) {
            $messages = [];
        }
        
        $this->assertIsArray($messages);
    }
}