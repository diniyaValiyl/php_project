<?php
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Стоматология Вильдан' ?></title>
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
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="/account">Личный кабинет</a>
                <a href="/auth/logout">Выйти</a>
            <?php elseif (isset($_SESSION['is_doctor'])): ?>
                <a href="/doctor/panel">Панель врача</a>
                <a href="/doctor/logout">Выйти</a>
            <?php else: ?>
                <a href="/auth/login">Вход</a>
                <a href="/auth/register">Регистрация</a>
                <a href="/doctor/login">Вход для врачей</a>
            <?php endif; ?>
        </div>
    </div>