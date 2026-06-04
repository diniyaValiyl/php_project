<?php

use PHPUnit\Framework\TestCase;
use App\Controllers\AuthController;
use App\Models\User;
use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;

class AuthControllerTest extends TestCase
{
    private $controller;
    private $request;
    private $response;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->request = new ServerRequest('GET', '/');
        $this->response = new Response();
        $this->controller = new AuthController($this->request, $this->response);
        
        $_SESSION = [];
        $_POST = [];
        
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION = [];
    }
    
    protected function tearDown(): void
    {
        parent::tearDown();
        $_SESSION = [];
        $_POST = [];
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
    }
    
    public function testAuthControllerExists()
    {
        $this->assertInstanceOf(AuthController::class, $this->controller);
    }
    
    public function testLoginFormMethodExists()
    {
        $this->assertTrue(method_exists(AuthController::class, 'loginForm'));
    }
    
    public function testLoginFormReturnsHtmlResponse()
    {
        $result = $this->controller->loginForm($this->request, $this->response, []);
        
        $this->assertInstanceOf(ResponseInterface::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
        $this->assertStringContainsString('text/html', $result->getHeaderLine('Content-Type'));
    }
    
    public function testLoginFormContainsForm()
    {
        $result = $this->controller->loginForm($this->request, $this->response, []);
        $body = (string)$result->getBody();
        
        $this->assertStringContainsString('<form', $body);
        $this->assertStringContainsString('method="POST"', $body);
        $this->assertStringContainsString('action="/auth/login"', $body);
    }
    
    public function testRegisterFormMethodExists()
    {
        $this->assertTrue(method_exists(AuthController::class, 'registerForm'));
    }
    
    public function testRegisterFormReturnsHtmlResponse()
    {
        $result = $this->controller->registerForm($this->request, $this->response, []);
        
        $this->assertInstanceOf(ResponseInterface::class, $result);
        $this->assertEquals(200, $result->getStatusCode());
    }
    
    public function testLogoutMethodExists()
    {
        $this->assertTrue(method_exists(AuthController::class, 'logout'));
    }
    
    public function testLogoutClearsSessionAndRedirects()
    {
        $_SESSION['user_id'] = 1;
        $_SESSION['user_name'] = 'Test User';
        
        $request = new ServerRequest('GET', '/auth/logout');
        $controller = new AuthController($request, $this->response);
        $result = $controller->logout($request, $this->response, []);
        
        $this->assertEquals(302, $result->getStatusCode());
        $this->assertEquals('/', $result->getHeaderLine('Location'));
    }
    
    public function testLoginMethodWithInvalidCredentials()
    {
        $_SESSION['csrf_token'] = 'valid_token';
        
        $parsedBody = [
            'csrf_token' => 'valid_token',
            'phone' => '+79991112233',
            'password' => 'wrongpassword'
        ];
        $request = (new ServerRequest('POST', '/auth/login'))->withParsedBody($parsedBody);
        $controller = new AuthController($request, $this->response);
        
        $result = $controller->login($request, $this->response, []);
        
        $this->assertEquals(302, $result->getStatusCode());
        $this->assertEquals('/auth/login', $result->getHeaderLine('Location'));
    }
}