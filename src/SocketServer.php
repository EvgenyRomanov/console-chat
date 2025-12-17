<?php

declare(strict_types=1);

namespace App;

use Socket;

final class SocketServer
{
    private string $socketPath;
    private Socket|false $serverSocket;
    private Socket|false $clientSocket;

    // Цвета для вывода
    private const array COLORS = [
        'SERVER' => "\033[1;36m",  // Голубой
        'CLIENT' => "\033[1;32m",  // Зеленый
        'ERROR' => "\033[1;31m",  // Красный
        'INFO' => "\033[1;33m",  // Желтый
        'RESET' => "\033[0m",     // Сброс
    ];

    public function __construct(string $socketFile = 'server.sock')
    {
        $this->socketPath = '/app/sockets/' . $socketFile;
        $this->cleanup();
    }

    private function cleanup(): void
    {
        // Удаляем старый сокет если существует
        if (file_exists($this->socketPath)) {
            unlink($this->socketPath);
        }
    }

    private function log(string $message, string $type = 'INFO'): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $color = self::COLORS[$type] ?? self::COLORS['INFO'];

        echo $color . "[{$timestamp}] [{$type}] " . $message . self::COLORS['RESET'] . PHP_EOL;
    }

    public function start(): void
    {
        $this->log("Запуск сервера Unix Socket...");

        // Создаем Unix сокет
        $this->serverSocket = \socket_create(AF_UNIX, SOCK_STREAM, 0);

        if ($this->serverSocket === false) {
            $this->log("Ошибка создания сокета: " . \socket_strerror(\socket_last_error()), 'ERROR');
            exit(1);
        }

        // Привязываем сокет к файлу
        if (!\socket_bind($this->serverSocket, $this->socketPath)) {
            $this->log("Ошибка привязки сокета: " . \socket_strerror(\socket_last_error()), 'ERROR');
            exit(1);
        }

        // Устанавливаем права на сокет
        chmod($this->socketPath, 0o666);

        // Начинаем слушать соединения
        if (!\socket_listen($this->serverSocket, 1)) {
            $this->log("Ошибка прослушивания: " . \socket_strerror(\socket_last_error()), 'ERROR');
            exit(1);
        }

        $this->log("Сервер запущен. Сокет: " . $this->socketPath);
        $this->log("Ожидание подключения клиента...");

        $this->acceptConnection();
    }

    private function acceptConnection(): void
    {
        // Принимаем соединение
        $this->clientSocket = \socket_accept($this->serverSocket);

        if ($this->clientSocket === false) {
            $this->log("Ошибка принятия соединения: " . \socket_strerror(\socket_last_error()), 'ERROR');
            exit(1);
        }

        $this->log("Клиент подключен!");
        $this->log("Ожидание сообщений от клиента...");
        $this->log("Наберите 'exit' для завершения работы сервера\n");

        $this->handleClient();
    }

    private function handleClient(): void
    {
        while (true) {
            // Читаем данные от клиента
            $data = \socket_read($this->clientSocket, 2048);

            if ($data === false) {
                $this->log("Ошибка чтения: " . \socket_strerror(\socket_last_error()), 'ERROR');
                break;
            }

            // Если клиент отключился
            if (trim($data) === '' || strtolower(trim($data)) === 'exit') {
                $this->log("Клиент отключился или запросил выход");
                break;
            }

            // Выводим полученное сообщение
            $bytes = strlen($data);
            $this->log("📥 Получено от клиента: " . trim($data), 'CLIENT');
            $this->log("📏 Размер сообщения: {$bytes} байт");

            // Отправляем подтверждение клиенту
            $response = "Received {$bytes} bytes at " . date('H:i:s');

            if (\socket_write($this->clientSocket, $response, strlen($response)) === false) {
                $this->log("Ошибка отправки подтверждения: " . \socket_strerror(\socket_last_error()), 'ERROR');
                break;
            }

            $this->log("📤 Отправлено клиенту: {$response}", 'SERVER');

            // Записываем в лог
            $this->saveToLog($data, $response);
        }

        $this->cleanup();
        \socket_close($this->clientSocket);
        \socket_close($this->serverSocket);
        $this->log("Сервер остановлен");
    }

    private function saveToLog(string $received, string $sent): void
    {
        $logEntry = sprintf(
            "[%s] RECV: %s | SENT: %s\n",
            date('Y-m-d H:i:s'),
            trim($received),
            $sent
        );

        file_put_contents('/app/logs/server.log', $logEntry, FILE_APPEND);
    }
}
