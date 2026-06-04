<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\ConfigException;
use Dotenv\Dotenv;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Throwable;

class Config
{
    private static ?Config $instance = null;
    private array $config = [];
    private Logger $logger;

    private function __construct()
    {
        $logDir = __DIR__ . '/../../runtime/logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0777, true);
        }

        $this->logger = new Logger('app');
        $this->logger->pushHandler(new StreamHandler($logDir . '/error.log', Logger::ERROR));
    }

    public static function getInstance(): Config
    {
        if (self::$instance === null) {
            self::$instance = new Config();
        }
        return self::$instance;
    }

    public function load(string $path): void
    {
        if (is_file($path)) {
            $dir = dirname($path);
        } else {
            $dir = $path;
            $path = $dir . '/.env';
        }

        if (!file_exists($path)) {
            throw new ConfigException(".env файл не найден по пути: " . $path);
        }

        try {
            $dotenv = Dotenv::createImmutable($dir);
            $dotenv->load();
        } catch (\Exception $e) {
            throw new ConfigException("Ошибка загрузки .env: " . $e->getMessage());
        }

        $required = ['APP_NAME', 'APP_ENV', 'APP_DEBUG'];
        foreach ($required as $key) {
            $value = $_ENV[$key] ?? $_SERVER[$key] ?? null;
            if ($value === null) {
                throw new ConfigException("Обязательный параметр отсутствует: " . $key);
            }
            $this->config[$key] = $value;
        }

        $this->config['DB_DRIVER'] = $_ENV['DB_DRIVER'] ?? $_SERVER['DB_DRIVER'] ?? 'sqlite';
        $this->config['DB_PATH']   = $_ENV['DB_PATH'] ?? $_SERVER['DB_PATH'] ?? 'database/kpv_project.db';
        $this->config['DB_HOST']   = $_ENV['DB_HOST'] ?? $_SERVER['DB_HOST'] ?? 'localhost';
        $this->config['DB_NAME']   = $_ENV['DB_NAME'] ?? $_SERVER['DB_NAME'] ?? '';
        $this->config['DB_USER']   = $_ENV['DB_USER'] ?? $_SERVER['DB_USER'] ?? '';
        $this->config['DB_PASS']   = $_ENV['DB_PASS'] ?? $_SERVER['DB_PASS'] ?? '';
    }

    public function get(string $key, $default = null)
    {
        return $this->config[$key] ?? $default;
    }

    public function logError(string $message, ?Throwable $exception = null): void
    {
        $context = [];
        if ($exception) {
            $context['exception'] = [
                'message' => $exception->getMessage(),
                'file'    => $exception->getFile(),
                'line'    => $exception->getLine(),
                'trace'   => $exception->getTraceAsString()
            ];
        }
        if ($this->get('APP_DEBUG') === 'true') {
            $context['debug_mode'] = true;
        }
        $this->logger->error($message, $context);
    }

    public function getLogger(): Logger
    {
        return $this->logger;
    }
}
