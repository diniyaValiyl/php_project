<?php

declare(strict_types=1);

namespace App\Exceptions;

class NotFoundException extends \Exception
{
    public function getUserFriendlyMessage(): string
    {
        return "Страница '{$this->getMessage()}' не найдена.";
    }
}
