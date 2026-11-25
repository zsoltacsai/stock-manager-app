# FountainTrade (Stock Manager) – projekt-összefoglaló és átadási napló

Ezt a fájlt a Claude és a Codex is olvassa, és mindkettő frissíti. A projekt gyökerében van, `AGENTS.md` néven (a Codex automatikusan beolvassa). A `CLAUDE.md` ide mutat.

## Munkamegállapodás

- A felhasználó Zsolt, szabadúszó webfejlesztő (Szeged), a Fountainbridge márka mögött. Elsődleges nyelve a magyar, a felület és a kommunikáció is magyar.
- Front-end: sima HTML, CSS, JS (a felhős átépítésben Vue lesz, lásd `docs/ARCHITEKTURA.md`).
- Tiszta kód. **Új kódba nem kerül magyarázó megjegyzés.** A meglévő kód sok megjegyzést tartalmaz, ezeket csak az érintett részek átírásakor kell eltávolítani, külön takarítási körben ne.
- Git: a commit üzenetekben nem szerepel az AI társszerzőként (nincs `Co-Authored-By`, sem más AI-hivatkozás).
- Minden munkamenet elején olvasd el ezt a fájlt és az "Átadási napló" utolsó bejegyzéseit. A munkamenet végén írj új bejegyzést.
- Kódmódosítás előtt nézd meg, hogy a kért dolog nincs-e már megcsinálva (`CHANGELOG.md`, `README.md`). Ne írj felül olyan javítást, ami a naplóban szerepel.
- Ha valami nincs kipróbálva, azt írd le, ne állítsd, hogy működik.

## Mi a projekt

Önállóan üzemeltethető PHP alkalmazás kisbolt és webshop napi üzemeltetéséhez. Kereskedelmi neve FountainTrade, a kódban és a tárban Stock Manager. Aktuális verzió: **1.6.0** (lásd `src/AppVersion.php`, `CHANGELOG.md`).

Meglévő főbb funkciók (a részletek a `README.md`-ben vannak, ott a tartalomjegyzék a `##` fejezetekből látszik):
- vonalkódos kassza, eladás, nyugta, részleges visszárú és sztornó, napi zárás, kasszakezelés (pénztárgép-szintű nyitás és zárás, opcionális)
- árucikk lista, import más programból, beszerzés, leltár, több telephely, beszállító-törzs, ártörténet, vonalkód és címke nyomtatás
- törzsvásárlói rendszer, kuponok, ajándékutalvány, vásárlói törzs, több felhasználó PIN-kóddal és jogszintekkel
- számlázás: Számlázz.hu és NAV Online Számla (saját szolgáltató: kimenő és beérkező számlák, MODIFY/STORNO, sor és háttérfeldolgozó)
- kétirányú WooCommerce-szinkron, beérkező webshop-rendelések jóváhagyással
- **AI Copilot** (1.6.0): napi intelligencia, emberi jóváhagyású beszerzési javaslatok, élő (streamelt) Copilot-válaszok, költségkorlátok, Anthropic és helyi Ollama szolgáltatók (`src/Ai`)
- üzemmódok: Önálló, Szerver, Kliens (több terminál, HMAC hitelesítés)
- automatikus mentés (helyi, Dropbox, Google Drive), mentés-visszaállítás, önfrissítés GitHub Release-ből, Windows telepítő, rendszerállapot, audit napló, PWA, ESC/POS nyomtatás
- kb. 173 API végpont, 30 körüli belső oldal, kb. 200 PHPUnit tesztfájl

Időzóna: Europe/Budapest. Pénznem: Ft.

## Futtatás és tesztelés

- Jelenlegi követelmény a README szerint PHP 8.1+, fejlesztve és tesztelve PHP 8.3 ellen. **Döntés (2026-11-24): az induló és minimum PHP verzió 8.5**, ez alatti verziót nem támogatunk. Az átállás a 0–1. szakasz feladata (README, telepítő, ellenőrzések frissítése). Minden új kód `declare(strict_types=1)`-et használ.
- Fejlesztői szerver, a projekt gyökeréből: `php -S localhost:8080 -t webroot`
- A felhasználó gépén (Windows) a PHP jelenleg `C:\tools\php83\php.exe`.
- Adatbázis: SQLite alapból (`data/`), MySQL-re átállítható. Sémák: `schema.sql`, `schema.mysql.sql`.
- Első beállítás: `webroot/install.php`, Windows telepítő: `install-windows.ps1`.
- Tesztek: PHPUnit 10.5, nincs Composer-függőség. `curl -L https://phar.phpunit.de/phpunit-10.phar -o tools/phpunit.phar`, majd `php tools/phpunit.phar`.
- A tárban nincs `composer.json`, a `vendor/` csak a PHPMailert tartalmazza. Composer bevezetése az 1. szakasz része.

## Szerkezet

```
config/          beállítások (a telepítéskor generált fájl nincs a tárban)
src/             alkalmazás osztályok (Database, Auth, Settings, Nav*, Szamlazz*,
                 WooCommerceClient, BackupManager, Update*, Client*, Ai/ ...)
src/Ai/          AI Copilot
data/            futásidejű adatok (SQLite, mentések, importok), a .gitignore kizárja
invoices/        számla PDF-ek
webroot/         nyilvános gyökér
  *.php          belső oldalak, auth kapuval
  api/*.php      API végpontok (_bootstrap.php az közös belépési pont)
  topbar.js, app.js, style.css, sw.js, manifest.json
  login.html, receipt.html, label-print.html   nyilvános oldalak
tests/           PHPUnit tesztek
tools/           CLI segédprogramok (frissítés, telepítő, háttérfeladatok)
schema.sql, schema.mysql.sql, README.md, CHANGELOG.md, ROADMAP.md
```

## Biztonsági modell (nem szabad lazítani)

Alapelv: a valódi védelem az, hogy minden adat és minden művelet kizárólag az API-n keresztül érhető el.

- `webroot/api/_bootstrap.php`: közös belépés minden API-hoz (biztonsági fejlécek, hibakezelés, a belső hiba részletei nem kerülnek a kliensnek, csak a naplóba).
- `src/Auth.php`: alkalmazás-hitelesítés, munkamenet (SameSite=Strict), CSRF token. Több felhasználó PIN-kóddal (`staff.php`). Kliens/Szerver üzemmódban HMAC (`ClientHmac.php`, `ClientAuthenticator.php`).
- Nyugta QR: eladásonként titkos `receipt_token`. A token nem szerepelhet lista- vagy részlet-API válaszában, csak a nyugta oldalon, érvényes tokennel.
- XSS: kliensoldali HTML-be írt adat a `window.escapeHtml()`-en megy át (`topbar.js`).
- Hibaválasz nem tartalmazhat SQL-t, fájlútvonalat vagy titkot.
- A részletes auditok és javítások a `CHANGELOG.md`-ben vannak.

## Adatbázis

- `Database::SCHEMA_VERSION = 38` (`src/Database.php`, kb. 10 400 sor), a migrációk egyetlen lineáris láncban futnak. Séma-változtatásnál mindkét séma-fájlt és a migrációt frissíteni kell, és a két adatbázis-típusnak azonos oszlopokat kell adnia.
- A `Database.php` a legnagyobb közös fájl, ez a modulokra bontás első célpontja (`docs/ARCHITEKTURA.md`).

## Üzleti szabályok (a kódból és a korábbi auditokból)

- Kedvezmények sorrendje a fizetésnél: kupon, pontok, szintkedvezmény, ajándékutalvány.
- Visszárú: a visszatérítés arányos a rendelés kedvezményével.
- A Fizetendő összeg a kassza képernyőn élőben frissül kupon, pont és ajándékutalvány megadásakor.
- Napi zárás: ÁFA-bontás és számlaérték egyetlen szabály szerint (README, "Napi zárás").
- A pénzügyi és NAV szabályok részletei a README "Számlázás" és "NAV Online Számla" fejezeteiben vannak.

## Stratégiai cél: felhős, több-bérlős SaaS

Döntés (2026-11-23): a cél felhő alapú szolgáltatás, hosszú távon kb. 500 ügyféllel. A végállapot egy kódbázis és egy üzemeltetett környezet, az ügyfeleket az adatbázisban kell szétválasztani.

### Szakaszok

1. Pilot (5–20 ügyfél): ügyfelenként külön példány a mostani kódra építve. Cél: valós igények és ár megismerése.
2. Több-bérlős átépítés: `tenant_id` minden táblában és lekérdezésben, felhasználók és szerepkörök, regisztráció, előfizetés-kezelés, ügyfelenkénti API-kulcsok titkosítva, automatikus mentés.
3. Skálázás: hosting, monitorozás, ügyfélszolgálat, oktatóanyag, partneri csatorna.

### Csomagok és árazás (előzetes, piackutatás után véglegesítendő)

- Alap csomag: 3990 Ft/hó.
- Marketplace csomag: 5500 Ft/hó, külön csomagként. Tisztázandó: önálló ár vagy az alapra épülő felár.
- Az árak nettó árak. A szolgáltató jelenleg alanyi adómentes (AAM), ezért most nem kell ÁFA-t felszámolni. Az alanyi adómentesség értékhatára 2026-ban 20 millió Ft, 2027-ben 22 millió, 2028-ban 24 millió. A 3990 Ft-os alapcsomaggal kb. 420 ügyfél éves díja éri el a 20 millió Ft-ot. Az ÁFA és az ár kérdése későbbre halasztva, a könyvelővel egyeztetendő.
- Képtárolás: tárhelykeret a csomagban (javasolt: 2 GB az Alap, 10 GB a Marketplace csomagban), a kereten felüli használat feláras (javasolt: 300–500 Ft/GB/hó). Elfogadva, a felár végleges összege még nyitott.
- Feltöltött képeket automatikusan WebP-re kell alakítani és méretezni. A Pepita JPG-t kér, ahhoz JPG változat készül.
- A korlátokat (termékszám, felhasználó, telephely, csatorna, rendelésszám) csomagonként kell megadni, és a rendszerben érvényesíteni.

### Szinkron elvek

- Az alkalmazás és a WooCommerce kétirányú szinkronban van (ez már részben megvan, lásd README "A szinkronizálás működése").
- Készlet: eseményként (növekedés/csökkenés) szinkronizálj, ne abszolút értékként, hogy az egyidejű eladások ne írják felül egymást.
- Minden mezőnek legyen kijelölt forrása (melyik rendszer az igazság), ütközésnél időbélyeg és naplózás.
- A marketplace-modul csak a Marketplace csomagnál aktív, az engedélyezés a bérlő csomagja alapján.
- Platformok: Allegro, eMAG (HU), Pepita (feed), foodora (partneri hozzáféréssel).

### Magyar jogi kötelezettségek (a könyvelővel egyeztetendő)

- Nyugtaadat-szolgáltatás: 2026. szeptember 1-jétől a számítógéppel előállított nyugták adatait is be kell küldeni a NAV-nak, főszabály szerint 3 naptári napon belül, napi összesítve, adómértékenkénti bontásban. Teljesíthető a Pénztárgép Portálon kézzel, vagy M2M kapcsolaton. A NAV közlése szerint az év végéig nem bírságol.
- Fejlesztési sorrend: (1) napi összesítő export adómértékenkénti bontásban, (2) automatikus M2M beküldés, (3) saját e-pénztárgép engedély csak később.
- A mostani NAV Online Számla kapcsolat (számlák) nem azonos a nyugtaadat-szolgáltatással.
- GDPR: adatfeldolgozói szerződés, adatkezelési tájékoztató, naplózás, törlési folyamat.
- A NAV pontos M2M-specifikációját a hivatalos eNyugta oldalon és a NAV GitHubján kell ellenőrizni, mielőtt bármit megépítesz.

### Architektúra

A felhős átépítés és a moduláris felépítés terve a `docs/ARCHITEKTURA.md` fájlban van. Új fejlesztés előtt azt is olvasd el, és egy feladat egyszerre egy modult érintsen.

### Fejlesztési elvek az átépítéshez

- Új funkció ne építsen a helyi fájlra (SQLite) és az egyetlen szerverre, mert ezek a felhőben megszűnnek.
- Új táblába és új lekérdezésbe mindig kerüljön bérlő-azonosító, hogy később ne kelljen utólag beépíteni.
- A titkok (Számlázz.hu, WooCommerce, NAV, AI, marketplace kulcsok) ne kerüljenek naplóba és API-válaszba.
- Offline működés (eladások helyi sorba tétele, későbbi szinkron) az első felhős verzió része.
- Nyomtatás felhőből: böngészőből.
- Nyilvános internetre kerülés előtt szigorúbb védelem kell (WAF, naplózás, kulcskezelés, behatolásvizsgálat).

## Landing oldal

A `fountaintrade/index.html` egyoldalas bemutató oldal (képernyőkép: `screenshot.jpg`) nincs ebben a tárban, külön mappában él. Kapcsolat gomb: `mailto:contact@zsoltacsai.com`. Az AI kártyák szövegét az 1.6.0-s valós funkciókhoz kell igazítani (napi intelligencia, emberi jóváhagyású beszerzési javaslatok, Copilot-chat), a képernyőképen még "(Demo)" felirat van.

## Átadási napló

Újabb bejegyzés kerüljön legfelülre. Formátum: dátum, ki (Claude vagy Codex), mi készült, mi van kipróbálva, mi a következő lépés.


### 2026-11-25, Codex (Elliot átadás)
- A felhasználó megadta a projekt repóját: `zsoltacsai/stock-manager-app`. GitHubon ellenőriztem, hogy ez a FountainTrade tár; elolvastam az `AGENTS.md`, `README.md`, `ROADMAP.md`, `docs/ARCHITEKTURA.md` és `CHANGELOG.md` aktuális `main` ágon található példányait.
- Rögzített repoállapot: védett `main`, a vizsgálatkor elérhető legfrissebb commit `28827fcf5c88e0d6d96bd573a0906e258f49f735` (2026-11-23); az összefoglaló szerint az alkalmazás verziója 1.6.0. A GitHub issue-keresés FountainTrade-találatot nem adott.
- Áttekintettem a projekt fő kereteit: PHP 8.5 minimumra vonatkozó újabb döntés (a README még PHP 8.1+/8.3-at ír, tehát eltérés van), a Laravel-alapú, közös `tenant_id`-s adatbázisú SaaS irány, moduláris monolit, 12 órás offline kassza, Vue 3/Inertia vezérlőpult és külön PWA kassza. Részletek az architektúratervben és a fenti forrásokban.
- Nem módosítottam kódot, beállítást, issue-t vagy más projektállapotot; nem futtattam tesztet. Ez az átadás az egyetlen projektbeli írás.
- Következő: az Owner konkrét feladatának megvárása. Munkakezdéskor ellenőrizd a legfrissebb `AGENTS.md` átadási naplót, a changelogot és az érintett modul szabályait; kódmódosítás előtt nézd meg, hogy a feladat nincs-e már megoldva. A README PHP-követelmény eltérését ne tekintsd automatikusan megoldottnak, amíg nincs külön feladat rá.

### 2026-11-24, Claude (chat)
- A tár (`zsoltacsai/stock-manager-app`, main, 1.6.0) átvizsgálva, az `AGENTS.md` ehhez igazítva. Az előző, régebbi chat-másolat alapján írt változat (séma 12, 17 oldal, közös jelszó) elavult volt, ez a fájl váltja.
- Döntések: minimum PHP 8.5 (a Laravel 13 támogatja), Laravel, közös adatbázis `tenant_id`-vel, offline kassza az első felhős verzióban (12 órás korlát a legutóbbi szinkrontól), böngészős nyomtatás, Inertia és Vue 3 a vezérlőpulton és külön Vue PWA a kasszán, WebP alapértelmezetten és Pepitához JPG.
- Árak előzetesen: Alap 3990 Ft/hó, Marketplace 5500 Ft/hó, nettó, tárhelykerettel. ÁFA későbbre halasztva.
- Kód nem változott, csak dokumentáció (`AGENTS.md`, `CLAUDE.md`, `docs/ARCHITEKTURA.md`).
- Következő: 0. szakasz (a helyi gép PHP-jának frissítése 8.5-re, a tesztek lefuttatása 8.5 alatt és az elavulási figyelmeztetések javítása), majd az 1. szakasz (Composer, a `Database.php` modulokra bontása, tesztek).
