# Čitateľský denník B

Zjednodušená verzia aplikácie podľa DNR: **Laravel 13 + React (Vite) + MariaDB 11**, všetko v Dockeri.

## Spustenie

Treba len [Docker Desktop](https://www.docker.com/products/docker-desktop/). PHP, Composer ani Node netreba.

```bash
git clone https://github.com/SamuelMatuska/citatelsky-dennik-b.git
cd citatelsky-dennik-b
docker compose up --build
```

Potom otvor http://localhost:8000. Prvý build trvá pár minút. Migrácie, číselníky a ukážkový používateľ s 5 knihami sa nahrajú samy.
Súbor `.env` netreba, vývojové hodnoty sú v `docker-compose.yml`.

Vývojové prihlásenie: `demo@example.com` / `demo-heslo-123` (nastavuje `DEMO_EMAIL` a `DEMO_PASSWORD` v `docker-compose.yml`; kľúč aplikácie sa pri vývoji generuje pri štarte, po reštarte kontajnera sa treba prihlásiť znova).

- Zastavenie: `Ctrl+C`, alebo `docker compose down`
- Vymazanie databázy (návrat k ukážkovým dátam): `docker compose down -v`
- Po zmene kódu znova `docker compose up --build`
- Výpis bežiaceho stacku (kontajnery, verzie, ukážka API): `sh docker/stack-info.sh`

## Čo aplikácia vie

- registrácia, prihlásenie a odhlásenie (e-mail + heslo, heslo aspoň 8 znakov)
- viac knižníc na používateľa; každý vidí a mení len svoje knižnice a knihy (cudzie sú pre neho 404)
- knihy v knižnici: pridanie ručne alebo vyhľadaním v Open Library (podľa názvu alebo ISBN), úprava, zmazanie
- stav knihy (neprečítaná, na zozname na prečítanie, čítam, prečítaná) podľa stavového diagramu SM.01
- prečítané strany a percento dokončenia, stav sa podľa strán prepne sám
- polica s prehľadom kníh, svetlý aj tmavý režim, funguje aj na mobile

## Štruktúra

| Kde | Čo |
|---|---|
| `routes/api.php` | všetky API cesty (zoznam nižšie) |
| `app/Http/Controllers/Api/` | `AuthController`, `LibraryController`, `BookController`, `CatalogController` (Open Library) |
| `app/Models/` | `User` (`pouzivatel`), `Library` (`kniznica`), `Book` (`kniha`), `Genre` (`zaner`), `Reminder` (`pripomienka`) |
| `app/States/` | stavy knihy ako návrhový vzor State: `BookState`, `UnreadState`, `ToReadState`, `ReadingState`, `ReadState` |
| `app/Services/ReminderService.php` | nastavenie a zrušenie pripomienok (SM.02); pri opustení stavu „čítam“ sa zrušia (S.28) |
| `app/Providers/AppServiceProvider.php` | route binding s kontrolou vlastníctva knižnice a knihy |
| `database/migrations/` | fyzický model (názvy tabuliek a stĺpcov podľa logického modelu), `database/seeders/` číselníky |
| `database/schema.sql` | `mariadb-dump --no-data` z bežiacej databázy |
| `frontend/` | React aplikácia; pri builde v Dockeri sa skompiluje do `public/` |
| `tests/Feature/` | PHPUnit testy |

## API

Všetko pod `/api`, JSON. Prihlásenie drží session v šifrovanej cookie (`SESSION_DRIVER=cookie`), na zápisové požiadavky treba hlavičku `X-XSRF-TOKEN` s hodnotou cookie `XSRF-TOKEN`. Bez prihlásenia vracajú chránené cesty 401.

| Metóda a cesta | Čo robí |
|---|---|
| `POST /auth/register` | `{email, password}`, vytvorí účet a prihlási |
| `POST /auth/login` | `{email, password}` |
| `POST /auth/logout` | odhlási |
| `GET /auth/me` | `{user}` alebo `{user: null}` |
| `GET /libraries`, `POST /libraries` | zoznam mojich knižníc, nová knižnica `{name}` |
| `GET /libraries/{id}/books`, `POST /libraries/{id}/books` | knihy knižnice, nová kniha (`title, author, publish_year, genre, pages`, voliteľne `isbn, status, pages_read`) |
| `GET /books/{id}`, `PUT /books/{id}`, `DELETE /books/{id}` | detail, úprava (aj `status`, `pages_read`), zmazanie |
| `POST /books/{id}/status` | udalosť „zmeniť stav na X“: `{status: unread, to_read, reading, read}` |
| `POST /books/{id}/pages` | udalosť „zaznamenať strany(n)“: `{pages_read}`, môže spustiť automatický prechod; v stave Prečítaná vráti 422 |
| `GET /reading-list` | knihy v stave „na zozname“ zo všetkých knižníc používateľa podľa priority |
| `POST /books/{id}/priority` | `{priority}`: presunie knihu v zozname na danú pozíciu (1 až počet kníh v zozname), ostatné prečísluje; mimo rozsahu alebo pre knihu mimo zoznamu 422 |
| `GET /catalog/search?title=` alebo `?isbn=` | vyhľadanie v Open Library |

## Stavy knihy

Každý stav je trieda v `app/States/` s akciami `entry()` a `exit()`; kontext `Book` ich volá pri prechode (`changeState()` pre ručné prechody, `recordPages()` pre automatické).
Zoznam „na zozname na prečítanie“ je cez všetky knižnice používateľa (priorita = počet kníh v zozname + 1). Opustenie stavu aj zmazanie knihy prečísluje priority ostatných.
Opustenie stavu „prečítaná“ nuluje prečítané strany a dátum dokončenia (opätovné čítanie); v prečítanej knihe sa strany nezaznamenávajú.
Limit: najviac 10 000 kníh na používateľa (`config/diary.php`), cieľový dátum nesmie byť skôr ako dnes, časové pásmo je `Europe/Bratislava`.

## Databáza

Len tabuľky z fyzického modelu a `migrations`. Session je v cookie, cache vo `file`, fronta `sync`, takže žiadne ďalšie tabuľky nevznikajú.
Číselníky (`zaner`, `stav_knihy`, `stav_pripomienky`) napĺňa `CiselnikySeeder` pri štarte kontajnera (opakované spustenie je bezpečné).
`database/schema.sql` je dump štruktúry bez dát, vytvorený z bežiacej databázy:

```bash
docker compose exec -T db sh -c 'mariadb-dump --no-data --skip-dump-date -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' > database/schema.sql
```

(V MariaDB 11 sa `mysqldump` volá `mariadb-dump`, výstup je rovnaký.)

## Testy

```bash
docker run --rm -v "$PWD":/app -w /app composer:2 sh -c "touch .env && composer install -q && php artisan test"
```

Testy bežia nad SQLite v pamäti, Open Library je v testoch nahradená cez `Http::fake`.

## Nasadenie (Coolify, produkcia)

Nasadená verzia: https://citatelsky-dennik.46.224.187.36.sslip.io (Coolify na Hetzner Cloud).

Súbor `docker-compose.coolify.yml`: aplikácia + MariaDB, bez vystavených portov (doménu a HTTPS rieši Coolify, služba `app`, port 8000). Heslo databázy, `APP_KEY` a doménu vygeneruje Coolify sám (magic variables `SERVICE_PASSWORD_DB`, `SERVICE_REALBASE64_32_APPKEY`, `SERVICE_URL_APP_8000`), nič sa netreba vypĺňať.

1. V Coolify: New Resource, Public Git Repository, tento repozitár, Build pack Docker Compose, súbor `/docker-compose.coolify.yml`.
2. V Domains prípadne zmeniť vygenerovanú doménu (protokol https, port 8000) a kliknúť Deploy; ďalšie verzie sa nasadzujú tlačidlom Redeploy.
3. Nepovinné premenné: `SESSION_SECURE_COOKIE` (predvolene `true`, vyžaduje HTTPS), `DEMO_EMAIL` a `DEMO_PASSWORD` (vytvoria ukážkového používateľa).
4. Pri štarte kontajner sám spustí `migrate --force` a `db:seed --force`. Hlavičky `X-Forwarded-*` od proxy aplikácia akceptuje (`trustProxies`).

Ručné nasadenie mimo Coolify: `docker-compose.prod.yml`, povinné premenné `APP_KEY` (`docker run --rm php:8.4-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"`), `APP_URL` a `DB_PASSWORD`; bez `APP_KEY` sa aplikácia v produkcii nespustí.

Server je `php artisan serve --no-reload` so 4 workermi (`PHP_CLI_SERVER_WORKERS`), čo stačí na školský prototyp.
