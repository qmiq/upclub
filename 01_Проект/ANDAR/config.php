<?php

// Данные для подключения к MySQL.
// После импорта database.sql поменяй логин и пароль, если они отличаются.
$dbHost = 'localhost';
$dbName = 'andar';
$dbUser = 'root';
$dbPassword = '';

function connectToDatabase(): PDO
{
    global $dbHost, $dbName, $dbUser, $dbPassword;

    $dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";

    return new PDO($dsn, $dbUser, $dbPassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
