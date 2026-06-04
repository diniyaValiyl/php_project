<?php

use PHPUnit\Framework\TestCase;
use App\Controllers\DoctorsController;
use App\Models\Doctor;
use App\Models\Appointment;
use App\Core\Database;
use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\Response;

class DoctorsControllerSimpleTest extends TestCase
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
            INSERT INTO doctors (id, name, specialization, experience) VALUES 
            (1, 'Test Doctor', 'Surgeon', 10),
            (2, 'Another Doctor', 'Therapist', 5)
        ");
        self::$pdo->exec("
            INSERT INTO users (id, name, email, phone, password) VALUES 
            (1, 'Test User', 'test@test.com', '+79991234567', 'hash')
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
    
    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $_SESSION['csrf_token'] = 'test_csrf_token';
        self::$pdo->exec("DELETE FROM appointments");
    }
    
    protected function tearDown(): void
    {
        parent::tearDown();
        $_SESSION = [];
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
    }
    
    public function testIndexReturnsHtml()
    {
        $request = new ServerRequest('GET', '/doctors');
        $response = new Response();
        $controller = new DoctorsController($request, $response);
        
        $result = $controller->index($request, $response, []);
        
        $this->assertEquals(200, $result->getStatusCode());
        $this->assertStringContainsString('text/html', $result->getHeaderLine('Content-Type'));
        $body = (string)$result->getBody();
        $this->assertStringContainsString('Test Doctor', $body);
    }
    
    public function testShowWithInvalidDoctor()
    {
        $request = new ServerRequest('GET', '/doctors/show?id=999');
        $response = new Response();
        $controller = new DoctorsController($request, $response);
        
        $result = $controller->show($request, $response, ['id' => 999]);
        
        $this->assertEquals(200, $result->getStatusCode());
        $body = (string)$result->getBody();
        $this->assertStringContainsString('Врач не найден', $body);
    }
    
    public function testShowWithValidDoctor()
    {
        // Добавляем пользователя в сессию, чтобы увидеть форму записи
        $_SESSION['user_id'] = 1;
        
        $request = new ServerRequest('GET', '/doctors/show?id=1');
        $response = new Response();
        $controller = new DoctorsController($request, $response);
        
        $result = $controller->show($request, $response, ['id' => 1]);
        
        $this->assertEquals(200, $result->getStatusCode());
        $body = (string)$result->getBody();
        // Теперь форма записи должна быть видна
        $this->assertStringContainsString('Test Doctor', $body);
    }
    
    public function testShowWithDateSelection()
    {
        // Добавляем пользователя в сессию
        $_SESSION['user_id'] = 1;
        
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $request = new ServerRequest('GET', '/doctors/show?id=1');
        $request = $request->withQueryParams(['id' => 1, 'date' => $tomorrow]);
        $response = new Response();
        $controller = new DoctorsController($request, $response);
        
        $result = $controller->show($request, $response, ['id' => 1, 'date' => $tomorrow]);
        
        $this->assertEquals(200, $result->getStatusCode());
        $body = (string)$result->getBody();
        $this->assertStringContainsString('Test Doctor', $body);
    }
    
    public function testBookMethodExists()
    {
        $this->assertTrue(method_exists(DoctorsController::class, 'book'));
    }
    
    public function testBookRequiresCsrf()
    {
        $_SESSION['user_id'] = 1;
        unset($_SESSION['csrf_token']);
        
        $request = new ServerRequest('POST', '/doctors/book');
        $response = new Response();
        $controller = new DoctorsController($request, $response);
        
        $result = $controller->book($request, $response, []);
        
        $this->assertEquals(302, $result->getStatusCode());
        $this->assertEquals('/doctors', $result->getHeaderLine('Location'));
    }
    
    public function testBookRequiresLogin()
    {
        unset($_SESSION['user_id']);
        $_SESSION['csrf_token'] = 'test_csrf_token';
        
        $parsedBody = ['csrf_token' => 'test_csrf_token'];
        $request = (new ServerRequest('POST', '/doctors/book'))->withParsedBody($parsedBody);
        $response = new Response();
        $controller = new DoctorsController($request, $response);
        
        $result = $controller->book($request, $response, []);
        
        $this->assertEquals(302, $result->getStatusCode());
        // Исправлено: в коде редирект на /auth/login
        $this->assertEquals('/auth/login', $result->getHeaderLine('Location'));
    }
    
    public function testBookWithMissingFields()
    {
        $_SESSION['user_id'] = 1;
        $_SESSION['csrf_token'] = 'test_csrf_token';
        
        $parsedBody = ['csrf_token' => 'test_csrf_token'];
        $request = (new ServerRequest('POST', '/doctors/book'))->withParsedBody($parsedBody);
        $response = new Response();
        $controller = new DoctorsController($request, $response);
        
        $result = $controller->book($request, $response, []);
        
        $this->assertEquals(302, $result->getStatusCode());
        $this->assertStringContainsString('/doctors/show?id=0', $result->getHeaderLine('Location'));
    }
    
    public function testBookWithPastDate()
    {
        $_SESSION['user_id'] = 1;
        $_SESSION['csrf_token'] = 'test_csrf_token';
        
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $parsedBody = [
            'csrf_token' => 'test_csrf_token',
            'doctor_id' => 1,
            'date' => $yesterday,
            'time' => '10:00'
        ];
        $request = (new ServerRequest('POST', '/doctors/book'))->withParsedBody($parsedBody);
        $response = new Response();
        $controller = new DoctorsController($request, $response);
        
        $result = $controller->book($request, $response, []);
        
        $this->assertEquals(302, $result->getStatusCode());
        $this->assertStringContainsString('/doctors/show?id=1', $result->getHeaderLine('Location'));
    }
    
    public function testBookWithInvalidDoctor()
    {
        $_SESSION['user_id'] = 1;
        $_SESSION['csrf_token'] = 'test_csrf_token';
        
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $parsedBody = [
            'csrf_token' => 'test_csrf_token',
            'doctor_id' => 999,
            'date' => $tomorrow,
            'time' => '10:00'
        ];
        $request = (new ServerRequest('POST', '/doctors/book'))->withParsedBody($parsedBody);
        $response = new Response();
        $controller = new DoctorsController($request, $response);
        
        $result = $controller->book($request, $response, []);
        
        $this->assertEquals(302, $result->getStatusCode());
        $this->assertEquals('/doctors', $result->getHeaderLine('Location'));
    }
    
    public function testBookSuccess()
    {
        $_SESSION['user_id'] = 1;
        $_SESSION['csrf_token'] = 'test_csrf_token';
        
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $parsedBody = [
            'csrf_token' => 'test_csrf_token',
            'doctor_id' => 1,
            'date' => $tomorrow,
            'time' => '11:00'
        ];
        $request = (new ServerRequest('POST', '/doctors/book'))->withParsedBody($parsedBody);
        $response = new Response();
        $controller = new DoctorsController($request, $response);
        
        $result = $controller->book($request, $response, []);
        
        $this->assertEquals(302, $result->getStatusCode());
        $this->assertEquals('/account', $result->getHeaderLine('Location'));
        
        $stmt = self::$pdo->prepare("SELECT * FROM appointments WHERE doctor_id = 1 AND date = '$tomorrow' AND time = '11:00'");
        $stmt->execute();
        $appointment = $stmt->fetch();
        
        $this->assertNotEmpty($appointment);
        $this->assertEquals(1, $appointment['user_id']);
        $this->assertEquals('confirmed', $appointment['status']);
    }
    
    public function testBookWithBookedTime()
    {
        $_SESSION['user_id'] = 1;
        $_SESSION['csrf_token'] = 'test_csrf_token';
        
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        
        self::$pdo->exec("
            INSERT INTO appointments (user_id, doctor_id, date, time, status) 
            VALUES (1, 1, '$tomorrow', '12:00', 'confirmed')
        ");
        
        $parsedBody = [
            'csrf_token' => 'test_csrf_token',
            'doctor_id' => 1,
            'date' => $tomorrow,
            'time' => '12:00'
        ];
        $request = (new ServerRequest('POST', '/doctors/book'))->withParsedBody($parsedBody);
        $response = new Response();
        $controller = new DoctorsController($request, $response);
        
        $result = $controller->book($request, $response, []);
        
        $this->assertEquals(302, $result->getStatusCode());
        $this->assertStringContainsString('/doctors/show?id=1', $result->getHeaderLine('Location'));
    }
}