# Gépzsír – karbantartási nyilvántartó rendszer (CMMS)

Webes karbantartási rendszer (Computerized Maintenance Management System), amely a GépMester Plusz asztali szoftver funkcióit valósítja meg modern, böngészős felületen – magyar nyelven.

## Technológia

- **Backend:** Laravel 12 (PHP 8.2+)
- **Frontend:** Inertia.js + Vue 3 + TypeScript + Tailwind CSS 4
- **Adatbázis:** MySQL / MariaDB
- **További csomagok:** spatie/laravel-permission (szerepkörök), maatwebsite/excel (Excel-import), chart.js + vue-chartjs (diagramok), Pest (tesztek)

## Telepítés helyi fejlesztéshez

Előfeltételek: PHP 8.2+, Composer, Node.js 20+, MySQL/MariaDB (pl. XAMPP).

```bash
# adatbázis létrehozása (utf8mb4_hungarian_ci vagy utf8mb4_unicode_ci)
mysql -u root -e "CREATE DATABASE gepzsir CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# függőségek
composer install
npm install

# környezet
cp .env.example .env   # majd .env-ben: DB_DATABASE=gepzsir, DB_USERNAME, DB_PASSWORD
php artisan key:generate

# adatbázis felépítése + kódlisták + demo adatok
php artisan migrate --seed
php artisan db:seed --class=DemoSeeder

# tárhely link (gép- és alkatrészképek)
php artisan storage:link

# build és indítás
npm run build          # vagy fejlesztéshez: npm run dev
php artisan serve
```

Az alkalmazás: http://localhost:8000

## Demo bejelentkezés

| E-mail | Szerepkör | Jelszó |
|---|---|---|
| admin@gepzsir.local | Adminisztrátor | password |
| vezeto@gepzsir.local | Karbantartás-vezető | password |
| karbantarto@gepzsir.local | Karbantartó | password |

## Szerepkörök

- **Adminisztrátor:** minden funkció + felhasználókezelés
- **Karbantartás-vezető:** ütemezés, kiértékelések, raktár, törzsadatok, kódlisták
- **Karbantartó:** gépek/alkatrészek megtekintése, karbantartás-elvégzés, eseti javítás, számláló-leolvasás rögzítése

## Funkciók

### Gépnyilvántartás
- Gépek teljes körű nyilvántartása (leltári szám, típus, gyártó, üzem, költséghely, hibacsoport, vizsgálati határidők, fénykép)
- 5 fülös gépadatlap: alapadatok, időciklikus teendők, időciklikus alkatrészek, teljesítményciklikus teendők, teljesítményciklikus alkatrészek
- Nyomtatható karbantartási munkalap gyakoriságonként csoportosítva
- Excel/CSV-import (oszlopok az alkalmazáson belüli súgóban)

### Időciklikus karbantartás
- Gyakoriságok: heti (W), kétheti (BW), havi (M), kéthavi (BM), negyedéves (QY), féléves (HY), éves (Y), eseti (E) – szabadon bővíthető
- Teendőnként normaidő (perc) és szakirány

### Automatikus és kézi ütemezés
- Az automatikus ütemezés hetekre osztja szét a teendőket; a ritkább karbantartásba a sűrűbbek beleolvadnak (a normaidők összeadódnak), így gépenként egy héten legfeljebb egy karbantartás szerepel
- A gépek **tervezési offsetje** a heti terhelés egyenletes elosztását szolgálja
- Heti szétosztás nézet: a generált tételek napokra oszthatók, majd egy gombbal a végleges ütemezésbe tölthetők
- Napi nézet: kapacitás-tervezés percben, terhelési sáv, végrehajtó-hozzárendelés, kézi beütemezés

### Teljesítményciklikus karbantartás
- Üzemóra- vagy darabszám-alapú teendők (pl. 1000 üzemóránként), opcionális alternatív időciklussal
- Számláló-leolvasás rácsos felületen vagy munkalap-rögzítéskor; nyomtatható leolvasó-űrlap
- Esedékesség-figyelő: ciklustelítettség %-ban, gépenként állítható előjelzési küszöb, elavult leolvasás jelzése, közvetlen beütemezés

### Munkavégzés
- Tervezett karbantartás elvégzésének rögzítése: tényleges idő, végrehajtó (belső/külső), számláló-állás, felhasznált/rendelendő anyagok (a gép alkatrész-szükségletei automatikusan előtöltődnek)
- Visszanyitás: a munkalap törlődik, az anyagok visszakerülnek a készletre
- Eseti (soron kívüli) javítások: hiba típusa (gépcsoportonként szűrve), intézkedés típusa, javítási idő, állásidő, anyagok

### Alkatrész- és raktármodul
- Cikktörzs készletfigyeléssel, rendelési szinttel, raktárhellyel, beszállítővel, EUR/HUF árral
- Raktár-ellenőrzés: rendelendő / rendelés alatt / teljes készlet nézetek
- Munkalapokról érkező rendelési igények kezelése (megrendelve/beérkezett)
- Beérkeztetés szállítólevél alapján: a készlet nő, a rendelés alatt álló mennyiség csökken
- Excel/CSV-import

### Kiértékelések és vezérlőpult
- Vezérlőpult: lejárt/közelgő karbantartások, 12 havi meghibásodás-állásidő-PM trend, teljesítményciklus-figyelő, rendelendő alkatrészek
- Kiértékelések időszakra szűrve: állásidő gépenként, anyagköltség (EUR→HUF átszámítással, állítható árfolyam), hibatípus-pareto, anyagfelhasználás munkalaponként, rendelési igények, teljesítményciklus-időátlagok

## Tesztek

```bash
./vendor/bin/pest
```

A kritikus üzleti logikára (automatikus ütemezés, készletmozgás, esedékesség-számítás) feature-tesztek készültek a `tests/Feature` könyvtárban.

## Adatbázis-megjegyzés

A fejlesztői adatbázis a `gepzsir` MySQL/MariaDB séma. A tesztek izolált, memóriabeli SQLite adatbázist használnak (phpunit.xml), így nem érintik a fejlesztői adatokat.
