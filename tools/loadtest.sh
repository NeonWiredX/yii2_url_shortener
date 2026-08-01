#!/usr/bin/env bash
#
# Нагрузочный тест редиректа — это путь на чтение: один точечный SELECT по
# уникальному индексу плюс 302. Именно он принимает пиковые 5000 rps из ТЗ.
#
# Требует siege на хосте (apt install siege).
#
# Переменные окружения:
#   LINKS=2000          сколько ссылок засеять и по скольким бить
#   CONCURRENCY=100     одновременных клиентов
#   DURATION=30S        длительность (S/M/H)
#   BASE_URL=http://localhost:8080
#   KEEP=1              не удалять засеянные ссылки после теста

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

# .env не подключаем целиком: там есть UID, а он в bash readonly.
env_get() { [ -f .env ] && grep -E "^$1=" .env | tail -1 | cut -d= -f2- || true; }

LINKS=${LINKS:-2000}
CONCURRENCY=${CONCURRENCY:-100}
DURATION=${DURATION:-30S}
BASE_URL=${BASE_URL:-http://localhost:$(env_get NGINX_PORT || echo 8080)}
KEEP=${KEEP:-0}

DB_USER=${MYSQL_USER:-$(env_get MYSQL_USER)}
DB_PASS=${MYSQL_PASSWORD:-$(env_get MYSQL_PASSWORD)}
DB_NAME=${MYSQL_DATABASE:-$(env_get MYSQL_DATABASE)}
DB_USER=${DB_USER:-app}
DB_PASS=${DB_PASS:-app}
DB_NAME=${DB_NAME:-url_shortener}

MARKER='https://loadtest.invalid/'
URLS_FILE=$(mktemp /tmp/loadtest-urls.XXXXXX)
trap 'rm -f "$URLS_FILE"' EXIT

mysql_q() { docker compose exec -T mysql mysql -u"$DB_USER" -p"$DB_PASS" "$DB_NAME" -sN -e "$1" 2>/dev/null; }

command -v siege >/dev/null || { echo "siege не установлен: apt install siege"; exit 1; }

# --- режим приложения -------------------------------------------------------
DEBUG_ON=$(docker compose exec -T php printenv YII_DEBUG 2>/dev/null | tr -d '\r' || echo 1)
if [ "$DEBUG_ON" != "0" ]; then
    cat <<'WARN'
ВНИМАНИЕ: приложение в dev-режиме. Модули debug и gii подняты, профайлер пишет
файл на каждый запрос — измерять так бессмысленно, цифры будут в разы ниже.

    docker compose -f docker-compose.yml -f docker-compose.perf.yml up -d php

WARN
    read -r -p "Всё равно продолжить? [y/N] " a; [ "$a" = "y" ] || exit 1
fi

# --- посев ------------------------------------------------------------------
echo "Сеем $LINKS ссылок..."
mysql_q "
SET SESSION cte_max_recursion_depth = 2000000;
INSERT IGNORE INTO link (token, original_url, created_at)
WITH RECURSIVE seq(n) AS (SELECT 1 UNION ALL SELECT n+1 FROM seq WHERE n < $LINKS)
SELECT LEFT(REPLACE(REPLACE(TO_BASE64(RANDOM_BYTES(6)),'+','-'),'/','_'), 5),
       CONCAT('$MARKER', n),
       UNIX_TIMESTAMP()
FROM seq;
" >/dev/null

mysql_q "SELECT CONCAT('$BASE_URL/', token) FROM link WHERE original_url LIKE '${MARKER}%';" > "$URLS_FILE"
SEEDED=$(wc -l < "$URLS_FILE")
TOTAL=$(mysql_q "SELECT COUNT(*) FROM link;")
echo "Целей: $SEEDED, всего ссылок в таблице: $TOTAL"

# --- прогрев ----------------------------------------------------------------
echo "Прогрев..."
siege -b -q -c 10 -r 20 -f "$URLS_FILE" --no-follow --no-parser >/dev/null 2>&1 || true

# --- замер ------------------------------------------------------------------
echo
echo "Нагрузка: $CONCURRENCY клиентов, $DURATION, --no-follow"
echo
siege -b -c "$CONCURRENCY" -t "$DURATION" -f "$URLS_FILE" --no-follow --no-parser 2>&1 | tail -20

# --- состояние пула ---------------------------------------------------------
echo
echo "--- php-fpm ---"
docker compose exec -T nginx sh -c 'wget -qO- http://127.0.0.1/fpm-status 2>/dev/null' || echo "  статус недоступен"

# --- уборка -----------------------------------------------------------------
if [ "$KEEP" = "0" ]; then
    mysql_q "DELETE FROM link WHERE original_url LIKE '${MARKER}%';" >/dev/null
    echo
    echo "Засеянные ссылки удалены (KEEP=1 чтобы оставить)."
fi
