<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Router;
use App\Core\Config;
use App\Core\Request;
use App\Middleware\RequestLoggerMiddleware;
use App\Controllers\HomeController;
use App\Controllers\DoctorsController;
use App\Controllers\AccountController;
use App\Controllers\AuthController;
use App\Controllers\ChatController;
use App\Controllers\ApiChatController;
use App\Controllers\DoctorAuthController;

// Настройки безопасности сессии
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');

if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    ini_set('session.cookie_secure', 1);
}

session_start();

// Регенерация ID сессии
if (isset($_SESSION['user_id']) && empty($_SESSION['session_regenerated'])) {
    session_regenerate_id(true);
    $_SESSION['session_regenerated'] = true;
}

// Статические файлы
if (preg_match('/\.(?:png|jpg|jpeg|gif|ico|svg|css|js|html?|xml|json)$/', $_SERVER["REQUEST_URI"])) {
    return false;
}

try {
    $config = Config::getInstance();
    $config->load(__DIR__ . '/../.env');
    
    if ($config->get('APP_DEBUG') === 'true') {
        error_reporting(E_ALL);
        ini_set('display_errors', '1');
    } else {
        error_reporting(0);
        ini_set('display_errors', '0');
    }
    
    ini_set('log_errors', '1');
    ini_set('error_log', __DIR__ . '/../runtime/logs/php-error.log');
    
    // Создаём PSR-7 запрос
    $request = Request::createFromGlobals();
    
    // Регистрируем контроллеры
    $router = new Router();
    
    $controllers = [
        HomeController::class,
        DoctorsController::class,
        AccountController::class,
        AuthController::class,
        ChatController::class,
        DoctorAuthController::class,
        ApiChatController::class
    ];
    
    $router->register($controllers);
    
    // Добавляем middleware для логирования
    $router->addMiddleware(new RequestLoggerMiddleware());
    
    // Диспатчим запрос
    $response = $router->dispatch($request);
    
    // Отправляем ответ
    http_response_code($response->getStatusCode());
    foreach ($response->getHeaders() as $name => $values) {
        header($name . ': ' . implode(', ', $values));
    }
    echo $response->getBody();
    
} catch (App\Exceptions\NotFoundException $e) {
    $config->logError($e->getMessage(), $e);
    http_response_code(404);
    echo "<h1>404 - Страница не найдена</h1>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "<a href='/'>На главную</a>";
    
} catch (Throwable $e) {
    $config->logError($e->getMessage(), $e);
    if ($config->get('APP_DEBUG') === 'true') {
        http_response_code(500);
        echo "<h1>Ошибка</h1>";
        echo "<p>" . $e->getMessage() . "</p>";
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    } else {
        http_response_code(500);
        echo "<h1>500 - Ошибка сервера</h1>";
        echo "<p>Что-то пошло не так</p>";
        echo "<a href='/'>На главную</a>";
    }
}