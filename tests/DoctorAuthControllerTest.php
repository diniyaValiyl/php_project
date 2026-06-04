<?php

use PHPUnit\Framework\TestCase;
use App\Controllers\DoctorAuthController;
use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;

class DoctorAuthControllerTest extends TestCase
{
    private $controller;
    private $request;
    private $response;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->request = new ServerRequest('GET', '/doctor/login');
        $this->response = new Response();
        $this->controller = new DoctorAuthController($this->request, $this->response);
        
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
    
    public function testDoctorAuthControllerExists()
    {
        $this->assertInstanceOf(DoctorAuthController::class, $this->controller);
    }
    
    public function testLoginFormMethodExists()
    {
        $this->assertTrue(method_exists(DoctorAuthController::class, 'loginForm'));
    }
    
    public function testLoginFormReturnsHtmlResponse()
    {
        $result = $this->controller->loginForm($this->request, $this->response, []);
        
        $this->assertEquals(200, $result->getStatusCode());
        $this->assertStringContainsString('text/html', $result->getHeaderLine('Content-Type'));
    }
    
    public function testLoginFormContainsForm()
    {
        $result = $this->controller->loginForm($this->request, $this->response, []);
        $body = (string)$result->getBody();
        
        $this->assertStringContainsString('Вход для врачей', $body);
        $this->assertStringContainsString('<form', $body);
    }
    
    public function testPanelMethodExists()
    {
        $this->assertTrue(method_exists(DoctorAuthController::class, 'panel'));
    }
    
    public function testPanelMethodRedirectsIfNotLoggedIn()
    {
        $result = $this->controller->panel($this->request, $this->response, []);
        
        $this->assertEquals(302, $result->getStatusCode());
        $this->assertEquals('/doctor/login', $result->getHeaderLine('Location'));
    }
    
    public function testPanelMethodShowsPanelWhenLoggedIn()
    {
        $_SESSION['is_doctor'] = true;
        $_SESSION['doctor_id'] = 1;
        $_SESSION['doctor_name'] = 'Test Doctor';
        
        $result = $this->controller->panel($this->request, $this->response, []);
        
        $this->assertEquals(200, $result->getStatusCode());
        $body = (string)$result->getBody();
        $this->assertStringContainsString('Панель врача', $body);
    }
    
    public function testChatMethodExists()
    {
        $this->assertTrue(method_exists(DoctorAuthController::class, 'chat'));
    }
    
    public function testLogoutMethodExists()
    {
        $this->assertTrue(method_exists(DoctorAuthController::class, 'logout'));
    }
    
    public function testLogoutClearsSessionAndRedirects()
    {
        $_SESSION['is_doctor'] = true;
        $_SESSION['doctor_id'] = 1;
        
        $result = $this->controller->logout($this->request, $this->response, []);
        
        $this->assertEquals(302, $result->getStatusCode());
        $this->assertEquals('/', $result->getHeaderLine('Location'));
        $this->assertArrayNotHasKey('is_doctor', $_SESSION);
    }
}