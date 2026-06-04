<?php

declare(strict_types=1);

namespace App\Middleware;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ResponseInterface;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use App\Core\Config;

class RequestLoggerMiddleware implements MiddlewareInterface
{
    private Logger $logger;
    private Config $config;
    
    public function __construct()
    {
        $this->config = Config::getInstance();
        
        $this->logger = new Logger('request');
        $logFile = __DIR__ . '/../../runtime/logs/requests.log';
        $this->logger->pushHandler(new StreamHandler($logFile, Logger::INFO));
        
        if ($this->config->get('APP_DEBUG') === 'true') {
            $debugFile = __DIR__ . '/../../runtime/logs/requests-debug.log';
            $this->logger->pushHandler(new StreamHandler($debugFile, Logger::DEBUG));
        }
    }
    
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $this->logRequest($request);
        
        $response = $handler->handle($request);
        
        $this->logResponse($response);
        
        return $response;
    }
    
    private function logRequest(ServerRequestInterface $request): void
    {
        $method = $request->getMethod();
        $uri = (string)$request->getUri();
        $ip = $request->getServerParams()['REMOTE_ADDR'] ?? '127.0.0.1';
        $userAgent = $request->getHeaderLine('User-Agent') ?: 'Unknown';
        
        $userId = $_SESSION['user_id'] ?? 'guest';
        $userName = $_SESSION['user_name'] ?? 'guest';
        
        $message = sprintf(
            '[%s] %s %s | IP: %s | User: %s (%s) | UA: %s',
            date('Y-m-d H:i:s'),
            $method,
            $uri,
            $ip,
            $userName,
            $userId,
            $userAgent
        );
        
        $this->logger->info($message);
        
        if ($method === 'POST') {
            $body = $request->getParsedBody();
            if (is_array($body)) {
                if (isset($body['password'])) {
                    $body['password'] = '***HIDDEN***';
                }
                $this->logger->debug('POST data: ' . json_encode($body, JSON_UNESCAPED_UNICODE));
            }
        }
    }
    
    private function logResponse(ResponseInterface $response): void
    {
        $statusCode = $response->getStatusCode();
        $this->logger->debug("Response status: {$statusCode}");
    }
}