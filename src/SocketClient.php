<?php

declare(strict_types=1);

namespace App;

use Socket;

final class SocketClient
{
    private string $socketPath;
    private Socket|false $socket;
    private bool $connected = false;

    // Цвета для вывода
    private const array COLORS = [
        'CLIENT' => "\033[1;32m",  // Зеленый
        'SERVER' => "\033[1;36m",  // Голубой
        'ERROR' => "\033[1;31m",  // Красный
        'INPUT' => "\033[1;35m",  // Фиолетовый
        'RESET' => "\033[0m",     // Сброс
    ];

    public function __construct(string $socketFile = 'server.sock')
    {
        $this->socketPath = '/app/sockets/' . $socketFile;
    }

    private function log(string $message, string $type = 'CLIENT'): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $color = self::COLORS[$type] ?? self::COLORS['CLIENT'];

        echo $color . "[{$timestamp}] [{$type}] " . $message . self::COLORS['RESET'] . "\n";
    }

    public function connect(): bool
    {
        $maxAttempts = 30;
        $attempt = 0;

        $this->log("Попытка подключения к серверу...");
        $this->log("Сокет: " . $this->socketPath);

        // Ждем пока сервер создаст сокет
        while ($attempt < $maxAttempts) {
            if (file_exists($this->socketPath)) {
                $this->log("Сокет найден! Подключаемся...");
                break;
            }

            $this->log("Ожидание сервера... (" . ($attempt + 1) . "/{$maxAttempts})");
            sleep(1);
            $attempt++;
        }

        if ($attempt >= $maxAttempts) {
            $this->log("Сервер не найден. Превышено время ожидания.", 'ERROR');
            return false;
        }

        // Создаем сокет
        $this->socket = \socket_create(AF_UNIX, SOCK_STREAM, 0);

        if ($this->socket === false) {
            $this->log("Ошибка создания сокета: " . \socket_strerror(\socket_last_error()), 'ERROR');
            return false;
        }

        // Подключаемся к серверу
        if (!\socket_connect($this->socket, $this->socketPath)) {
            $this->log("Ошибка подключения: " . \socket_strerror(\socket_last_error()), 'ERROR');
            return false;
        }

        $this->connected = true;
        $this->log("Успешно подключен к серверу!");
        $this->log("Введите сообщение для отправки серверу:");
        $this->log("Наберите 'exit' для завершения работы\n");

        return true;
    }

    public function run(): void
    {
        if (!$this->connected) {
            $this->log("Не подключен к серверу!", 'ERROR');
            return;
        }

        while (true) {
            // Чтение из STDIN
            $this->log("✏️  Введите сообщение: ", 'INPUT');
            $message = $this->readStdin();

            if (strtolower(trim($message)) === 'exit') {
                $this->log("Завершение работы...");
                $this->sendToServer("exit");
                break;
            }

            // Отправка сообщения серверу
            if (!$this->sendToServer($message)) {
                break;
            }

            // Получение ответа от сервера
            $response = $this->receiveFromServer();
            if ($response === false) {
                break;
            }

            $this->log("📥 Получено от сервера: " . $response, 'SERVER');

            // Записываем в лог
            $this->saveToLog($message, $response);

            // Небольшая пауза перед следующим циклом
            usleep(100_000); // 100ms
        }

        $this->disconnect();
    }

    private function readStdin(): string
    {
        // Используем fgets для чтения из STDIN
        $handle = fopen('php://stdin', 'r');
        $input = fgets($handle);
        fclose($handle);

        return trim($input);
    }

    private function sendToServer(string $message): bool
    {
        $bytes = strlen($message);

        if (\socket_write($this->socket, $message, $bytes) === false) {
            $this->log("Ошибка отправки: " . \socket_strerror(\socket_last_error()), 'ERROR');
            return false;
        }

        $this->log("📤 Отправлено серверу: {$message}");
        $this->log("📏 Размер: {$bytes} байт");

        return true;
    }

    private function receiveFromServer(): string
    {
        // Читаем ответ от сервера
        $response = \socket_read($this->socket, 2048);

        if ($response === false) {
            $this->log("Ошибка получения ответа: " . \socket_strerror(\socket_last_error()), 'ERROR');
            return false;
        }

        return trim($response);
    }

    private function disconnect(): void
    {
        if ($this->connected) {
            \socket_close($this->socket);
            $this->connected = false;
            $this->log("Отключен от сервера");
        }
    }

    private function saveToLog(string $sent, string $received): void
    {
        $logEntry = sprintf(
            "[%s] SENT: %s | RECV: %s\n",
            date('Y-m-d H:i:s'),
            $sent,
            $received
        );

        file_put_contents('/app/logs/client.log', $logEntry, FILE_APPEND);
    }
}
