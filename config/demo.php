<?php

// Ukážkový používateľ pre prototyp. Vytvorí sa pri `db:seed` len ak sú nastavené obe hodnoty (nie sú súčasťou repozitára).
return [
    'email' => env('DEMO_EMAIL'),
    'password' => env('DEMO_PASSWORD'),
];
