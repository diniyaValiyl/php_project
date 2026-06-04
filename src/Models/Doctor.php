<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

class Doctor
{
    private ?int $id;
    private ?string $name;
    private ?string $specialization;
    private ?int $experience;
    
    private static array $schedules = [
        1 => [
            'mon' => ['8:00', '9:00', '10:00', '11:00', '12:00', '13:00', '14:00'],
            'tue' => ['14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00'],
            'wed' => ['8:00', '9:00', '10:00', '11:00', '12:00', '13:00', '14:00'],
            'thu' => ['14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00'],
            'fri' => ['8:00', '9:00', '10:00', '11:00', '12:00', '13:00', '14:00'],
            'sat' => ['8:00', '9:00', '10:00', '11:00', '12:00', '13:00', '14:00'],
            'sun' => []
        ],
        2 => [
            'mon' => ['14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00'],
            'tue' => ['14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00'],
            'wed' => ['14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00'],
            'thu' => ['14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00'],
            'fri' => ['14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00'],
            'sat' => ['8:00', '9:00', '10:00', '11:00', '12:00', '13:00', '14:00'],
            'sun' => []
        ],
        3 => [
            'mon' => ['8:00', '9:00', '10:00', '11:00', '12:00', '13:00', '14:00'],
            'tue' => ['8:00', '9:00', '10:00', '11:00', '12:00', '13:00', '14:00'],
            'wed' => ['8:00', '9:00', '10:00', '11:00', '12:00', '13:00', '14:00'],
            'thu' => ['8:00', '9:00', '10:00', '11:00', '12:00', '13:00', '14:00'],
            'fri' => ['8:00', '9:00', '10:00', '11:00', '12:00', '13:00', '14:00'],
            'sat' => [],
            'sun' => []
        ],
        4 => [
            'mon' => ['8:00', '9:00', '10:00', '11:00', '12:00', '13:00', '14:00'],
            'tue' => ['8:00', '9:00', '10:00', '11:00', '12:00', '13:00', '14:00'],
            'wed' => ['8:00', '9:00', '10:00', '11:00', '12:00', '13:00', '14:00'],
            'thu' => ['8:00', '9:00', '10:00', '11:00', '12:00', '13:00', '14:00'],
            'fri' => ['8:00', '9:00', '10:00', '11:00', '12:00', '13:00', '14:00'],
            'sat' => ['8:00', '9:00', '10:00', '11:00', '12:00', '13:00', '14:00'],
            'sun' => []
        ]
    ];
    
    public function __construct(
        ?int $id = null,
        ?string $name = null,
        ?string $specialization = null,
        ?int $experience = null
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->specialization = $specialization;
        $this->experience = $experience;
    }
    
    public static function all(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT * FROM doctors ORDER BY id");
        $rows = $stmt->fetchAll();
        
        $doctors = [];
        foreach ($rows as $row) {
            $doctors[] = new Doctor(
                (int)$row['id'],
                $row['name'],
                $row['specialization'],
                (int)$row['experience']
            );
        }
        return $doctors;
    }
    
    public static function find(int $id): ?Doctor
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM doctors WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        
        if ($row) {
            return new Doctor(
                (int)$row['id'],
                $row['name'],
                $row['specialization'],
                (int)$row['experience']
            );
        }
        return null;
    }
    
    public function getScheduleForDay(string $day): array
    {
        $dayMap = [
            'Monday' => 'mon',
            'Tuesday' => 'tue',
            'Wednesday' => 'wed',
            'Thursday' => 'thu',
            'Friday' => 'fri',
            'Saturday' => 'sat',
            'Sunday' => 'sun'
        ];
        
        $dayKey = $dayMap[$day] ?? 'mon';
        
        if ($this->id && isset(self::$schedules[$this->id][$dayKey])) {
            return self::$schedules[$this->id][$dayKey];
        }
        
        return [];
    }
    
    public function getAvailableHours(string $date): array
    {
        $dayOfWeek = date('l', strtotime($date));
        $allHours = $this->getScheduleForDay($dayOfWeek);
        
        if (empty($allHours)) {
            return [];
        }
        
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT time FROM appointments 
            WHERE doctor_id = ? AND date = ? AND status = 'confirmed'
        ");
        $stmt->execute([$this->id, $date]);
        $bookedTimes = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        return array_diff($allHours, $bookedTimes);
    }
    
    public function getScheduleText(): string
    {
        $schedules = [
            'ПН: ' . $this->formatScheduleDay('mon'),
            'ВТ: ' . $this->formatScheduleDay('tue'),
            'СР: ' . $this->formatScheduleDay('wed'),
            'ЧТ: ' . $this->formatScheduleDay('thu'),
            'ПТ: ' . $this->formatScheduleDay('fri'),
            'СБ: ' . $this->formatScheduleDay('sat'),
            'ВС: выходной'
        ];
        
        $text = [];
        foreach ($schedules as $s) {
            if (strpos($s, 'выходной') === false && strpos($s, ': ') !== false) {
                $parts = explode(': ', $s);
                if (!empty($parts[1])) {
                    $text[] = $s;
                }
            } elseif (strpos($s, 'выходной') !== false) {
                $text[] = $s;
            }
        }
        
        return implode(', ', $text);
    }
    
    public function formatScheduleDay(string $day): string
    {
        if (!isset(self::$schedules[$this->id][$day]) || empty(self::$schedules[$this->id][$day])) {
            return 'выходной';
        }
        
        $hours = self::$schedules[$this->id][$day];
        $first = $hours[0];
        $last = end($hours);
        
        return $first . ' - ' . $last;
    }
    
    public function getId(): ?int
    {
        return $this->id;
    }
    
    public function getName(): ?string
    {
        return $this->name;
    }
    
    public function getSpecialization(): ?string
    {
        return $this->specialization;
    }
    
    public function getExperience(): ?int
    {
        return $this->experience;
    }
    
    public function getImage(): string
    {
        $images = [
            1 => 'ergashev.jpg',
            2 => 'valiullina.jpg',
            3 => 'vildanov.jpg',
            4 => 'garifullina.jpg'
        ];
        
        $image = $images[$this->id] ?? 'doctor-default.jpg';
        
        if (file_exists(__DIR__ . '/../../public/images/' . $image)) {
            return '/images/' . $image;
        }
        
        return '/images/doctor-default.jpg';
    }
}