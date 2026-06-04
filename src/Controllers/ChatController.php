<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Attributes\Route;
use App\Models\Doctor;
use App\Core\Database;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;

class ChatController extends Controller
{
    #[Route('/chat/doctor/{id}', methods: ['GET'])]
    public function chatWithDoctor(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        if (!isset($_SESSION['user_id'])) {
            return $this->redirect('/auth/login');
        }

        $doctorId = (int)($params['id'] ?? 0);
        $appointmentId = (int)($params['appointment_id'] ?? 0);
        $userId = $_SESSION['user_id'];
        $userName = $_SESSION['user_name'];

        $doctor = Doctor::find($doctorId);
        if (!$doctor) {
            return $this->redirect('/account');
        }

        $pdo = Database::getConnection();
        
        $stmt = $pdo->prepare("
            SELECT m.* 
            FROM messages m
            WHERE (from_user_id = ? AND to_user_id = ?)
               OR (from_user_id = ? AND to_user_id = ?)
            ORDER BY m.created_at ASC
        ");
        $stmt->execute([$userId, $doctorId, $doctorId, $userId]);
        $messages = $stmt->fetchAll();

        $title = 'Чат с врачом - Стоматология Вильдан';
        ob_start();
        include __DIR__ . '/../Views/header.php';
        ?>

        <div class="chat-container">
            <div class="chat-header">
                <h3>Чат с врачом</h3>
                <div class="chat-subtitle"><?= htmlspecialchars($doctor->getName()) ?></div>
            </div>
            <div class="chat-status" id="status">Вы подключены к чату</div>
            <div class="chat-messages" id="messages">
                <?php if (empty($messages)): ?>
                    <div class="message message-system">Нет сообщений. Напишите врачу.</div>
                <?php else: ?>
                    <?php foreach ($messages as $msg): ?>
                        <?php
                        $isSelf = ($msg['from_user_id'] == $userId);
                        $senderName = $msg['from_name'] ?? ($isSelf ? $userName : $doctor->getName());
                        $time = date('d.m.Y H:i:s', strtotime($msg['created_at']));
                        ?>
                        <div class="message <?= $isSelf ? 'message-self' : 'message-other' ?>">
                            <div class="message-name"><?= htmlspecialchars($senderName) ?></div>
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
            <a href="/account">Назад в личный кабинет</a>
        </div>

        <script>
            const doctorId = <?= $doctorId ?>;
            const doctorName = '<?= htmlspecialchars($doctor->getName()) ?>';
            const patientId = <?= $userId ?>;
            const patientName = '<?= htmlspecialchars($userName) ?>';
            const appointmentId = <?= $appointmentId ?>;
            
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
                fetch('/api/chat/messages?appointment_id=' + appointmentId + '&with_user_id=' + doctorId)
                    .then(response => response.json())
                    .then(messages => {
                        if (Array.isArray(messages) && messages.length > 0) {
                            if (messages.length > lastMessageCount) {
                                for (let i = lastMessageCount; i < messages.length; i++) {
                                    const msg = messages[i];
                                    const isSelf = msg.from_user_id == patientId;
                                    const name = msg.from_name || (isSelf ? patientName : doctorName);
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
                        to_user_id: doctorId,
                        appointment_id: appointmentId,
                        message: text
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const now = new Date();
                        const time = formatTime(now);
                        addMessage(patientName, text, time, true);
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
        
        $response->getBody()->write($html);
        return $response->withHeader('Content-Type', 'text/html; charset=utf-8');
    }
}