<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Attributes\Route;
use App\Models\Doctor;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;

class HomeController extends Controller
{
    #[Route('/', methods: ['GET'])]
    public function index(ServerRequestInterface $request, ResponseInterface $response, array $params = []): ResponseInterface
    {
        $doctors = Doctor::all();
        $title = 'Главная - Стоматология Вильдан';
        
        ob_start();
        include __DIR__ . '/../Views/header.php';
        ?>
        
        <div class="hero">
            <h1>Ваша улыбка - наша забота</h1>
            <p>Современная стоматология с заботой о каждом пациенте</p>
            <a href="/doctors" class="btn">Записаться на приём</a>
        </div>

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

        <div class="container">
            <h2 class="section-title">О клинике</h2>
            <div class="about-clinic">
                <img src="/images/clinic1.jpg" alt="Клиника" onerror="this.src='/images/clinic1.jpg'">
                <div class="about-text">
                    <h3>Стоматология Вильдан</h3>
                    <p>Мы предоставляем полный спектр стоматологических услуг с использованием современных технологий и материалов. Наша команда — это профессионалы с многолетним опытом работы.</p>
                    <ul>
                        <li>Современное оборудование</li>
                        <li>Безболезненное лечение</li>
                        <li>Индивидуальный подход</li>
                        <li>Доступные цены</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="container">
            <h2 class="section-title">Наши сертификаты</h2>
            <div class="certificates">
                <img src="/images/certificate1.jpg" alt="Сертификат 1" onerror="this.src='/images/certificate1.jpg'">
                <img src="/images/certificate2.jpg" alt="Сертификат 2" onerror="this.src='/images/certificate2.jpg'">
                <img src="/images/certificate3.jpg" alt="Сертификат 3" onerror="this.src='/images/certificate3.jpg'">
            </div>
        </div>

        <?php
        include __DIR__ . '/../Views/footer.php';
        $html = ob_get_clean();
        
        $response->getBody()->write($html);
        return $response->withHeader('Content-Type', 'text/html; charset=utf-8');
    }
}