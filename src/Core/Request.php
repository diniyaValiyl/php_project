<?php

declare(strict_types=1);

namespace App\Core;

use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;

class Request
{
    private static ?ServerRequest $instance = null;
    
    public static function createFromGlobals(): ServerRequest
    {
        if (self::$instance === null) {
            $psr17Factory = new Psr17Factory();
            $creator = new ServerRequestCreator(
                $psr17Factory,
                $psr17Factory,
                $psr17Factory,
                $psr17Factory
            );
            self::$instance = $creator->fromGlobals();
        }
        return self::$instance;
    }
    
    public static function getMethod(): string
    {
        return self::createFromGlobals()->getMethod();
    }
    
    public static function getPath(): string
    {
        return self::createFromGlobals()->getUri()->getPath();
    }
    
    public static function getQueryParams(): array
    {
        return self::createFromGlobals()->getQueryParams();
    }
    
    public static function getParsedBody(): array
    {
        $body = self::createFromGlobals()->getParsedBody();
        return is_array($body) ? $body : [];
    }
    
    public static function getHeader(string $name): ?string
    {
        $headers = self::createFromGlobals()->getHeader($name);
        return !empty($headers) ? $headers[0] : null;
    }
    
    public static function getServerParams(): array
    {
        return self::createFromGlobals()->getServerParams();
    }
}