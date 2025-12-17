<?php

use App\SocketServer;

/** @psalm-suppress MissingFile */
require __DIR__ . '/../vendor/autoload.php';

$server = new SocketServer();
$server->start();
