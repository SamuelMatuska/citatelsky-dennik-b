#!/bin/sh
# Výpis bežiaceho stacku (na screenshot do DNR): kontajnery, verzie, ukážka API.
# Spustenie z koreňa projektu: sh docker/stack-info.sh

echo "== Docker kontajnery =="
docker compose ps --format "table {{.Name}}\t{{.Image}}\t{{.Status}}\t{{.Ports}}"

echo
echo "== Backend: Laravel + PHP =="
docker compose exec -T app php artisan about --only=environment,drivers | grep -E "Laravel Version|PHP Version|Environment  |Database"

echo
echo "== Databáza: MariaDB =="
docker compose exec -T db mariadb --version

echo
echo "== Frontend: React + Vite (frontend/package.json) =="
grep -E '^ *"(react|react-dom|vite)":' frontend/package.json | tr -d ' ,'

echo
echo "== API: prihlásenie ukážkovým používateľom a GET /api/libraries/1/books =="
JAR=$(mktemp)
BASE=http://localhost:8000
curl -s -c "$JAR" -b "$JAR" "$BASE/api/auth/me" > /dev/null
TOKEN=$(grep XSRF-TOKEN "$JAR" | awk '{print $7}' | sed 's/%3D/=/g')
curl -s -c "$JAR" -b "$JAR" -H "X-XSRF-TOKEN: $TOKEN" -H 'Accept: application/json' -H 'Content-Type: application/json' \
    -d '{"email":"demo@example.com","password":"demo-heslo-123"}' "$BASE/api/auth/login" > /dev/null
curl -s -b "$JAR" -H 'Accept: application/json' "$BASE/api/libraries/1/books" | docker compose exec -T app php -r '
foreach (json_decode(stream_get_contents(STDIN), true) as $b) {
    echo "  ", mb_str_pad($b["title"], 18), mb_str_pad($b["author"], 18), $b["publish_year"], "  ",
        mb_str_pad($b["status"], 9), str_pad($b["percent"], 3, " ", STR_PAD_LEFT), " %", PHP_EOL;
}'
rm -f "$JAR"
echo
