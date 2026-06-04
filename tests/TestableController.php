<?php

use App\Core\Controller;
use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;

class TestableController extends Controller
{
    public function __construct()
    {
        parent::__construct(new ServerRequest('GET', '/'), new Response());
    }
    
    public function publicRedirect(string $url): ResponseInterface
    {
        return $this->redirect($url);
    }
    
    public function publicIsPost(): bool
    {
        return $this->isPost();
    }
    
    public function publicGetParam(string $key, $default = null)
    {
        return $this->getParam($key, $default);
    }
    
    public function publicGenerateCsrfToken(): string
    {
        return $this->generateCsrfToken();
    }
    
    public function publicCsrfField(): string
    {
        return $this->csrfField();
    }
    
    public function publicVerifyCsrf(): bool
    {
        return $this->verifyCsrf();
    }
    
    public function publicEscape(string $string): string
    {
        return $this->escape($string);
    }
    
    public function publicValidateEmail(string $email): bool
    {
        return $this->validateEmail($email);
    }
    
    public function publicValidatePhone(string $phone): bool
    {
        return $this->validatePhone($phone);
    }
    
    public function publicValidateName(string $name): bool
    {
        return $this->validateName($name);
    }
    
    public function publicValidatePassword(string $password): bool
    {
        return $this->validatePassword($password);
    }
    
    public function publicValidateDate(string $date, bool $allowToday = false): bool
    {
        return $this->validateDate($date, $allowToday);
    }
    
    public function publicSetFlash(string $type, string $message): void
    {
        $this->setFlash($type, $message);
    }
    
    public function publicGetFlash(): ?array
    {
        return $this->getFlash();
    }
    
    // Исправленный метод sanitize
    public function publicSanitize(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $sanitized[$key] = trim(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));
            } else {
                $sanitized[$key] = $value;
            }
        }
        return $sanitized;
    }
    
    public function publicJsonResponse(array $data, int $status = 200): ResponseInterface
    {
        return $this->jsonResponse($data, $status);
    }
    
    public function publicHtmlResponse(string $html, int $status = 200): ResponseInterface
    {
        return $this->htmlResponse($html, $status);
    }
}