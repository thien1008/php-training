<?php
require __DIR__ . '/../vendor/autoload.php';

use Predis\Client;

function getRedisClient() {
    return new Client([
        'scheme' => 'tcp',
        'host' => 'redis',  // tên service trong docker-compose
        'port' => 6379,
    ]);
}
