<?php

declare(strict_types=1);

namespace App\WebSocket;

use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;

class ChatServer implements MessageComponentInterface
{
    private array $clients = [];
    private array $users = [];

    public function onOpen(ConnectionInterface $conn): void
    {
        $this->clients[$conn->resourceId] = $conn;
        echo "Новое подключение: {$conn->resourceId}\n";
    }

    public function onMessage(ConnectionInterface $from, $msg): void
    {
        $data = json_decode($msg, true);
        
        if (!$data) {
            return;
        }
        
        if ($data['type'] === 'register') {
            $this->users[$from->resourceId] = [
                'name' => $data['name'],
                'user_id' => $data['user_id'],
                'doctor_id' => $data['doctor_id'],
                'appointment_id' => $data['appointment_id']
            ];
            
            $from->send(json_encode([
                'type' => 'registered',
                'message' => 'Вы подключены к чату'
            ]));
            
            echo "Пользователь {$data['name']} зарегистрирован\n";
            return;
        }
        
        if ($data['type'] === 'message') {
            $user = $this->users[$from->resourceId] ?? null;
            if ($user) {
                foreach ($this->clients as $client) {
                    if ($client !== $from) {
                        $client->send(json_encode([
                            'type' => 'message',
                            'name' => $user['name'],
                            'text' => $data['text'],
                            'time' => date('H:i:s')
                        ]));
                    }
                }
            }
        }
    }

    public function onClose(ConnectionInterface $conn): void
    {
        $user = $this->users[$conn->resourceId] ?? null;
        if ($user) {
            echo "Пользователь {$user['name']} отключился\n";
        }
        
        unset($this->clients[$conn->resourceId]);
        unset($this->users[$conn->resourceId]);
    }

    public function onError(ConnectionInterface $conn, \Exception $e): void
    {
        echo "Ошибка: {$e->getMessage()}\n";
        $conn->close();
    }
}