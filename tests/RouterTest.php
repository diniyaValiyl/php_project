<?php

use PHPUnit\Framework\TestCase;
use App\Core\Router;
use App\Attributes\Route;
use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;

// Тестовый контроллер для PSR-7
class RouterTestController
{
    #[Route('/', methods: ['GET'])]
    public function index(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        $response->getBody()->write("Home Page");
        return $response;
    }
    
    #[Route('/user/{id}', methods: ['GET'])]
    public function show(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        $response->getBody()->write("User ID: " . ($params['id'] ?? 'null'));
        return $response;
    }
    
    #[Route('/login', methods: ['POST'])]
    public function login(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        $postData = $request->getParsedBody() ?? [];
        $response->getBody()->write("Login: " . ($postData['username'] ?? ''));
        return $response;
    }
    
    #[Route('/search', methods: ['GET'])]
    public function search(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        $queryParams = $request->getQueryParams();
        $response->getBody()->write("Search: " . ($queryParams['q'] ?? ''));
        return $response;
    }
}

class RouterTest extends TestCase
{
    private Router $router;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->router = new Router();
    }
    
    protected function tearDown(): void
    {
        parent::tearDown();
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
    }
    
    public function testRouterInstanceCanBeCreated()
    {
        $this->assertInstanceOf(Router::class, $this->router);
    }
    
    public function testRegisterMethodAcceptsArray()
    {
        $controllers = [RouterTestController::class];
        $this->router->register($controllers);
        $this->assertTrue(true);
    }
    
    public function testRegisterStoresRoutes()
    {
        $controllers = [RouterTestController::class];
        $this->router->register($controllers);
        
        $reflection = new ReflectionProperty(Router::class, 'routes');
        $reflection->setAccessible(true);
        $routes = $reflection->getValue($this->router);
        
        $this->assertIsArray($routes);
        $this->assertArrayHasKey('GET', $routes);
        $this->assertArrayHasKey('POST', $routes);
    }
    
    public function testDispatchExactMatch()
    {
        $controllers = [RouterTestController::class];
        $this->router->register($controllers);
        
        $request = new ServerRequest('GET', '/');
        $response = $this->router->dispatch($request);
        
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('Home Page', (string)$response->getBody());
    }
    
    public function testDispatchWithParameter()
    {
        $controllers = [RouterTestController::class];
        $this->router->register($controllers);
        
        $request = new ServerRequest('GET', '/user/42');
        $response = $this->router->dispatch($request);
        
        $this->assertStringContainsString('User ID: 42', (string)$response->getBody());
    }
    
    public function testDispatchPostWithParams()
    {
        $controllers = [RouterTestController::class];
        $this->router->register($controllers);
        
        $parsedBody = ['username' => 'john_doe'];
        $request = (new ServerRequest('POST', '/login'))->withParsedBody($parsedBody);
        $response = $this->router->dispatch($request);
        
        $this->assertStringContainsString('Login: john_doe', (string)$response->getBody());
    }
    
    public function testDispatchWithGetParams()
    {
        $controllers = [RouterTestController::class];
        $this->router->register($controllers);
        
        $request = new ServerRequest('GET', '/search?q=doctor');
        $response = $this->router->dispatch($request);
        
        $this->assertStringContainsString('Search: doctor', (string)$response->getBody());
    }
    
    public function testDispatchThrowsNotFoundException()
    {
        $this->expectException(App\Exceptions\NotFoundException::class);
        
        $controllers = [RouterTestController::class];
        $this->router->register($controllers);
        
        $request = new ServerRequest('GET', '/nonexistent');
        $this->router->dispatch($request);
    }
    
    public function testRegisterWithMultipleControllers()
    {
        $secondController = new class {
            #[Route('/api/data', methods: ['GET'])]
            public function getData(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
            {
                $response->getBody()->write('API Data');
                return $response;
            }
        };
        
        $controllers = [RouterTestController::class, get_class($secondController)];
        $this->router->register($controllers);
        
        $request = new ServerRequest('GET', '/api/data');
        $response = $this->router->dispatch($request);
        
        $this->assertStringContainsString('API Data', (string)$response->getBody());
    }
    
    public function testRouterHandlesMultipleMethodsForSamePath()
    {
        $controller = new class {
            #[Route('/item', methods: ['GET'])]
            public function get(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
            {
                $response->getBody()->write('GET');
                return $response;
            }
            
            #[Route('/item', methods: ['POST'])]
            public function post(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
            {
                $response->getBody()->write('POST');
                return $response;
            }
        };
        
        $controllers = [get_class($controller)];
        $this->router->register($controllers);
        
        $request = new ServerRequest('GET', '/item');
        $response = $this->router->dispatch($request);
        $this->assertStringContainsString('GET', (string)$response->getBody());
        
        $request = new ServerRequest('POST', '/item');
        $response = $this->router->dispatch($request);
        $this->assertStringContainsString('POST', (string)$response->getBody());
    }
    
    public function testRouterHandlesMultipleParameters()
    {
        $controller = new class {
            #[Route('/post/{category}/{id}', methods: ['GET'])]
            public function show(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
            {
                $response->getBody()->write($params['category'] . '-' . $params['id']);
                return $response;
            }
        };
        
        $controllers = [get_class($controller)];
        $this->router->register($controllers);
        
        $request = new ServerRequest('GET', '/post/news/123');
        $response = $this->router->dispatch($request);
        
        $this->assertStringContainsString('news-123', (string)$response->getBody());
    }
}