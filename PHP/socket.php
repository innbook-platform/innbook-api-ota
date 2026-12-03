<?php
define('INNBOOK_SDK', 1);
require_once __DIR__ . '/config.php';

$host = 'sockota.inn-book.com';
$port = 44558;
$authKey = API_KEY; // ключ точки из config.php

$fp = stream_socket_client("tcp://$host:$port", $errno, $errstr, 30);

if (!$fp) {
    echo "Ошибка подключения: $errstr ($errno)\n";
    exit;
}

stream_set_blocking($fp, true); // Блокирующий режим

echo "Подключено к $host:$port\n";

while (!feof($fp)) {
    $line = fgets($fp);

    if ($line === false) {
        echo "Соединение прервано.\n";
        break;
    }

    $data = trim($line);
    if (!$data) continue;

    echo "Получено: $data\n";

    $json = @json_decode($data, true);
    if (!$json) {
        echo "Неверный JSON\n";
        continue;
    }

    if (isset($json['type']) && $json['type'] === 'auth') {
        echo "Авторизация...\n";
        $response = json_encode(['act' => 'auth', 'key' => $authKey]) . "\n";
        fwrite($fp, $response);
        echo "Отправлен ключ авторизации\n";

    } elseif (isset($json['type']) && $json['type'] === 'ping') {
        echo "Ping получен — отправляем pong\n";
        $pong = json_encode(['act' => 'pong']) . "\n";
        fwrite($fp, $pong);

    } else {
        echo "Другое сообщение:\n";
        print_r($json);
    }
}

fclose($fp);
echo "Соединение закрыто.\n";