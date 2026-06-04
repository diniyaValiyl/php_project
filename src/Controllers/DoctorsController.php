<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Config;
use App\Attributes\Route;
use App\Models\Doctor;
use App\Models\Appointment;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;

class DoctorsController extends Controller
{
    #[Route('/doctors', methods: ['GET'])]
    public function index(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        $doctors = Doctor::all();
        $title = 'Наши врачи - Стоматология Вильдан';
        ob_start();
        include __DIR__ . '/../Views/header.php';
        ?>

        <div class="container">
            <h2 class="section-title">Наши врачи</h2>
            <div class="doctors-grid">
                <?php foreach ($doctors as $doc): ?>
                    <?php
                    $imgName = '';
                    if (strpos($doc->getName(), 'Эргашев') !== false) $imgName = 'ergashev';
                    elseif (strpos($doc->getName(), 'Валиуллина') !== false) $imgName = 'valiullina';
                    elseif (strpos($doc->getName(), 'Вильданов') !== false) $imgName = 'vildanov';
                    elseif (strpos($doc->getName(), 'Гарифуллина') !== false) $imgName = 'garifullina';
                    else $imgName = 'doctor-default';
                    ?>
                    <div class="doctor-card">
                        <img src="/images/<?= $imgName ?>.jpg" alt="<?= htmlspecialchars($doc->getName()) ?>" onerror="this.src='/images/doctor-default.jpg'">
                        <h3><?= htmlspecialchars($doc->getName()) ?></h3>
                        <p class="specialization"><?= htmlspecialchars($doc->getSpecialization()) ?></p>
                        <p class="schedule">Стаж: <?= $doc->getExperience() ?> лет</p>
                        <a href="/doctors/show?id=<?= $doc->getId() ?>" class="btn-small">Записаться</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php
        include __DIR__ . '/../Views/footer.php';
        $html = ob_get_clean();
        
        return $this->htmlResponse($html);
    }

    #[Route('/doctors/show', methods: ['GET'])]
    public function show(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        $id = (int)($params['id'] ?? 0);
        $doctor = Doctor::find($id);

        if (!$doctor) {
            $title = 'Врач не найден - Стоматология Вильдан';
            ob_start();
            include __DIR__ . '/../Views/header.php';
            ?>
            <div class="container" style="text-align: center;">
                <div class="error-message">
                    <h2>Врач не найден</h2>
                </div>
                <a href="/doctors" class="btn">Назад к врачам</a>
            </div>
            <?php
            include __DIR__ . '/../Views/footer.php';
            $html = ob_get_clean();
            return $this->htmlResponse($html);
        }

        $title = $doctor->getName() . ' - Стоматология Вильдан';
        
        $queryParams = $request->getQueryParams();
        $selectedDate = $queryParams['date'] ?? '';
        $availableHours = [];
        
        if ($selectedDate && $this->validateDate($selectedDate, true)) {
            $availableHours = $doctor->getAvailableHours($selectedDate);
        }
        
        ob_start();
        include __DIR__ . '/../Views/header.php';
        ?>

        <div class="container">
            <h2 class="section-title"><?= htmlspecialchars($doctor->getName()) ?></h2>
            <p style="text-align: center; margin-bottom: 30px;">
                <?= htmlspecialchars($doctor->getSpecialization()) ?> | Стаж: <?= $doctor->getExperience() ?> лет
            </p>
            <p style="text-align: center; margin-bottom: 30px; color: #2e7d32;">
                Расписание: <?= $doctor->getScheduleText() ?>
            </p>

            <?php if (!isset($_SESSION['user_id']) && !isset($_SESSION['is_doctor'])): ?>
                <div style="text-align: center; margin-top: 30px;">
                    <p>Для записи необходимо <a href="/auth/login">войти</a> или <a href="/auth/register">зарегистрироваться</a></p>
                    <a href="/doctors" class="btn">Назад к врачам</a>
                </div>
            <?php else: ?>
                <div class="form-container" style="max-width: 500px; margin: 0 auto;">
                    <h3 style="color: #2e7d32; margin-bottom: 20px;">Запись на приём</h3>
                    
                    <form method="GET" action="/doctors/show" class="auth-form" style="margin-bottom: 20px;">
                        <input type="hidden" name="id" value="<?= $doctor->getId() ?>">
                        <div class="form-group">
                            <label>Выберите дату</label>
                            <input type="date" name="date" 
                                   min="<?= date('Y-m-d', strtotime('+1 day')) ?>" 
                                   max="<?= date('Y-m-d', strtotime('+3 months')) ?>" 
                                   value="<?= htmlspecialchars($selectedDate) ?>"
                                   required>
                        </div>
                        <button type="submit" class="btn" style="width: 100%;">Показать свободное время</button>
                    </form>
                    
                    <?php if ($selectedDate && $this->validateDate($selectedDate, true)): ?>
                        <?php if (empty($availableHours)): ?>
                            <div class="error-message" style="text-align: center;">
                                <p>На выбранную дату нет свободного времени</p>
                                <p>Попробуйте выбрать другую дату</p>
                            </div>
                        <?php else: ?>
                            <form method="POST" action="/doctors/book" class="auth-form">
                                <?= $this->csrfField() ?>
                                <input type="hidden" name="doctor_id" value="<?= $doctor->getId() ?>">
                                <input type="hidden" name="date" value="<?= htmlspecialchars($selectedDate) ?>">
                                
                                <div class="form-group">
                                    <label>Выберите время (свободно: <?= count($availableHours) ?> окон)</label>
                                    <select name="time" required>
                                        <option value="">Выберите время</option>
                                        <?php foreach ($availableHours as $hour): ?>
                                            <option value="<?= htmlspecialchars($hour) ?>"><?= htmlspecialchars($hour) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>Вы записываетесь на:</label>
                                    <p style="background: #e8f5e9; padding: 10px; border-radius: 8px;">
                                        Дата: <?= date('d.m.Y', strtotime($selectedDate)) ?> | Время: <span id="selectedTime">--:--</span>
                                    </p>
                                </div>
                                
                                <button type="submit" class="auth-btn">Подтвердить запись</button>
                            </form>
                        <?php endif; ?>
                    <?php elseif ($selectedDate): ?>
                        <div class="error-message" style="text-align: center;">
                            <p>Некорректная дата</p>
                        </div>
                    <?php else: ?>
                        <div class="info-message" style="text-align: center; background: #e3f2fd; padding: 20px; border-radius: 12px;">
                            <p>Сначала выберите дату, чтобы увидеть свободное время</p>
                        </div>
                    <?php endif; ?>
                    
                    <div style="text-align: center; margin-top: 20px;">
                        <a href="/doctors" class="btn-outline">Назад к врачам</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <script>
            const timeSelect = document.querySelector('select[name="time"]');
            const selectedTimeSpan = document.getElementById('selectedTime');
            
            if (timeSelect && selectedTimeSpan) {
                timeSelect.addEventListener('change', function() {
                    if (this.value) {
                        selectedTimeSpan.textContent = this.value;
                    } else {
                        selectedTimeSpan.textContent = '--:--';
                    }
                });
            }
        </script>

        <?php
        include __DIR__ . '/../Views/footer.php';
        $html = ob_get_clean();
        
        return $this->htmlResponse($html);
    }

    #[Route('/doctors/book', methods: ['POST'])]
    public function book(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        if (!$this->verifyCsrf()) {
            $this->setFlash('error', 'Неверный токен безопасности');
            return $this->redirect('/doctors');
        }

        if (!isset($_SESSION['user_id'])) {
            return $this->redirect('/auth/login');
        }

        $postData = $request->getParsedBody() ?? [];
        $doctorId = (int)($postData['doctor_id'] ?? 0);
        $date = $postData['date'] ?? '';
        $time = $postData['time'] ?? '';

        if (!$doctorId || !$date || !$time) {
            $this->setFlash('error', 'Заполните все поля');
            return $this->redirect('/doctors/show?id=' . $doctorId);
        }

        if (!$this->validateDate($date, false)) {
            $this->setFlash('error', 'Нельзя записаться на прошедшую или сегодняшнюю дату');
            return $this->redirect('/doctors/show?id=' . $doctorId);
        }

        $doctor = Doctor::find($doctorId);
        if (!$doctor) {
            $this->setFlash('error', 'Врач не найден');
            return $this->redirect('/doctors');
        }

        $pdo = Database::getConnection();
        
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM appointments 
                WHERE doctor_id = ? AND date = ? AND time = ? AND status = 'confirmed'
            ");
            $stmt->execute([$doctorId, $date, $time]);
            $isBooked = $stmt->fetchColumn() > 0;
            
            if ($isBooked) {
                $pdo->rollBack();
                $this->setFlash('error', 'Время ' . $this->escape($time) . ' уже занято');
                return $this->redirect('/doctors/show?id=' . $doctorId);
            }
            
            $appointment = new Appointment(
                null,
                $_SESSION['user_id'],
                $doctorId,
                $date,
                $time,
                'confirmed'
            );
            
            if ($appointment->save()) {
                $pdo->commit();
                $this->setFlash('success', 'Вы записаны к врачу ' . $this->escape($doctor->getName()) . ' на ' . $date . ' в ' . $time);
                return $this->redirect('/account');
            } else {
                $pdo->rollBack();
                $this->setFlash('error', 'Ошибка при создании записи');
                return $this->redirect('/doctors/show?id=' . $doctorId);
            }
        } catch (\Exception $e) {
            $pdo->rollBack();
            $config = Config::getInstance();
            $config->logError($e->getMessage(), $e);
            $this->setFlash('error', 'Произошла ошибка сервера');
            return $this->redirect('/doctors/show?id=' . $doctorId);
        }
    }
}