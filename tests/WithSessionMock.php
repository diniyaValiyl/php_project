<?php

trait WithSessionMock
{
    protected function mockSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        
        $_SESSION = [];
        
        // Мокаем session_start
        if (!function_exists('session_start')) {
            eval('function session_start() { return true; }');
        }
    }
    
    protected function setSessionUser(int $userId, string $userName = 'Test User'): void
    {
        $_SESSION['user_id'] = $userId;
        $_SESSION['user_name'] = $userName;
    }
    
    protected function setSessionDoctor(int $doctorId, string $doctorName = 'Test Doctor'): void
    {
        $_SESSION['doctor_id'] = $doctorId;
        $_SESSION['doctor_name'] = $doctorName;
        $_SESSION['is_doctor'] = true;
    }
    
    protected function clearSession(): void
    {
        $_SESSION = [];
    }
}