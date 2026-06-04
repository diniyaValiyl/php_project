<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Attributes\Route;
use App\Core\Database;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;

class ApiChatController extends Controller
{
    #[Route('/api/chat/send', methods: ['POST'])]
    public function sendMessage(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        $userId = $_SESSION['user_id'] ?? null;
        $doctorId = $_SESSION['doctor_id'] ?? null;
        $isDoctor = $_SESSION['is_doctor'] ?? false;
        
        $fromUserId = null;
        $fromName = null;
        
        if ($userId) {
            $fromUserId = $userId;
            $fromName = $_SESSION['user_name'] ?? 'Пациент';
        } elseif ($doctorId && $isDoctor) {
            $fromUserId = $doctorId;
            $fromName = $_SESSION['doctor_name'] ?? 'Врач';
        } else {
            $response->getBody()->write(json_encode(['error' => 'Unauthorized']));
            return $response->withHeader('Content-Type', 'application/json');
        }
        
        $postData = $request->getParsedBody() ?? [];
        $toUserId = (int)($postData['to_user_id'] ?? $params['to_user_id'] ?? 0);
        $appointmentId = (int)($postData['appointment_id'] ?? $params['appointment_id'] ?? 0);
        $message = trim($postData['message'] ?? $params['message'] ?? '');
        
        if (empty($message)) {
            $response->getBody()->write(json_encode(['error' => 'Сообщение не может быть пустым']));
            return $response->withHeader('Content-Type', 'application/json');
        }
        
        try {
            $pdo = Database::getConnection();
            
            $stmt = $pdo->prepare("
                INSERT INTO messages (from_user_id, to_user_id, from_name, appointment_id, message)
                VALUES (?, ?, ?, ?, ?)
            ");
            $result = $stmt->execute([$fromUserId, $toUserId, $fromName, $appointmentId, $message]);
            
            $response->getBody()->write(json_encode(['success' => $result, 'name' => $fromName]));
            return $response->withHeader('Content-Type', 'application/json');
        } catch (\Exception $e) {
            $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $response->withHeader('Content-Type', 'application/json');
        }
    }
    
    #[Route('/api/chat/messages', methods: ['GET'])]
    public function getMessages(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        $userId = $_SESSION['user_id'] ?? null;
        $doctorId = $_SESSION['doctor_id'] ?? null;
        $isDoctor = $_SESSION['is_doctor'] ?? false;
        
        $currentUserId = null;
        
        if ($userId) {
            $currentUserId = $userId;
        } elseif ($doctorId && $isDoctor) {
            $currentUserId = $doctorId;
        } else {
            $response->getBody()->write(json_encode(['error' => 'Unauthorized']));
            return $response->withHeader('Content-Type', 'application/json');
        }
        
        $queryParams = $request->getQueryParams();
        $appointmentId = (int)($queryParams['appointment_id'] ?? $params['appointment_id'] ?? 0);
        $withUserId = (int)($queryParams['with_user_id'] ?? $params['with_user_id'] ?? 0);
        
        try {
            $pdo = Database::getConnection();
            
            $stmt = $pdo->prepare("
                SELECT m.*, 
                       CASE 
                           WHEN m.from_user_id = ? THEN 'self'
                           ELSE 'other'
                       END as type
                FROM messages m
                WHERE (from_user_id = ? AND to_user_id = ?)
                   OR (from_user_id = ? AND to_user_id = ?)
                ORDER BY m.created_at ASC
            ");
            $stmt->execute([$currentUserId, $currentUserId, $withUserId, $withUserId, $currentUserId]);
            
            $messages = $stmt->fetchAll();
            
            foreach ($messages as &$msg) {
                $msg['time'] = date('H:i', strtotime($msg['created_at']));
            }
            
            $response->getBody()->write(json_encode($messages));
            return $response->withHeader('Content-Type', 'application/json');
        } catch (\Exception $e) {
            $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
            return $response->withHeader('Content-Type', 'application/json');
        }
    }
}