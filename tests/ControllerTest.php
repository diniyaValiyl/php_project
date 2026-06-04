<?php

use PHPUnit\Framework\TestCase;
use App\Controllers\AuthController;
use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;

require_once __DIR__ . '/TestableController.php';

class ControllerTest extends TestCase
{
    private $controller;
    private $request;
    private $response;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->request = new ServerRequest('GET', '/');
        $this->response = new Response();
        $this->controller = new TestableController();
        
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
    
    public function testControllerInstanceExists()
    {
        $this->assertInstanceOf(TestableController::class, $this->controller);
    }
    
    public function testAuthControllerExists()
    {
        $authController = new AuthController($this->request, $this->response);
        $this->assertInstanceOf(AuthController::class, $authController);
    }
    
    public function testIsPostMethod()
    {
        $request = new ServerRequest('POST', '/');
        $reflection = new ReflectionClass($this->controller);
        $property = $reflection->getProperty('request');
        $property->setAccessible(true);
        $property->setValue($this->controller, $request);
        
        $this->assertTrue($this->controller->publicIsPost());
    }
    
    public function testGetParamMethod()
    {
        $queryParams = ['test' => 'get_value'];
        $request = new ServerRequest('GET', '/test');
        $request = $request->withQueryParams($queryParams);
        
        $reflection = new ReflectionClass($this->controller);
        $property = $reflection->getProperty('request');
        $property->setAccessible(true);
        $property->setValue($this->controller, $request);
        
        $this->assertEquals('get_value', $this->controller->publicGetParam('test'));
        $this->assertEquals('default', $this->controller->publicGetParam('nonexistent', 'default'));
    }
    
    public function testValidatePhone()
    {
        $this->assertTrue($this->controller->publicValidatePhone('+79991234567'));
        $this->assertTrue($this->controller->publicValidatePhone('89991234567'));
        $this->assertFalse($this->controller->publicValidatePhone('12345'));
        $this->assertFalse($this->controller->publicValidatePhone(''));
    }
    
    public function testValidateEmail()
    {
        $this->assertTrue($this->controller->publicValidateEmail('test@example.com'));
        $this->assertFalse($this->controller->publicValidateEmail('invalid'));
        $this->assertFalse($this->controller->publicValidateEmail(''));
    }
    
    public function testValidatePassword()
    {
        $this->assertTrue($this->controller->publicValidatePassword('123456'));
        $this->assertFalse($this->controller->publicValidatePassword('12345'));
        $this->assertFalse($this->controller->publicValidatePassword(''));
    }
    
    public function testValidateName()
    {
        $this->assertTrue($this->controller->publicValidateName('Иван'));
        $this->assertTrue($this->controller->publicValidateName('Ivan'));
        $this->assertFalse($this->controller->publicValidateName(''));
    }
    
    public function testValidateDate()
    {
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        
        $this->assertTrue($this->controller->publicValidateDate($tomorrow));
        $this->assertFalse($this->controller->publicValidateDate($yesterday));
    }
    
    public function testEscape()
    {
        $input = '<script>alert("xss")</script>';
        $expected = '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;';
        
        $this->assertEquals($expected, $this->controller->publicEscape($input));
    }
    
    public function testGenerateCsrfToken()
    {
        $token1 = $this->controller->publicGenerateCsrfToken();
        $token2 = $this->controller->publicGenerateCsrfToken();
        
        $this->assertEquals($token1, $token2);
        $this->assertEquals(64, strlen($token1));
    }
    
    public function testCsrfField()
    {
        $field = $this->controller->publicCsrfField();
        
        $this->assertStringContainsString('<input type="hidden"', $field);
        $this->assertStringContainsString('name="csrf_token"', $field);
        $this->assertStringContainsString('value="', $field);
    }
    
    public function testVerifyCsrfForGet()
    {
        $this->assertTrue($this->controller->publicVerifyCsrf());
    }
    
    public function testVerifyCsrfForPostValid()
    {
        $_SESSION['csrf_token'] = 'valid_token';
        
        $parsedBody = ['csrf_token' => 'valid_token'];
        $request = (new ServerRequest('POST', '/test'))->withParsedBody($parsedBody);
        
        $reflection = new ReflectionClass($this->controller);
        $property = $reflection->getProperty('request');
        $property->setAccessible(true);
        $property->setValue($this->controller, $request);
        
        $this->assertTrue($this->controller->publicVerifyCsrf());
    }
    
    public function testVerifyCsrfForPostInvalid()
    {
        $_SESSION['csrf_token'] = 'valid_token';
        
        $parsedBody = ['csrf_token' => 'invalid_token'];
        $request = (new ServerRequest('POST', '/test'))->withParsedBody($parsedBody);
        
        $reflection = new ReflectionClass($this->controller);
        $property = $reflection->getProperty('request');
        $property->setAccessible(true);
        $property->setValue($this->controller, $request);
        
        $this->assertFalse($this->controller->publicVerifyCsrf());
    }
    
    public function testSetFlashAndGetFlash()
    {
        $this->controller->publicSetFlash('success', 'Test message');
        
        $flash = $this->controller->publicGetFlash();
        $this->assertEquals('success', $flash['type']);
        $this->assertEquals('Test message', $flash['message']);
        
        $this->assertNull($this->controller->publicGetFlash());
    }
    
    public function testSanitize()
    {
        $input = [
            'name' => '<script>alert("xss")</script>',
            'email' => '  test@example.com  ',
            'number' => 123
        ];
        
        $result = $this->controller->publicSanitize($input);
        
        $this->assertEquals('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', $result['name']);
        $this->assertEquals('test@example.com', $result['email']);
        $this->assertEquals(123, $result['number']);
    }
    
    public function testJsonResponse()
    {
        $data = ['status' => 'ok'];
        $response = $this->controller->publicJsonResponse($data, 201);
        
        $this->assertEquals(201, $response->getStatusCode());
        $this->assertEquals('application/json; charset=utf-8', $response->getHeaderLine('Content-Type'));
    }
    
    public function testHtmlResponse()
    {
        $html = '<h1>Test</h1>';
        $response = $this->controller->publicHtmlResponse($html, 200);
        
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));
        $this->assertEquals($html, (string)$response->getBody());
    }
}