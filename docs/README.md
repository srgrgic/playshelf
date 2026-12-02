# Playshelf

Web platforma za upravljanje osobnom bibliotekom videoigara, s modulom vijesti, administratorskim sučeljem
i vlastitim REST API-jem. Projekt za predmet Napredno web projektiranje web servisa.

## Zahtjevi

- PHP 8.2+ (razvijeno na 8.3) s ekstenzijama `pdo_mysql`, `curl`, `json`, `fileinfo`, `mbstring`
- MySQL 8 ili MariaDB 10.4+, Composer, Apache s `mod_rewrite` (Laragon ili XAMPP)
- Besplatni RAWG API ključ

## Instalacija

```bash
git clone https://github.com/srgrgic/playshelf.git
cd playshelf
composer install
cp .env.example .env
mysql -u root < database/schema.sql
php database/seed_users.php
mysql -u root playshelf < database/seed_news.sql
```

U `.env` upišite vrijednosti, a posebno `RAWG_API_KEY` i `SEED_PASSWORD`.

Postavite da korijen web servera bude mapa `public` (Laragon: `http://playshelf.test`),
ili pokrenite `php -S localhost:8000 -t public`.

## Konfiguracija (`.env`)

| Varijabla | Značenje |
|---|---|
| `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` | veza s bazom |
| `RAWG_API_KEY` | RAWG ključ (ne objavljuje se) |
| `SEED_PASSWORD` | lozinka demo računa koje kreira `seed_users.php` |
| `APP_URL` | osnovna adresa za `tests/smoke.php` |
| `RAWG_SIMULATE_FAILURE` | `1` simulira pad RAWG-a za testiranje, `0` za normalan rad |

## Uloge

| Uloga | Ovlasti |
|---|---|
| Posjetitelj | pregled objavljenih vijesti, pretraga igara |
| Korisnik | sve iz posjetitelja, plus vlastita knjižnica i profil |
| Urednik | sve iz korisnika, plus izrada, uređivanje, objava i brisanje vlastitih vijesti |
| Administrator | sve vijesti, kategorije, korisnici i uloge |

Demo računi su `admin@playshelf.test`, `editor@playshelf.test` i `user@playshelf.test`.
Lozinka se predaje kroz LMS i nije u repozitoriju.

## RAWG integracija

Podaci o igrama dolaze iz [RAWG API-ja](https://rawg.io/apidocs). Zahtjeve šalje samo poslužitelj, a ključ se nikad
ne šalje pregledniku. Odgovori se predmemoriraju 10 minuta.

Ako RAWG ne odgovori u roku od 8 sekundi ili vrati neispravan odgovor, prikazuje se zadnja spremljena kopija
s napomenom i vremenom dohvaćanja. Ako kopija ne postoji, korisnik dobiva poruku o nedostupnosti.
Za demonstraciju kvara postavite `RAWG_SIMULATE_FAILURE=1`, a nakon testa vratite na `0`.


Ručni testni scenariji i rezultati: `docs/TESTS.md`.

## Dokumentacija

- API: `docs/API.md`
- Testovi: `docs/TESTS.md`
- ER dijagram: `docs/ER diagram.svg`
- JSON Schema: `docs/news.schema.json`

## Ovisnosti

- `ezyang/htmlpurifier`: čišćenje formatiranog teksta vijesti
- `justinrainbow/json-schema` (dev): provjera JSON sheme
- Quill (CDN): uređivač teksta u administraciji
- Google Fonts (CDN): fontovi Outfit i Syne

## AI alati

Claude i GitHub Copilot korišteni su za nacrte koda i dokumentacije te za pomoć pri otklanjanju grešaka.
Sav kod pregledao je i testirao autor.