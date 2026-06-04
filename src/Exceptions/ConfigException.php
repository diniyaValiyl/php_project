<?php

declare(strict_types=1);

namespace App\Exceptions;

class ConfigException extends \Exception
{
    public function getUserFriendlyMessage(): string
    {
        return "Ошибка конфигурации: {$this->getMessage()}";
    }
}
