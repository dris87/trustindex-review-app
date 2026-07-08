# Trustindex – Cégértékelő minialkalmazás

Symfony 7.4 alapú webalkalmazás, amelyben a felhasználók nyilvános véleményt
írhatnak cégekről. A vélemények listázva vannak a főoldalon, cégenként
összesített statisztika készül belőlük, és új vélemény egy felugró ablakban,
valós idejű validációval küldhető be.

A projekt egy Trustindex medior PHP fejlesztői tesztfeladat megoldása.

## Technológiai stack

| Réteg         | Választás                                 |
| ------------- | ----------------------------------------- |
| Nyelv         | PHP 8.4 (min. 8.2)                        |
| Keretrendszer | Symfony 7.4 (LTS)                         |
| ORM           | Doctrine ORM 3 + Migrations               |
| Adatbázis     | SQLite (fájl alapú; teszteknél in-memory) |
| Sablonok      | Twig, egységes `base.html.twig` layout    |
| Űrlapok       | Symfony Form + Validator                  |
| UI            | Bootstrap 5                               |
| Reaktív UI    | Symfony UX Live Component (felugró modal) |
| Tesztek       | PHPUnit 13                                |
| Kódstílus     | php-cs-fixer (`@Symfony`)                 |
| Futtatás      | Docker + Docker Compose                   |

## Gyors indítás (Docker)

Nincs szükség helyi PHP-ra vagy Composerre, csak Dockerre. Egyetlen paranccsal:

```bash
docker compose up --build
```

Konténerinduláskor automatikusan lefut az adatbázis-migráció, betöltődnek a
demo adatok, lefordul a stíluslap, és elindul a webszerver – külön lépés nélkül.
Amikor kész, az oldal elérhető:

- **http://localhost:8080**

További parancsok:

```bash
docker compose down                # leállít
docker compose down -v             # leállít és törli az adatbázist
```

## Indítás Docker nélkül (natívan, `symfony serve`)

Ha van a gépen PHP 8.2+ (a `pdo_sqlite` és `intl` bővítményekkel), Composer és
[Symfony CLI](https://symfony.com/download), az alkalmazás Docker nélkül is
futtatható. Mivel SQLite-ot használunk, **nincs szükség külön adatbázis-szerverre**
– az adatbázis egyetlen fájl a `var/` mappában.

```bash
# 1. Függőségek telepítése
composer install

# 2. Séma felépítése (a migráció létrehozza a var/app.db fájlt is)
php bin/console doctrine:migrations:migrate --no-interaction

# 3. Demo adatok betöltése (opcionális, de ajánlott)
php bin/console doctrine:fixtures:load --no-interaction

# 4. A SASS lefordítása CSS-re
php bin/console sass:build

# 5. A fejlesztői szerver indítása
symfony serve
```

Ezután az oldal a Symfony CLI által kiírt címen érhető el (általában
**https://127.0.0.1:8000**).

> Symfony CLI nélkül a beépített PHP szerverrel is indítható:
> `php -S localhost:8000 -t public public/router.php`

## Hasznos parancsok (Makefile)

```bash
make up          # felépít és elindít (docker compose up --build -d)
make down        # leállítás
make logs        # logok követése
make shell       # shell a konténerben
make test        # PHPUnit tesztek futtatása
make cs          # kódstílus javítása php-cs-fixerrel
make cs-check    # kódstílus ellenőrzése (módosítás nélkül)
make migrate     # migrációk futtatása
make fixtures    # demo adatok újratöltése
```

## Adatbázis és migrációk

Az alkalmazás SQLite-ot használ; az adatbázis egyetlen fájl a `var/app.db`
útvonalon (Dockerben egy named volume-ban, hogy az újraindításokat túlélje).

Kézzel, a konténeren belül (`make shell` után):

```bash
# séma felépítése (a migráció létrehozza a var/app.db fájlt is)
php bin/console doctrine:migrations:migrate

# demo adatok betöltése
php bin/console doctrine:fixtures:load

# új migráció generálása entitásváltozás után
php bin/console make:migration
```

## Tesztek

```bash
make test
# vagy közvetlenül a konténerben:
php bin/phpunit
```

A tesztek külön, in-memory SQLite adatbázison futnak (lásd `.env.test`), a
`dama/doctrine-test-bundle` tranzakciós izolációjával. Lefedik:

- **Unit** – a `CompanyStats` átlag- és kerekítési logikáját,
- **Integráció** – a `ReviewRepository` cégstatisztikáját: az átlagszámítást,
  az átlag szerinti csökkenő rendezést és a keresés wildcard-kezelését,
- **Form** – a `ReviewType` űrlapot: a honeypot bot-védelmet és az adatkezelési
  consent kötelezőségét,
- **Funkcionális** – az oldalak betöltését, a 404-kezelést, a vélemény
  beküldését (mentés, átirányítás, flash) és a validációs hibákat.

## Megvalósított funkciók

**Kötelező**

- Review entitás (attribútum alapú Doctrine mapping, validáció, automatikus
  időbélyegek), külön `ReviewRepository`, generált migráció.
- Új vélemény beküldése `ReviewType` űrlappal, validációval, flash üzenettel.
- Véleménylista csillagokkal, csonkított szöveggel, dátummal.
- Vélemény részletező oldal külön route-tal.
- `/companies` oldal: cégenkénti darabszám és átlag, átlag szerint csökkenő.

**Bónusz / extra**

- Keresés cégnév alapján a listaoldalon (a `LIKE` speciális karaktereinek
  escape-elésével, hogy a beírt szöveget pontosan találja meg).
- Cégenkénti aloldal az összes véleménnyel és **csillag-eloszlás
  vizualizációval**.
- **Új vélemény felugró modalban, Symfony UX Live Component-tel**: a form
  valós időben, oldalfrissítés nélkül validál. JS nélkül a `/reviews/new`
  oldal a tartalék.
- **Interaktív csillag-értékelő** (Stimulus): kattintható/hover-elhető
  csillagok a rádiógombok helyett, JS nélküli tartalékkal.
- **Bot-védelem** (honeypot mező) és **kötelező adatkezelési consent** a
  beküldésnél; a beküldés közben töltésjelző és dupla-beküldés elleni védelem.
- Trustindex arculat (logó, márkaszín) SASS-alapú, minifyált stíluslappal;
  ikonos, reszponzív navigáció aktív menü kiemeléssel.
- Demo adatok (fixtures), hogy az oldal induláskor se legyen üres.
- GitHub Actions CI: a tesztek és a kódstílus automatikus ellenőrzése.

## Projektstruktúra (a lényeg)

```
src/
  Entity/Review.php               # entitás + validáció
  Repository/ReviewRepository.php # lekérdezések + cégstatisztika
  Dto/                            # CompanyStats, RatingDistribution (value object-ek)
  Form/ReviewType.php             # beküldő űrlap (honeypot + consent)
  Controller/                     # ReviewController, CompanyController
  Twig/Components/                # ReviewFormComponent (Live Component)
  DataFixtures/ReviewFixtures.php # demo adatok
assets/                           # SASS stílus + Stimulus controllerek
templates/                        # base layout + nézetek + komponens
tests/                            # Dto / Repository / Form / Controller tesztek
migrations/                       # Doctrine migráció
docker/ , Dockerfile , docker-compose.yml , Makefile
```

## Munkaidő napló

| Feladat                                                       | Idő           |
| ------------------------------------------------------------- | ------------- |
| Symfony 7.4 projekt váz + SQLite konfiguráció                | ~0,5 óra      |
| Docker környezet (Dockerfile, Compose, entrypoint)            | ~0,5 óra      |
| Review adatmodell, repository és beküldési logika             | ~1 óra        |
| Twig nézetek és Trustindex arculat (SASS)                     | ~1,25 óra     |
| Új vélemény felugró modalban (Symfony UX Live Component)      | ~0,75 óra     |
| Interaktív csillag-értékelő a beküldő űrlaphoz                | ~0,5 óra      |
| PHPUnit tesztek (átlagszámítás, rendezés, beküldés)           | ~0,5 óra      |
| Csillag-eloszlás javítása (számítás a repositoryba)           | ~0,25 óra     |
| GitHub Actions CI és SASS build a folyamatban                 | ~0,25 óra     |
| Beküldő űrlap: valós idejű validáció, bot-védelem, consent    | ~0,25 óra     |
| Keresés finomítása (LIKE karakterek escape-elése)             | ~0,25 óra     |
| Egyedi hibaoldalak (404 és általános)                         | ~0,25 óra     |
| Mobil navigáció, konfiguráció-finomítások és README           | ~0,25 óra     |
| **Összesen**                                                  | **~6,5 óra**  |
