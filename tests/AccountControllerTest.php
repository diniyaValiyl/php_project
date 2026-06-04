<?php

use PHPUnit\Framework\TestCase;
use App\Controllers\AccountController;
use App\Models\User;
use App\Models\Appointment;
use App\Core\Database;
use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;

class AccountControllerTest extends TestCase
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
        
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION = [];
    }
    
    protected function tearDown(): void
    {
        parent::tearDown();
        $_SESSION = [];
        self::$pdo->exec("DELETE FROM appointments");
        self::$pdo->exec("DELETE FROM users WHERE id > 1");
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
    }
    
    public function testAccountControllerExists()
    {
        $request = new ServerRequest('GET', '/account');
        $response = new Response();
        $controller = new AccountController($request, $response);
        $this->assertInstanceOf(AccountController::class, $controller);
    }
    
    public function testIndexMethodExists()
    {
        $this->assertTrue(method_exists(AccountController::class, 'index'));
    }
    
    public function testIndexMethodRedirectsIfNotLoggedIn()
    {
        $request = new ServerRequest('GET', '/account');
        $response = new Response();
        $controller = new AccountController($request, $response);
        $result = $controller->index($request, $response, []);
        
        $this->assertInstanceOf(ResponseInterface::class, $result);
        $this->assertEquals(302, $result->getStatusCode());
    }
    
    public function testIndexMethodShowsAccountPageWhenLoggedIn()
    {
        $_SESSION['user_id'] = 1;
        $_SESSION['user_name'] = 'Test User';
        $_SESSION['user_phone'] = '+79991234567';
        
        $request = new ServerRequest('GET', '/account');
        $response = new Response();
        $controller = new AccountController($request, $response);
        $result = $controller->index($request, $response, []);
        
        $this->assertInstanceOf(ResponseInterface::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
        $body = (string)$result->getBody();
        $this->assertStringContainsString('Test User', $body);
        $this->assertStringContainsString('Личный кабинет', $body);
    }
    
    public function testCancelMethodExists()
    {
        $this->assertTrue(method_exists(AccountController::class, 'cancel'));
    }
    
    public function testDeleteMethodExists()
    {
        $this->assertTrue(method_exists(AccountController::class, 'delete'));
    }
}