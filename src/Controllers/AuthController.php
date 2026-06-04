<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Attributes\Route;
use App\Models\User;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;

class AuthController extends Controller
{
    #[Route('/auth/login', methods: ['GET'])]
    public function loginForm(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        $title = 'Вход - Стоматология Вильдан';
        ob_start();
        include __DIR__ . '/../Views/header.php';
        ?>
        <div class="auth-container">
            <div class="auth-header">
                <h2>Вход в личный кабинет</h2>
                <p>Добро пожаловать</p>
            </div>
            <div class="auth-body">
                <form method="POST" action="/auth/login" class="auth-form">
                    <?= $this->csrfField() ?>
                    <div class="form-group">
                        <label>Телефон</label>
                        <input type="tel" name="phone" placeholder="+7 999 123-45-67" required>
                    </div>
                    <div class="form-group">
                        <label>Пароль</label>
                        <input type="password" name="password" placeholder="Введите пароль" required>
                    </div>
                    <button type="submit" class="auth-btn">Войти</button>
                </form>
                <div class="auth-footer">
                    <a href="/auth/register">Нет аккаунта? Зарегистрируйтесь</a>
                </div>
            </div>
        </div>
        <?php
        include __DIR__ . '/../Views/footer.php';
        $html = ob_get_clean();
        
        return $this->htmlResponse($html);
    }
    
    #[Route('/auth/login', methods: ['POST'])]
    public function login(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        if (!$this->verifyCsrf()) {
            $this->setFlash('error', 'Неверный токен безопасности');
            return $this->redirect('/auth/login');
        }
        
        $postData = $request->getParsedBody() ?? [];
        $phone = $postData['phone'] ?? '';
        $password = $postData['password'] ?? '';
        
        $cleanPhone = preg_replace('/\D/', '', $phone);
        $user = User::findByPhone($cleanPhone);
        
        if ($user && $user->verifyPassword($password)) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user->getId();
            $_SESSION['user_name'] = $user->getName();
            $_SESSION['user_phone'] = $user->getPhone();
            return $this->redirect('/account');
        }
        
        $this->setFlash('error', 'Неверный телефон или пароль');
        return $this->redirect('/auth/login');
    }
    
    #[Route('/auth/register', methods: ['GET'])]
    public function registerForm(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        $title = 'Регистрация - Стоматология Вильдан';
        ob_start();
        include __DIR__ . '/../Views/header.php';
        ?>
        <div class="auth-container">
            <div class="auth-header">
                <h2>Регистрация</h2>
                <p>Создайте аккаунт для записи к врачу</p>
            </div>
            <div class="auth-body">
                <form method="POST" action="/auth/register" class="auth-form">
                    <?= $this->csrfField() ?>
                    <div class="form-group">
                        <label>Имя</label>
                        <input type="text" name="name" placeholder="Введите ваше имя" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" placeholder="example@mail.ru" required>
                    </div>
                    <div class="form-group">
                        <label>Телефон</label>
                        <input type="tel" name="phone" placeholder="+7 999 123-45-67" required>
                    </div>
                    <div class="form-group">
                        <label>Пароль</label>
                        <input type="password" name="password" placeholder="Минимум 6 символов" required>
                    </div>
                    <button type="submit" class="auth-btn">Зарегистрироваться</button>
                </form>
                <div class="auth-footer">
                    <a href="/auth/login">Уже есть аккаунт? Войти</a>
                </div>
            </div>
        </div>
        <?php
        include __DIR__ . '/../Views/footer.php';
        $html = ob_get_clean();
        
        return $this->htmlResponse($html);
    }
    
    #[Route('/auth/register', methods: ['POST'])]
    public function register(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        if (!$this->verifyCsrf()) {
            $this->setFlash('error', 'Неверный токен безопасности');
            return $this->redirect('/auth/register');
        }
        
        $postData = $request->getParsedBody() ?? [];
        $name = trim($postData['name'] ?? '');
        $email = trim($postData['email'] ?? '');
        $phone = trim($postData['phone'] ?? '');
        $password = $postData['password'] ?? '';
        
        if (!$this->validateName($name)) {
            $this->setFlash('error', 'Имя должно содержать от 2 до 100 символов');
            return $this->redirect('/auth/register');
        }
        
        if (!$this->validateEmail($email)) {
            $this->setFlash('error', 'Введите корректный email');
            return $this->redirect('/auth/register');
        }
        
        if (!$this->validatePhone($phone)) {
            $this->setFlash('error', 'Введите корректный номер телефона');
            return $this->redirect('/auth/register');
        }
        
        if (!$this->validatePassword($password)) {
            $this->setFlash('error', 'Пароль должен содержать минимум 6 символов');
            return $this->redirect('/auth/register');
        }
        
        $cleanPhone = preg_replace('/\D/', '', $phone);
        
        if (User::findByPhone($cleanPhone)) {
            $this->setFlash('error', 'Пользователь с таким телефоном уже существует');
            return $this->redirect('/auth/register');
        }
        
        if (User::findByEmail($email)) {
            $this->setFlash('error', 'Пользователь с таким email уже существует');
            return $this->redirect('/auth/register');
        }
        
        $user = new User(null, $name, $email, $cleanPhone, $password);
        
        if ($user->save()) {
            $this->setFlash('success', 'Регистрация успешна! Теперь вы можете войти.');
            return $this->redirect('/auth/login');
        }
        
        $this->setFlash('error', 'Произошла ошибка при создании аккаунта');
        return $this->redirect('/auth/register');
    }
    
    #[Route('/auth/logout', methods: ['GET'])]
    public function logout(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        session_destroy();
        return $this->redirect('/');
    }
}