# Testovací protokol (W3)

Skript `run.py` vykoná testovacie prípady TC.01 – TC.11 (okrem TC.02, TC.06, TC.07) cez REST API lokálne bežiaceho prototypu
(`docker compose up`). Pred každým TC zmaže databázu (`migrate:fresh --seed`) a cache (obmedzenie počtu prihlásení).
TC.06.x so simulovaným katalógom vykonáva automatizovaný test `tests/Feature/CatalogTest.php`.

    docker compose up -d --build
    cd docs/testovaci-protokol && python3 run.py

Výsledok sa zapíše do `vysledky.json`.
