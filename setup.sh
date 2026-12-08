#!/bin/bash
# Jalankan di /opt/wmt:  sudo bash setup.sh
cd "$(dirname "$0")"
mkdir -p php/logs mariadb/logs mariadb/data nginx/logs
chown -R 999:999 mariadb/logs mariadb/data   # user mysql di container
chmod 777 php/logs nginx/logs
docker compose up -d --build && echo "OK -> http://IP-SERVER:8080  (admin / ADMIN_PASS di .env)"
