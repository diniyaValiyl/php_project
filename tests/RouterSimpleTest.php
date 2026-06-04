<?php

use PHPUnit\Framework\TestCase;
use App\Core\Router;
use App\Attributes\Route;
use App\Core\Controller;
use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;

class SimpleTestController extends Controller
{
    public function __construct()
    {
        parent::__construct(new ServerRequest('GET', '/'), new Response());
    }
    
    #[Route('/test', methods: ['GET'])]
    public function testGet(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        $response->getBody()->write("GET request");
        return $response;
    }
    
    #[Route('/test', methods: ['POST'])]
    public function testPost(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        $response->getBody()->write("POST request");
        return $response;
    }
    
    #[Route('/user/{id}', methods: ['GET'])]
    public function getUser(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        $id = $params['id'] ?? 'null';
        $response->getBody()->write("User: " . $id);
        return $response;
    }
    
    #[Route('/json', methods: ['GET'])]
    public function getJson(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        $response->getBody()->write(json_encode(['status' => 'ok']));
        return $response->withHeader('Content-Type', 'application/json');
    }
}

class RouterSimpleTest extends TestCase
{
    private Router $router;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->router = new Router();
        $_SESSION = [];
    }
    
    protected function tearDown(): void
    {
        parent::tearDown();
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
    }
    
    public function testRouterExists()
    {
        $this->assertInstanceOf(Router::class, $this->router);
    }
    
    public function testRegisterMethod()
    {
        $controllers = [SimpleTestController::class];
        $this->router->register($controllers);
        
        $reflection = new ReflectionProperty(Router::class, 'routes');
        $reflection->setAccessible(true);
        $routes = $reflection->getValue($this->router);
        
        $this->assertNotEmpty($routes);
    }
    
    public function testGetRoute()
    {
        $controllers = [SimpleTestController::class];
        $this->router->register($controllers);
        
        $request = new ServerRequest('GET', '/test');
        $response = $this->router->dispatch($request);
        
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('GET request', (string)$response->getBody());
    }
    
    public function testPostRoute()
    {
        $controllers = [SimpleTestController::class];
        $this->router->register($controllers);
        
        $request = new ServerRequest('POST', '/test');
        $response = $this->router->dispatch($request);
        
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('POST request', (string)$response->getBody());
    }
    
    public function testRouteWithParameter()
    {
        $controllers = [SimpleTestController::class];
        $this->router->register($controllers);
        
        $request = new ServerRequest('GET', '/user/123');
        $response = $this->router->dispatch($request);
        
        $this->assertStringContainsString('User: 123', (string)$response->getBody());
    }
    
    public function testNotFound()
    {
        $this->expectException(App\Exceptions\NotFoundException::class);
        
        $controllers = [SimpleTestController::class];
        $this->router->register($controllers);
        
        $request = new ServerRequest('GET', '/not/found');
        $this->router->dispatch($request);
    }
    
    public function testJsonResponse()
    {
        $controllers = [SimpleTestController::class];
        $this->router->register($controllers);
        
        $request = new ServerRequest('GET', '/json');
        $response = $this->router->dispatch($request);
        
        $this->assertEquals('application/json', $response->getHeaderLine('Content-Type'));
        $body = json_decode((string)$response->getBody(), true);
        $this->assertEquals('ok', $body['status']);
    }
}