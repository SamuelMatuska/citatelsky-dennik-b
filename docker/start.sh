#!/bin/sh
# Štart aplikácie v kontajneri: kľúč, čakanie na databázu, migrácie, číselníky (seed), server.
set -e

if [ -z "$APP_KEY" ]; then
    if [ "$APP_ENV" = "production" ]; then
        echo "CHYBA: v produkcii musí byť nastavená premenná APP_KEY (inak by sa po každom reštarte zneplatnili prihlásenia)." >&2
        echo "Vygenerujete ju príkazom: docker run --rm php:8.4-cli php -r \"echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;\"" >&2
        exit 1
    fi
    # Vývoj: dočasný kľúč, po reštarte kontajnera sa treba prihlásiť znova.
    APP_KEY=$(php artisan key:generate --show)
    export APP_KEY
fi

# Databáza môže byť v čase štartu ešte nedostupná (v Coolify nemusí fungovať depends_on s healthcheckom).
tries=0
until php artisan migrate --force; do
    tries=$((tries + 1))
    if [ "$tries" -ge 20 ]; then
        echo "CHYBA: migrácie zlyhali, databáza nie je dostupná." >&2
        exit 1
    fi
    echo "Čakám na databázu ($tries/20)…"
    sleep 3
done

# Číselníky (idempotentné). Ukážkový používateľ vznikne len pri nastavených DEMO_EMAIL a DEMO_PASSWORD.
php artisan db:seed --force

if [ "$APP_ENV" = "production" ]; then
    php artisan config:cache
fi

# --no-reload: bez neho Laravel ignoruje PHP_CLI_SERVER_WORKERS a beží len jeden proces.
exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
