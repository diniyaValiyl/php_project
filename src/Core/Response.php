<?php

declare(strict_types=1);

namespace App\Core;

use Nyholm\Psr7\Response as Psr7Response;
use Nyholm\Psr7\Stream;

class Response extends Psr7Response
{
    public static function json(array $data, int $status = 200): self
    {
        $stream = Stream::create(json_encode($data, JSON_UNESCAPED_UNICODE));
        
        return new self(
            $status,
            ['Content-Type' => 'application/json; charset=utf-8'],
            $stream
        );
    }
    
    public static function html(string $html, int $status = 200): self
    {
        $stream = Stream::create($html);
        
        return new self(
            $status,
            ['Content-Type' => 'text/html; charset=utf-8'],
            $stream
        );
    }
    
    public static function redirect(string $url, int $status = 302): self
    {
        return new self($status, ['Location' => $url]);
    }
    
    public static function text(string $text, int $status = 200): self
    {
        $stream = Stream::create($text);
        
        return new self(
            $status,
            ['Content-Type' => 'text/plain; charset=utf-8'],
            $stream
        );
    }
}