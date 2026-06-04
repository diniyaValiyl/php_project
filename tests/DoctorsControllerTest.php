<?php

use PHPUnit\Framework\TestCase;
use App\Controllers\DoctorsController;
use App\Models\Doctor;
use App\Models\Appointment;
use App\Core\Database;
use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;

class DoctorsControllerTest extends TestCase
{
    private $controller;
    private $request;
    private $response;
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
                status TEXT DEFAULT 'confirmed'
            )
        ");
        
        self::$pdo->exec("
            INSERT INTO doctors (id, name, specialization, experience) VALUES 
            (1, 'Test Doctor 1', 'Surgeon', 10),
            (2, 'Test Doctor 2', 'Therapist', 5)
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
        $this->request = new ServerRequest('GET', '/doctors');
        $this->response = new Response();
        $this->controller = new DoctorsController($this->request, $this->response);
        
        $_SESSION = [];
        
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION = [];
        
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
    
    public function testDoctorsControllerExists()
    {
        $this->assertInstanceOf(DoctorsController::class, $this->controller);
    }
    
    public function testIndexMethodExists()
    {
        $this->assertTrue(method_exists(DoctorsController::class, 'index'));
    }
    
    public function testIndexMethodReturnsHtmlResponse()
    {
        $result = $this->controller->index($this->request, $this->response, []);
        
        $this->assertInstanceOf(ResponseInterface::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
        $this->assertStringContainsString('text/html', $result->getHeaderLine('Content-Type'));
    }
    
    public function testIndexMethodShowsDoctorsList()
    {
        $result = $this->controller->index($this->request, $this->response, []);
        $body = (string)$result->getBody();
        
        $this->assertStringContainsString('Наши врачи', $body);
        $this->assertStringContainsString('Test Doctor 1', $body);
        $this->assertStringContainsString('Test Doctor 2', $body);
    }
    
    public function testShowMethodExists()
    {
        $this->assertTrue(method_exists(DoctorsController::class, 'show'));
    }
    
    public function testShowMethodWithInvalidDoctorId()
    {
        $result = $this->controller->show($this->request, $this->response, ['id' => 999]);
        
        $this->assertInstanceOf(ResponseInterface::class, $result);
        $body = (string)$result->getBody();
        $this->assertStringContainsString('Врач не найден', $body);
    }
    
    public function testShowMethodWithValidDoctorId()
    {
        $result = $this->controller->show($this->request, $this->response, ['id' => 1]);
        
        $this->assertInstanceOf(ResponseInterface::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
        $body = (string)$result->getBody();
        $this->assertStringContainsString('Test Doctor 1', $body);
        $this->assertStringContainsString('Запись на приём', $body);
    }
    
    public function testShowMethodWithDateSelection()
    {
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $queryParams = ['id' => 1, 'date' => $tomorrow];
        $request = new ServerRequest('GET', '/doctors/show');
        $request = $request->withQueryParams($queryParams);
        
        $controller = new DoctorsController($request, $this->response);
        $result = $controller->show($request, $this->response, ['id' => 1, 'date' => $tomorrow]);
        
        $this->assertInstanceOf(ResponseInterface::class, $result);
        $body = (string)$result->getBody();
        $this->assertStringContainsString('Выберите время', $body);
    }
    
    public function testBookMethodExists()
    {
        $this->assertTrue(method_exists(DoctorsController::class, 'book'));
    }
    
    public function testBookMethodRequiresCsrf()
    {
        $_SESSION['user_id'] = 1;
        
        $parsedBody = [
            'doctor_id' => 1,
            'date' => date('Y-m-d', strtotime('+1 day')),
            'time' => '10:00'
        ];
        $request = (new ServerRequest('POST', '/doctors/book'))->withParsedBody($parsedBody);
        $controller = new DoctorsController($request, $this->response);
        $result = $controller->book($request, $this->response, []);
        
        $this->assertInstanceOf(ResponseInterface::class, $result);
        $this->assertEquals(302, $result->getStatusCode());
    }
    
    public function testBookMethodRequiresLogin()
    {
        $_SESSION['csrf_token'] = 'valid_token';
        
        $parsedBody = [
            'csrf_token' => 'valid_token',
            'doctor_id' => 1,
            'date' => date('Y-m-d', strtotime('+1 day')),
            'time' => '10:00'
        ];
        $request = (new ServerRequest('POST', '/doctors/book'))->withParsedBody($parsedBody);
        $controller = new DoctorsController($request, $this->response);
        $result = $controller->book($request, $this->response, []);
        
        $this->assertInstanceOf(ResponseInterface::class, $result);
        $this->assertEquals(302, $result->getStatusCode());
        $this->assertEquals('/auth/login', $result->getHeaderLine('Location'));
    }
    
    public function testBookMethodSuccess()
    {
        $_SESSION['csrf_token'] = 'valid_token';
        $_SESSION['user_id'] = 1;
        $_SESSION['user_name'] = 'Test User';
        
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        
        $parsedBody = [
            'csrf_token' => 'valid_token',
            'doctor_id' => 1,
            'date' => $tomorrow,
            'time' => '10:00'
        ];
        $request = (new ServerRequest('POST', '/doctors/book'))->withParsedBody($parsedBody);
        $controller = new DoctorsController($request, $this->response);
        $result = $controller->book($request, $this->response, []);
        
        $this->assertInstanceOf(ResponseInterface::class, $result);
        $this->assertEquals(302, $result->getStatusCode());
        $this->assertEquals('/account', $result->getHeaderLine('Location'));
        
        // Проверяем, что запись создалась
        $stmt = self::$pdo->prepare("SELECT * FROM appointments WHERE doctor_id = 1 AND date = '$tomorrow' AND time = '10:00'");
        $stmt->execute();
        $appointment = $stmt->fetch();
        
        $this->assertNotEmpty($appointment);
        $this->assertEquals(1, $appointment['user_id']);
        $this->assertEquals('confirmed', $appointment['status']);
    }
    
    public function testBookMethodWithBookedTime()
    {
        $_SESSION['csrf_token'] = 'valid_token';
        $_SESSION['user_id'] = 1;
        
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        
        // Создаём занятую запись
        self::$pdo->exec("
            INSERT INTO appointments (user_id, doctor_id, date, time, status) 
            VALUES (1, 1, '$tomorrow', '11:00', 'confirmed')
        ");
        
        $parsedBody = [
            'csrf_token' => 'valid_token',
            'doctor_id' => 1,
            'date' => $tomorrow,
            'time' => '11:00'
        ];
        $request = (new ServerRequest('POST', '/doctors/book'))->withParsedBody($parsedBody);
        $controller = new DoctorsController($request, $this->response);
        $result = $controller->book($request, $this->response, []);
        
        $this->assertInstanceOf(ResponseInterface::class, $result);
        $this->assertEquals(302, $result->getStatusCode());
        $body = (string)$result->getBody();
        $this->assertStringContainsString('/doctors/show?id=1', $result->getHeaderLine('Location'));
    }
    
    public function testBookMethodWithPastDate()
    {
        $_SESSION['csrf_token'] = 'valid_token';
        $_SESSION['user_id'] = 1;
        
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        
        $parsedBody = [
            'csrf_token' => 'valid_token',
            'doctor_id' => 1,
            'date' => $yesterday,
            'time' => '10:00'
        ];
        $request = (new ServerRequest('POST', '/doctors/book'))->withParsedBody($parsedBody);
        $controller = new DoctorsController($request, $this->response);
        $result = $controller->book($request, $this->response, []);
        
        $this->assertInstanceOf(ResponseInterface::class, $result);
        $this->assertEquals(302, $result->getStatusCode());
    }
    
    public function testBookMethodWithMissingFields()
    {
        $_SESSION['csrf_token'] = 'valid_token';
        $_SESSION['user_id'] = 1;
        
        $parsedBody = [
            'csrf_token' => 'valid_token',
            'doctor_id' => 1,
            'date' => '',
            'time' => ''
        ];
        $request = (new ServerRequest('POST', '/doctors/book'))->withParsedBody($parsedBody);
        $controller = new DoctorsController($request, $this->response);
        $result = $controller->book($request, $this->response, []);
        
        $this->assertInstanceOf(ResponseInterface::class, $result);
        $this->assertEquals(302, $result->getStatusCode());
    }
}