#!/bin/bash

PHP="/opt/php83/bin/php"
DIR="/var/www/www-root/data/www/pionflo.ru/telegram-bot"
PIDFILE="$DIR/bot.pid"
LOGFILE="$DIR/bot.log"
BOTFILE="$DIR/bot.php"

# Если процесс уже запущен — выходим
if [ -f "$PIDFILE" ] && kill -0 $(cat "$PIDFILE") 2>/dev/null; then
    exit 0
fi

# Запускаем бота в фоне, пишем лог
nohup $PHP "$BOTFILE" >> "$LOGFILE" 2>&1 &
echo $! > "$PIDFILE"

