<?php

declare(strict_types=1);

// Режим берётся из окружения (см. .env и docker-compose.yml), по умолчанию dev.
// В dev поднимаются модули debug и gii, а профайлер пишет файл на каждый запрос —
// под нагрузкой это доминирующая статья расходов, поэтому режим должен переключаться
// без правки исходников.
$yiiDebug = getenv('YII_DEBUG');

defined('YII_DEBUG') or define('YII_DEBUG', $yiiDebug === false || filter_var($yiiDebug, FILTER_VALIDATE_BOOL));
defined('YII_ENV') or define('YII_ENV', getenv('YII_ENV') ?: 'dev');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';

$config = require __DIR__ . '/../config/web.php';

(new yii\web\Application($config))->run();
