<?php

use PHPUnit\Framework\TestCase;
use App\Controllers\HomeController;
use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;

class HomeControllerTest extends TestCase
{
    private $controller;
    private $request;
    private $response;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->request = new ServerRequest('GET', '/');
        $this->response = new Response();
        $this->controller = new HomeController($this->request, $this->response);
        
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
    
    public function testHomeControllerExists()
    {
        $this->assertInstanceOf(HomeController::class, $this->controller);
    }
    
    public function testIndexMethodExists()
    {
        $this->assertTrue(method_exists(HomeController::class, 'index'));
    }
    
    public function testIndexMethodReturnsResponseInterface()
    {
        $result = $this->controller->index($this->request, $this->response, []);
        $this->assertInstanceOf(ResponseInterface::class, $result);
    }
    
    public function testIndexMethodReturnsHtmlResponse()
    {
        $result = $this->controller->index($this->request, $this->response, []);
        
        $this->assertEquals(200, $result->getStatusCode());
        $this->assertStringContainsString('text/html', $result->getHeaderLine('Content-Type'));
    }
    
    public function testIndexMethodReturnsDoctorsList()
    {
        $result = $this->controller->index($this->request, $this->response, []);
        $body = (string)$result->getBody();
        
        $this->assertStringContainsString('Наши врачи', $body);
    }
}