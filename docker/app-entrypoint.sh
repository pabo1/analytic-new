#!/bin/sh
# public/build собирается в образе (Dockerfile, node-стейдж), но webserver
# (nginx) раздаёт статику из общего с app тома, а не из файловой системы
# самого app-контейнера - иначе каждая пересборка ассетов молча не долетала
# бы до nginx (ровно так и было: CSS 404, JS 200 - хост отдавал старую
# сборку с диска, а не то, что реально в образе).
#
# Копируем на каждый старт (не только при первом создании тома - иначе тот
# же класс бага, просто с volume вместо bind-mount): том должен всегда
# отражать ТЕКУЩИЙ образ, а не образ на момент создания volume.
set -e

rm -rf /var/www/html/public/build/*
cp -a /var/www/html/public/build-image/. /var/www/html/public/build/
chown -R www-data:www-data /var/www/html/public/build

exec docker-php-entrypoint "$@"
