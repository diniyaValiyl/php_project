<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Attributes\Route;
use App\Models\Appointment;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;

class AccountController extends Controller
{
    #[Route('/account', methods: ['GET'])]
    public function index(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        if (!isset($_SESSION['user_id'])) {
            return $this->redirect('/auth/login');
        }

        $userId = $_SESSION['user_id'];
        $userName = $_SESSION['user_name'];
        $userPhone = $_SESSION['user_phone'];

        $appointments = Appointment::findByUser($userId);

        $activeCount = 0;
        foreach ($appointments as $app) {
            if ($app->getStatus() === 'confirmed') {
                $activeCount++;
            }
        }

        $totalCount = count($appointments);
        
        $flash = $this->getFlash();

        ob_start();
        ?>
        <!DOCTYPE html>
        <html lang="ru">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Личный кабинет - Стоматология Вильдан</title>
            <link rel="stylesheet" href="/css/style.css">
        </head>
        <body>
            <div class="header">
                <div class="logo">
                    <img src="/images/logo.png" alt="Логотип" onerror="this.src='/images/doctor-default.jpg'">
                    <h1>Стоматология Вильдан</h1>
                </div>
                <div class="nav">
                    <a href="/">Главная</a>
                    <a href="/doctors">Врачи</a>
                    <a href="/account">Личный кабинет</a>
                    <a href="/auth/logout">Выйти</a>
                </div>
            </div>

            <div class="container">
                <?php if ($flash): ?>
                    <div class="<?= $flash['type'] === 'error' ? 'error-message' : 'success-message' ?>">
                        <?= $this->escape($flash['message']) ?>
                    </div>
                <?php endif; ?>
                
                <div class="account-header">
                    <h2>Личный кабинет</h2>
                    <p>Здравствуйте, <?= $this->escape($userName) ?>!</p>
                    <div class="account-stats">
                        <div class="stat-card">
                            <div class="stat-number"><?= $activeCount ?></div>
                            <div class="stat-label">Активных записей</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?= $totalCount ?></div>
                            <div class="stat-label">Всего записей</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?= $this->escape($userPhone) ?></div>
                            <div class="stat-label">Ваш телефон</div>
                        </div>
                    </div>
                </div>

                <h3 style="color: #2e7d32; margin-bottom: 20px;">Мои записи</h3>

                <?php if (empty($appointments)): ?>
                    <div style="text-align: center; padding: 40px; background: #f8f9fa; border-radius: 12px;">
                        <p style="color: #666;">У вас нет записей</p>
                        <a href="/doctors" class="btn" style="margin-top: 15px;">Записаться к врачу</a>
                    </div>
                <?php else: ?>
                    <div class="appointment-list">
                        <?php foreach ($appointments as $app): ?>
                            <div class="appointment-item">
                                <div class="appointment-info">
                                    <h3><?= $this->escape($app->doctorName ?? 'Врач') ?></h3>
                                    <p>Дата: <?= $this->escape($app->getDate()) ?> | Время: <?= $this->escape($app->getTime()) ?></p>
                                    <p><span class="appointment-status <?= $app->getStatus() === 'confirmed' ? 'status-confirmed' : 'status-cancelled' ?>">
                                        <?= $app->getStatus() === 'confirmed' ? 'Подтверждена' : 'Отменена' ?>
                                    </span></p>
                                </div>
                                <div class="appointment-actions">
                                    <?php if ($app->getStatus() === 'confirmed'): ?>
                                        <form method="POST" action="/account/cancel" style="display: inline;">
                                            <?= $this->csrfField() ?>
                                            <input type="hidden" name="appointment_id" value="<?= $app->getId() ?>">
                                            <button type="submit" class="btn-cancel">Отменить</button>
                                        </form>
                                        <a href="/chat/doctor/<?= $app->getDoctorId() ?>?appointment_id=<?= $app->getId() ?>" class="btn-small">Написать врачу</a>
                                    <?php endif; ?>
                                    <?php if ($app->getStatus() === 'cancelled'): ?>
                                        <form method="POST" action="/account/delete" style="display: inline;">
                                            <?= $this->csrfField() ?>
                                            <input type="hidden" name="appointment_id" value="<?= $app->getId() ?>">
                                            <button type="submit" class="btn-delete">Удалить</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <div class="account-actions">
                    <a href="/doctors" class="btn">Новая запись</a>
                    <a href="/auth/logout" class="btn-outline">Выйти из аккаунта</a>
                </div>
            </div>

            <div class="footer">
                <div class="footer-content">
                    <div class="footer-section">
                        <h4>Стоматология Вильдан</h4>
                        <p>Современная стоматология с заботой о каждом пациенте</p>
                    </div>
                    <div class="footer-section">
                        <h4>Контакты</h4>
                        <p>г. Казань, ул. Примерная, д. 123</p>
                        <p>Телефон: +7 (843) 123-45-67</p>
                        <p>info@vildan-dentistry.ru</p>
                    </div>
                    <div class="footer-section">
                        <h4>Режим работы</h4>
                        <p>Пн-Пт: 8:00 - 20:00</p>
                        <p>Сб: 8:00 - 14:00</p>
                        <p>Вс: выходной</p>
                    </div>
                </div>
                <div class="footer-bottom">
                    <p>© 2026 Стоматология Вильдан. Все права защищены.</p>
                </div>
            </div>

            <script src="/js/main.js"></script>
        </body>
        </html>
        <?php
        $html = ob_get_clean();
        
        $response->getBody()->write($html);
        return $response->withHeader('Content-Type', 'text/html; charset=utf-8');
    }

    #[Route('/account/cancel', methods: ['POST'])]
    public function cancel(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        if (!isset($_SESSION['user_id'])) {
            return $this->redirect('/auth/login');
        }

        if (!$this->verifyCsrf()) {
            $this->setFlash('error', 'Неверный токен безопасности');
            return $this->redirect('/account');
        }

        $postData = $request->getParsedBody() ?? [];
        $id = (int)($postData['appointment_id'] ?? 0);
        $appointment = Appointment::find($id);
        
        if ($appointment && $appointment->getUserId() === $_SESSION['user_id'] && $appointment->getStatus() === 'confirmed') {
            $appointment->setStatus('cancelled');
            $appointment->save();
            $this->setFlash('success', 'Запись отменена');
        } else {
            $this->setFlash('error', 'Запись не найдена');
        }

        return $this->redirect('/account');
    }

    #[Route('/account/delete', methods: ['POST'])]
    public function delete(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        if (!isset($_SESSION['user_id'])) {
            return $this->redirect('/auth/login');
        }

        if (!$this->verifyCsrf()) {
            $this->setFlash('error', 'Неверный токен безопасности');
            return $this->redirect('/account');
        }

        $postData = $request->getParsedBody() ?? [];
        $id = (int)($postData['appointment_id'] ?? 0);
        $appointment = Appointment::find($id);
        
        if ($appointment && $appointment->getUserId() === $_SESSION['user_id'] && $appointment->getStatus() === 'cancelled') {
            $appointment->delete();
            $this->setFlash('success', 'Запись удалена');
        } else {
            $this->setFlash('error', 'Запись не найдена');
        }

        return $this->redirect('/account');
    }
}