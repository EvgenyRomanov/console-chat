<?php

use App\SocketClient;

/** @psalm-suppress MissingFile */
require __DIR__ . '/../vendor/autoload.php';

$client = new SocketClient();

if ($client->connect()) {
    $client->run();
} else {
    echo "Не удалось подключиться к серверу. Убедитесь, что сервер запущен." . PHP_EOL;
}
