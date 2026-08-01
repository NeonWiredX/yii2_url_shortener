<?php

$host = getenv('DB_HOST') ?: 'mysql';
$port = getenv('DB_PORT') ?: '3306';
$name = getenv('DB_NAME') ?: 'url_shortener';

return [
    'class' => \yii\db\Connection::class,
    'dsn' => "mysql:host={$host};port={$port};dbname={$name}",
    'username' => getenv('DB_USER') ?: 'app',
    'password' => getenv('DB_PASSWORD') ?: 'app',
    'charset' => 'utf8mb4',

    // Постоянные соединения: без них каждый запрос заново проходит TCP-хендшейк
    // и авторизацию в MySQL, а на 5000 rps это 5000 подключений в секунду.
    // С пулом их ровно столько, сколько воркеров php-fpm.
    'attributes' => [
        PDO::ATTR_PERSISTENT => true,
    ],

    // Без кэша схемы ActiveRecord на каждый запрос заново спрашивает у MySQL
    // структуру таблицы: вместо одного SELECT получается пять запросов.
    // Схема меняется только миграциями, кэшировать её можно надолго.
    'enableSchemaCache' => true,
    'schemaCacheDuration' => 86400,
    'schemaCache' => 'cache',
];
