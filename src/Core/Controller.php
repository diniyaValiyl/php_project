<?php

declare(strict_types=1);

namespace App\Core;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;

abstract class Controller
{
    protected ServerRequestInterface $request;
    protected ResponseInterface $response;
    
    public function __construct(ServerRequestInterface $request, ResponseInterface $response)
    {
        $this->request = $request;
        $this->response = $response;
    }
    
    protected function redirect(string $url): ResponseInterface
    {
        return Response::redirect($url);
    }
    
    protected function isPost(): bool
    {
        return $this->request->getMethod() === 'POST';
    }
    
    protected function isGet(): bool
    {
        return $this->request->getMethod() === 'GET';
    }
    
    protected function getParam(string $key, $default = null)
    {
        $params = $this->request->getQueryParams();
        if ($this->isPost()) {
            $params = array_merge($params, $this->request->getParsedBody() ?? []);
        }
        return $params[$key] ?? $default;
    }
    
    protected function getAllParams(): array
    {
        $params = $this->request->getQueryParams();
        if ($this->isPost()) {
            $params = array_merge($params, $this->request->getParsedBody() ?? []);
        }
        return $params;
    }
    
    protected function generateCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    protected function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . $this->generateCsrfToken() . '">';
    }
    
    protected function verifyCsrf(): bool
    {
        if (!$this->isPost()) {
            return true;
        }
        
        $postData = $this->request->getParsedBody() ?? [];
        $token = $postData['csrf_token'] ?? '';
        
        if (!isset($_SESSION['csrf_token'])) {
            return false;
        }
        
        return hash_equals($_SESSION['csrf_token'], $token);
    }
    
    protected function escape(string $string): string
    {
        return htmlspecialchars($string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    
    protected function validateEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    protected function validatePhone(string $phone): bool
    {
        $cleanPhone = preg_replace('/\D/', '', $phone);
        return preg_match('/^[0-9]{10,12}$/', $cleanPhone) === 1;
    }
    
    protected function validateName(string $name): bool
    {
        $name = trim($name);
        return strlen($name) >= 2 && strlen($name) <= 100;
    }
    
    protected function validatePassword(string $password): bool
    {
        return strlen($password) >= 6;
    }
    
    protected function validateDate(string $date, bool $allowToday = false): bool
    {
        $timestamp = strtotime($date);
        if (!$timestamp) {
            return false;
        }
        
        $today = strtotime(date('Y-m-d'));
        if ($allowToday) {
            return $timestamp >= $today;
        }
        return $timestamp > $today;
    }
    
    protected function jsonResponse(array $data, int $status = 200): ResponseInterface
    {
        return Response::json($data, $status);
    }
    
    protected function htmlResponse(string $html, int $status = 200): ResponseInterface
    {
        return Response::html($html, $status);
    }
    
    protected function textResponse(string $text, int $status = 200): ResponseInterface
    {
        return Response::text($text, $status);
    }
    
    protected function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }
    
    protected function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}