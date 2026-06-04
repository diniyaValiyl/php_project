<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Attributes\Route;
use App\Models\Doctor;
use App\Core\Database;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;

class DoctorAuthController extends Controller
{
    #[Route('/doctor/login', methods: ['GET'])]
    public function loginForm(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        $title = 'Вход для врачей - Стоматология Вильдан';
        ob_start();
        include __DIR__ . '/../Views/header.php';
        ?>

        <div class="auth-container">
            <div class="auth-header">
                <h2>Вход для врачей</h2>
                <p>Доступ только для сотрудников клиники</p>
            </div>
            <div class="auth-body">
                <form method="POST" action="/doctor/login" class="auth-form">
                    <?= $this->csrfField() ?>
                    <div class="form-group">
                        <label>ID врача</label>
                        <input type="number" name="doctor_id" placeholder="Введите ID врача" required>
                    </div>
                    <div class="form-group">
                        <label>Пароль</label>
                        <input type="password" name="password" placeholder="Введите пароль" required>
                    </div>
                    <button type="submit" class="auth-btn">Войти</button>
                </form>
                <div class="auth-footer">
                    <a href="/">На главную</a>
                </div>
            </div>
        </div>

        <?php
        include __DIR__ . '/../Views/footer.php';
        $html = ob_get_clean();
        
        return $this->htmlResponse($html);
    }

    #[Route('/doctor/login', methods: ['POST'])]
    public function login(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        if (!$this->verifyCsrf()) {
            $this->setFlash('error', 'Неверный токен безопасности. Обновите страницу.');
            return $this->redirect('/doctor/login');
        }

        $postData = $request->getParsedBody() ?? [];
        $doctorId = (int)($postData['doctor_id'] ?? 0);
        $password = $postData['password'] ?? '';

        $doctor = Doctor::find($doctorId);

        if ($doctor && $password === '123456') {
            session_regenerate_id(true);
            $_SESSION['doctor_id'] = $doctor->getId();
            $_SESSION['doctor_name'] = $doctor->getName();
            $_SESSION['is_doctor'] = true;
            return $this->redirect('/doctor/panel');
        } else {
            $this->setFlash('error', 'Неверный ID врача или пароль');
            return $this->redirect('/doctor/login');
        }
    }

    #[Route('/doctor/panel', methods: ['GET'])]
    public function panel(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        if (!isset($_SESSION['is_doctor'])) {
            return $this->redirect('/doctor/login');
        }

        $doctorId = $_SESSION['doctor_id'];
        $doctorName = $_SESSION['doctor_name'];

        $pdo = Database::getConnection();
        
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                from_user_id INTEGER NOT NULL,
                to_user_id INTEGER NOT NULL,
                from_name TEXT DEFAULT '',
                appointment_id INTEGER,
                message TEXT NOT NULL,
                is_read INTEGER DEFAULT 0,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        $stmt = $pdo->prepare("
            SELECT DISTINCT 
                u.id as user_id,
                u.name as user_name,
                u.phone,
                (SELECT message FROM messages WHERE from_user_id = u.id AND to_user_id = ? ORDER BY created_at DESC LIMIT 1) as last_message,
                (SELECT created_at FROM messages WHERE from_user_id = u.id AND to_user_id = ? ORDER BY created_at DESC LIMIT 1) as last_date
            FROM messages m
            JOIN users u ON m.from_user_id = u.id
            WHERE m.to_user_id = ?
            GROUP BY u.id
            ORDER BY last_date DESC
        ");
        $stmt->execute([$doctorId, $doctorId, $doctorId]);
        $patients = $stmt->fetchAll();

        $title = 'Панель врача - Стоматология Вильдан';
        ob_start();
        include __DIR__ . '/../Views/header.php';
        ?>

        <div class="container">
            <h2 class="section-title">Панель врача</h2>
            
            <div class="doctor-info">
                <h3>Доктор: <?= htmlspecialchars($doctorName) ?></h3>
                <p>ID: <?= $doctorId ?></p>
            </div>
            
            <div class="patients-list">
                <h3 style="color: #2e7d32; margin-bottom: 20px;">Чаты с пациентами</h3>

                <?php if (empty($patients)): ?>
                    <div class="empty-message">
                        <p>Нет активных чатов с пациентами</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($patients as $patient): ?>
                        <?php
                        $lastMsg = htmlspecialchars(substr($patient['last_message'] ?? '', 0, 50));
                        $lastDate = $patient['last_date'] ? date('d.m.Y H:i:s', strtotime($patient['last_date'])) : '';
                        ?>
                        <div class="patient-card">
                            <div class="patient-info">
                                <h3><?= htmlspecialchars($patient['user_name']) ?></h3>
                                <p>Телефон: <?= htmlspecialchars($patient['phone']) ?></p>
                                <div class="last-message">
                                    <?= $lastMsg ?>
                                    <br><small><?= $lastDate ?></small>
                                </div>
                            </div>
                            <a href="/doctor/chat?user_id=<?= $patient['user_id'] ?>" class="chat-link">Ответить</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <?php
        include __DIR__ . '/../Views/footer.php';
        $html = ob_get_clean();
        
        return $this->htmlResponse($html);
    }

    #[Route('/doctor/chat', methods: ['GET'])]
    public function chat(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        if (!isset($_SESSION['is_doctor'])) {
            return $this->redirect('/doctor/login');
        }

        $doctorId = $_SESSION['doctor_id'];
        $doctorName = $_SESSION['doctor_name'];
        $userId = (int)($params['user_id'] ?? 0);

        if (!$userId) {
            return $this->redirect('/doctor/panel');
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $patient = $stmt->fetch();

        if (!$patient) {
            return $this->redirect('/doctor/panel');
        }

        $stmt = $pdo->prepare("
            SELECT m.* 
            FROM messages m
            WHERE (from_user_id = ? AND to_user_id = ?)
            OR (from_user_id = ? AND to_user_id = ?)
            ORDER BY m.created_at ASC
        ");
        $stmt->execute([$userId, $doctorId, $doctorId, $userId]);
        $messages = $stmt->fetchAll();

        $title = 'Чат с пациентом - Стоматология Вильдан';
        ob_start();
        include __DIR__ . '/../Views/header.php';
        ?>

        <div class="chat-container">
            <div class="chat-header">
                <h3>Чат с пациентом</h3>
                <div class="chat-subtitle">
                    <?= htmlspecialchars($patient['name']) ?> (тел. <?= htmlspecialchars($patient['phone']) ?>)
                </div>
            </div>
            <div class="chat-status" id="status">
                Вы подключены к чату
            </div>
            <div class="chat-messages" id="messages">
                <?php if (empty($messages)): ?>
                    <div class="message message-system">Нет сообщений. Напишите пациенту.</div>
                <?php else: ?>
                    <?php foreach ($messages as $msg): ?>
                        <?php
                        $isSelf = ($msg['from_user_id'] == $doctorId);
                        $name = $msg['from_name'] ?? ($isSelf ? $doctorName : $patient['name']);
                        $time = date('d.m.Y H:i:s', strtotime($msg['created_at']));
                        ?>
                        <div class="message <?= $isSelf ? 'message-self' : 'message-other' ?>">
                            <div class="message-name"><?= htmlspecialchars($name) ?></div>
                            <div><?= htmlspecialchars($msg['message']) ?></div>
                            <div class="message-time"><?= $time ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="chat-input">
                <input type="text" id="messageInput" placeholder="Введите сообщение...">
                <button id="sendBtn">Отправить</button>
            </div>
        </div>

        <div class="chat-back">
            <a href="/doctor/panel">← Назад к списку чатов</a>
        </div>

        <script>
            const doctorId = <?= $doctorId ?>;
            const doctorName = '<?= htmlspecialchars($doctorName) ?>';
            const patientId = <?= $userId ?>;
            const patientName = '<?= htmlspecialchars($patient['name']) ?>';
            
            const messagesDiv = document.getElementById('messages');
            const messageInput = document.getElementById('messageInput');
            const sendBtn = document.getElementById('sendBtn');
            
            let lastMessageCount = <?= count($messages) ?>;
            
            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }
            
            function formatTime(date) {
                const day = String(date.getDate()).padStart(2, '0');
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const year = date.getFullYear();
                const hours = String(date.getHours()).padStart(2, '0');
                const minutes = String(date.getMinutes()).padStart(2, '0');
                const seconds = String(date.getSeconds()).padStart(2, '0');
                return `${day}.${month}.${year} ${hours}:${minutes}:${seconds}`;
            }
            
            function addMessage(name, text, time, isSelf) {
                const div = document.createElement('div');
                div.className = 'message ' + (isSelf ? 'message-self' : 'message-other');
                div.innerHTML = '<div class="message-name">' + escapeHtml(name) + '</div>' +
                    '<div>' + escapeHtml(text) + '</div>' +
                    '<div class="message-time">' + escapeHtml(time) + '</div>';
                messagesDiv.appendChild(div);
                messagesDiv.scrollTop = messagesDiv.scrollHeight;
            }
            
            function loadMessages() {
                fetch('/api/chat/messages?appointment_id=0&with_user_id=' + patientId)
                    .then(response => response.json())
                    .then(messages => {
                        if (Array.isArray(messages) && messages.length > 0) {
                            if (messages.length > lastMessageCount) {
                                for (let i = lastMessageCount; i < messages.length; i++) {
                                    const msg = messages[i];
                                    const isSelf = msg.from_user_id == doctorId;
                                    const name = msg.from_name || (isSelf ? doctorName : patientName);
                                    const msgDate = new Date(msg.created_at);
                                    const time = formatTime(msgDate);
                                    addMessage(name, msg.message, time, isSelf);
                                }
                                lastMessageCount = messages.length;
                            }
                        }
                    })
                    .catch(error => console.error('Error:', error));
            }
            
            function sendMessage() {
                const text = messageInput.value.trim();
                if (!text) return;
                
                fetch('/api/chat/send', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        to_user_id: patientId,
                        appointment_id: 0,
                        message: text
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const now = new Date();
                        const time = formatTime(now);
                        addMessage(doctorName, text, time, true);
                        messageInput.value = '';
                        lastMessageCount++;
                    } else {
                        alert(data.error);
                    }
                })
                .catch(error => console.error('Error:', error));
            }
            
            sendBtn.onclick = sendMessage;
            messageInput.onkeypress = function(e) {
                if (e.key === 'Enter') sendMessage();
            };
            
            setInterval(loadMessages, 3000);
            messagesDiv.scrollTop = messagesDiv.scrollHeight;
        </script>

        <?php
        include __DIR__ . '/../Views/footer.php';
        $html = ob_get_clean();
        
        return $this->htmlResponse($html);
    }

    #[Route('/doctor/logout', methods: ['GET'])]
    public function logout(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        unset($_SESSION['doctor_id']);
        unset($_SESSION['doctor_name']);
        unset($_SESSION['is_doctor']);
        return $this->redirect('/');
    }
}