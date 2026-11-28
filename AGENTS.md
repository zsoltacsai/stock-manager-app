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
- **Döntés (2026-11-24): az új rendszer Dockerben fut**, a PHP 8.5 környezetet a konténer adja, a gazdagépen nem kell PHP. Az 1. szakasz része a `Dockerfile` és a `compose.yaml` (PHP 8.5, tesztfuttatás a konténerben). A tesztek és a fejlesztői szerver parancsai ezután `docker compose run`/`up` alakban futnak.
- Fejlesztői szerver Docker nélkül (a mostani kódhoz), a projekt gyökeréből: `php -S localhost:8080 -t webroot`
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

**FountainTrade 2.0 (2026-11-27):** a felhős rendszer új alapon, Laravelen, **új tárban** készül, 2.0.0 verzióval. A terv a `fountaintrade-plan.md` fájlban van (modulok, csomagok, országok, csatornák, több ügynökös fejlesztés, skillek); ahol eltér a `docs/ARCHITEKTURA.md`-től vagy ettől a fájltól, a terv az irányadó. Az 1.x ebben a tárban csak karbantartást kap.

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

### 2026-11-28, Claude (Claude Code), FountainTrade 2.0: 0.9–0.11

- A PR #4 utáni `main` CI (run #12) `frontend` jobja a `fonts.bunny.net` időtúllépése miatt bukott; újrafuttatva zöld. Végleges javítás: PR #5 (Zsolt olvasztotta be): a build hálózat nélkül elbukott, a font most a `@fontsource/instrument-sans` 5.3.0 csomagból jön (latin + latin-ext, eddig az ő és az ű tartalék fonttal jelent meg). Böngészőben a megjelenés nincs megnézve.
- A GitHub-fiók havi Actions-kerete elfogyott (a faragoprint és a stock-manager-app GitHub-hosted runnerei miatt); a fountaintrade self-hosted runnerét nem érinti. A stock-manager-app CI-ja 2026-11-24 óta nem indul („spending limit”); a keret 12-01-jén nullázódik. Javaslat (nincs döntés): ritkább triggerek, később self-hosted.
- 0.9 kész, PR #6 (`441d587`): `docs/load-test.md`, `loadtest/` (szintetikus séma, generátor, mérő végpontok, k6). Teljes 500 bérlős adat (215 M sor, 25 GiB, 86 perc). B16-on korlátozott konténerekkel (becslés, nem VPS): 4c/8g p95 32 ms alap, 164 ms 140 kérés/s-nál, max ~168 kérés/s; 6c/12g 23 / 104 ms, ~187 kérés/s; szűk keresztmetszet a CPU. Javaslat: élesre 6 vCPU / 12 GB egy gépen, pilot és staging 4/8. Valódi Contabo-mérés, feedek, sorok, mentés nincs mérve.
- 0.10 kész, PR #7 (`8b3ad60`): naplószűrő, éles hibakezelő hivatkozási azonosítóval, boot-ellenőrzés (APP_DEBUG, süti), CSP nonce-szal és biztonsági fejlécek, rate limiterek, architektúra-tiltások, `ft-security` frissítve; 148 teszt. Döntés (Zsolt): munkamenet-süti **SameSite=Lax** + CSRF token (a Strict eltörte a levélből kattintott megerősítő linket); a terv mindkét példányában rögzítve. Nincs kipróbálva: CSP a Vite dev szerverrel, HSTS valódi HTTPS-en, Redis-limiter élesben, passkey, fizetési és OAuth-visszatérés.
- 0.11 kész, PR #8 (`7e84517`, Zsolt jóváhagyta): `docs/definition-of-done.md` (PR, funkció, kiadás szintű DoD, elfogadási feltétel formája, kivételek), PR-sablon. A PR 10 nyitott kérdést sorol; a jóváhagyással az ügynök javaslatai érvényesek (pilot bérlő staging helyett, a beolvasztás a jóváhagyás, félkész funkció útvonala élesben nem regisztrálódik, csilingelés: Tulajdonos és Vezető). Nincs eldöntve: QA-review gazdája, új CI-ellenőrzések, merge queue pótlása, súgó helye, terheléses küszöbök. Az első PR-leírásba bekerült egy „Generated with Claude Code” sor (törölve, de a GitHub szerkesztési előzményében megmaradt).
- Következő: 0.12 kék-zöld telepítő automatikus visszaállással, majd 0.13 mentés- és visszaállítási próba, 0.14 feature flag.

### 2026-11-27, Claude (Claude Code), FountainTrade 2.0: 0. szakasz indulása
- Az új 2.0 tár helyben készült a B16G314 gépen: `C:\work\fountaintrade`, `main` ág, nincs remote, nincs GitHub-tár (a tulajdonos döntése). T3 Code projekt: `fountaintrade`. A munkát egy delegált Claude Opus 5.5 ügynök végezte a B16G314-en (az Omarchyn nincs PHP és nincs Docker-jog).
- Előtte a B16G314 Claude-belépése `403 oauth_not_allowed_for_organization` hibát adott (a Claude Code „payment past due” üzenetként mutatja), a terminálban is; a szervezet ugyanaz volt (`orgId` egyezett). Kilépés és újbóli belépés után működött. A T3 #29393 (entrypoint) nem ez a hiba.
- Kész (0.1, 0.2, 0.3, 0.5), 6 commit (`f5e510f`…`c1db6a5`): Laravel 13.44.1 a `laravel/vue-starter-kit` `dev-main`-jéből (a v1.0.2 címke még Laravel 12), PHP 8.5.13 (`php:8.5-fpm-bookworm`, `"php": "^8.5"`), Pint `declare_strict_types`, saját `ModuleManager` (`app/Modules/`) és `modules/Core` minta modul `module.json`-nel és modul-`AGENTS.md`-vel, Docker (`compose.yaml`: app, web, worker, scheduler, MariaDB 12.3.3, Redis 8.12.0, Mailpit, MinIO, vite profil, test profil; külön `compose.prod.yaml`), magyar README, projekt-`AGENTS.md`, `CLAUDE.md`.
- Kipróbálva (az ügynök jelentése szerint): build, `composer install`, `npm run build`, HTTP 200 a `/`, `/up`, `/login` oldalon, 5 migráció MariaDB-n, `docker compose run --rm test` 71 teszt zöld (209 assertion, a `testing` MariaDB adatbázison), Pint és Larastan (level 7) hibátlan, a `compose.prod.yaml` próbatitkokkal 200. A Vite HMR böngészőben nincs kipróbálva.
- Kompatibilitás (dry-run, csak feloldhatóság): Sanctum 4.5.0, Horizon 5.52.0, Pennant 1.28.0, Cashier 16.11.0, spatie/laravel-permission 8.5.1, brick/money 0.15.2, Boost 2.10.4 mind feloldható.
- Eltérések: a `module.json` `providers` és `description` kulcsot kapott; hibás leírónál az alkalmazás nem indul; PHPUnit maradt (nem Pest); `vendor/` és `node_modules/` nevesített volume-ban (Windows bind mount lassú), a composer/npm csak konténerben fut.
- A hivatalos `minio/minio` image már nem érhető el, az ügynök a közösségi `pgsty/minio` forkot tette be. Döntés (a tulajdonos, 2026-11-27): fejlesztésben és tesztben **RustFS**, élesben **szolgáltatott S3** (Contabo Object Storage, Hetzner, Backblaze B2 vagy Cloudflare R2, a választás a 0.9-es mérésnél); a terv 11. pontja frissítve. A cserét egy újabb delegált ügynök elvégezte a B16G314-en, 6 commit (`a4ec0c8`…`5c0decf`): `rustfs/rustfs:1.0.7`, `rustfs-init` bucket-létrehozás, `rustfs-test` a test profilban (tmpfs), `league/flysystem-aws-s3-v3`, a `compose.prod.yaml`-ban nincs objektumtár (S3 csak környezeti változóból). Kipróbálva (az ügynök jelentése szerint): `/up` 200, RustFS healthy, `docker compose run --rm test` 74 teszt zöld (228 assertion), benne 3 S3 integrációs teszt (feltöltés, letöltés, listázás, törlés, path-style URL, aláírt URL meghívva). A `compose.prod.yaml` csak `config` ellenőrzéssel, indítva nem volt (nincs még éles S3). A régi `minio-data` volume megmaradt.
- 0.6 CI kész (delegált ügynök, B16G314), 8 commit (`dce3c93`…`46e3546`): `phpat/phpat` 0.12.5 modulhatár-szabályok (más modulból csak `Contracts`/`Events`, `App`/`Database` modulból csak `Contracts`/`Events`, modul nem hivatkozhat `App\Http`-ra), helyi `docker compose run --rm ci` (composer validate, Pint, Larastan+phpat, PHPUnit, npm build, `vp check`, `vue-tsc`), `.github/workflows/ci.yml` (`runs-on: [self-hosted, linux, fountaintrade]`, jobok: lint, static, tests, frontend, `CI Gate`), `docs/ci-runner.md` (csak leírás). Kipróbálva (az ügynök jelentése szerint): a helyi CI zöld (77 teszt, 235 assertion), friss klónban a workflow lépései zöldek, szándékos szabálysértésre 6 hiba és kilépési kód 1, actionlint 1.7.12 hibátlan. NEM futott: GitHubon a workflow (nincs tár, nincs runner), branch protection nincs. A Vite+ formázó a Markdown-, compose-, `pint.json` és `modules/` fájlokat nem nézi.
- GitHub-tár: `zsoltacsai/fountaintrade` (privát), a `main` feltöltve. CI-runner a B16G314-en Docker-konténerben (`ops/ci-runner/`, `ghcr.io/actions/actions-runner:2.338.2` + compose plugin, `runner` felhasználó sudo nélkül, név `b16-docker-1`), a CI külön `docker:29.9.3-dind` sidecaron TLS-sel, nem a gép fő Docker-démonján. Két `main`-futás (pl. 46074374513) és a PR #1 futása zöld (lint, static, tests 77, frontend, `CI Gate`). Számlázási blokk nem volt. A `main` védett: kötelező `CI Gate` (`strict`), PR kötelező, `enforce_admins`, force push és törlés tiltva; merge queue személyes tárban nincs. Nincs kipróbálva: a közvetlen push elutasítása, a runner önfrissítése, indulás a Docker Desktop újraindítása után, a dind lemezfoglalása hosszabb távon. Nyitott: PR #1 (naplóbejegyzés) beolvasztása; a PR leírásában „Generated with Claude Code” sor van.
- 0.4 kész, PR #2 (`feat/boost-and-skills`, 5 commit, utolsó `cf39798`), a CI zöld (run 46078933843: lint, static, tests, frontend, `CI Gate`). Tartalom: a terv bemásolva (`docs/fountaintrade-plan.md`, a blob-hash egyezik); Laravel Boost 2.10.4 (`boost.json`: `claude_code`, `codex`; `.mcp.json` és `.codex/config.toml` a konténerben futó `boost:mcp`-vel; `boost` szolgáltatás a `tools` profilban); a 8 alap `ft-*` skill az `.ai/skills/` alatt, magyarul, külső forrás nélkül (PHPUnit, nem Pest; az `ft-tenancy` tervezett szabály). Kipróbálva (az ügynök szerint): `boost:install` kilépési kód 0, MCP `tools/list` 9 eszköz, `boost:list-skills` 15 skill. Nincs kipróbálva: valódi Claude Code- és Codex-munkamenet a skillekkel (0.8), a Codex skill-betöltése, a `search-docs`.
- PR #1 (`9080f1d`) és PR #2 (`a66aaae`, rebase után, mindkét naplóbejegyzés megtartva) beolvasztva.
- 0.8 kész: PR #3 (`c4918cc`) és PR #4 (`358f45a`) beolvasztva, a CI mindkettőn zöld. `scripts/worktree-setup.sh` (+`.ps1`): `.env` egyedi `COMPOSE_PROJECT_NAME`-mel és 6 portos blokkal (20000 felett, az ágnévből, foglaltság-ellenőrzéssel), composer/npm a konténerben, Boost-generálás, leáll, ha verziózott fájl változott; `--up` a worktree saját stackjéhez (MCP); `worktree-teardown`; `worktree-wait` (állapot: `storage/worktree-setup.status`, napló: `storage/logs/worktree-setup.log`). A 2.0 átadási naplója átkerült a `docs/handoff-log.md`-be (az `AGENTS.md` 47 KB-ról ~31 KB-ra, a Codex 32 KiB-os korlátja alá); `.codex/config.toml`: `project_doc_max_bytes = 65536` (csak megbízható projektben). A B16G314 T3 `fountaintrade` projektjében beállítva: a „Worktree előkészítése” `runOnWorktreeCreate`, továbbá stack indítása/leállítása, tesztek, helyi CI. Próbák (T3 által létrehozott worktree-k, Claude és Codex): a T3 a worktree-t ékezetes helyre teszi (`C:\Users\Felhasználó\.t3\worktrees\...`), nem állítható, de Dockerben nem okozott hibát; a setup automatikusan lefutott, 77 teszt zöld. Ismert korlát: a Claude Code a fő példány (`C:\work\fountaintrade\.claude\skills`) skilljeit tölti be; a Codex a worktree-ben menet közben létrejött skilleket is látja. Nincs kipróbálva: a `worktree-wait` valódi T3-szálban, Linux/macOS.
- Következő: 0.9 terheléses mérés, majd 0.10, 0.11, 0.12–0.14 (Boost és `ft-*` skillek), 0.12–0.14 (kék-zöld telepítő, mentés-próba, feature flag), prod entrypoint és health-check.

### 2026-11-27, Claude (Claude Code), PHP-minimum kitétel a tervben
- Döntés (a felhasználó kérésére): a PHP 8.5 a minimum verzió, amin a rendszer fut; 8.5 alatti PHP-t nem használunk. A `fountaintrade-plan.md` 1. szakasza (Alap) és 11. szakasza (PHP sor) ezt most kifejezetten rögzíti.
- Adatbázis (elfogadva a felhasználó által): MariaDB éles és teszt; SQLite csak gyors egységtesztekhez. A terv 11. szakaszában rögzítve.
- Új igény (jövőbeli megrendelő, 2026-11-27): eladáskor kasszacsilingelés a POS-on, a Beállítások → Kassza menüpontban be- és kikapcsolható. A terv 19. pontjának „Kassza és bolt” táblájában rögzítve (`pos.sale_sound.enabled`, alapból ki).
- Nem változott: a tervezett Docker image, a CI és a teszt parancsai eleve PHP 8.5-öt használnak. Kód nem készült.
- Kipróbálva: nincs (csak dokumentáció módosult).
- Következő: a 0. szakasz indulása új tárban; a `composer.json` `php` követelménye ennek megfelelően `^8.5` legyen (ellenőrzendő a kezdés előtt).

### 2026-11-27, Claude (Claude Code), FountainTrade 2.0 terv
- Csak tervezés, kód nem módosult. Készült: `fountaintrade-plan.md` (a tár gyökerében, nincs commitolva), és ez a bejegyzés, valamint egy hivatkozás az „Architektúra” alatt.
- A terv tartalma: az 1.6.0 funkcióleltára és célmoduljai (a `schema.sql` táblái, a `src/` osztályai és a `webroot/api/` 173 végpontja alapján); moduláris monolit Laravel 13-on, modulonként Composer-csomag `module.json` leíróval; bérlők közös adatbázisban `tenant_id`-val; szerepkörök, regisztráció a számlázók adatigénye szerint; többnyelvűség fordítófájlokkal (en, hu); rendszergazdai felület; egy kattintásos frissítés aláírt Docker image-ből; országok, devizák, MNB-árfolyam; marketplace és webáruház csatornák; előfizetés; méretezés 500 bérlőre; adatátvitel az 1.x-ből; ütemterv; több ügynökös fejlesztés és skillek.
- Döntések (a felhasználótól, mind a tervben): új tár a 2.0-nak; a NAV nyugtaadat az 1.x-be nem kerül, a 2.0-ban csak előkészítve; a bérlő belépés után dől el, a nyilvános rész marketing (Website modul, a 2.0 része); bérlőnként egy számlázó (Számlázz.hu, Billingo vagy NAV), bővíthetően; országok: EU 27, Egyesült Királyság, USA, országmodulok sorrendje Ausztria, Csehország, Szlovákia, Lengyelország, Románia, Egyesült Királyság, USA; saját fiskalizációs modulok (a fiskaltrust csak összehasonlítás); fizetés Stripe és PayPal; csomagok Start 3 990 Ft / € 10.90, Üzlet 7 990 Ft / € 19.90, Prémium 14 990 Ft / € 39.90 (induló marketing ár, ÁFA a későbbi cégalapítás után), bejelölhető Marketplace és AI kiegészítő + 1 000 Ft / + € 3; kuponkód; Barát csomag ingyen, csak speciális URL-ről, adminból kikapcsolható (a meglévők megtartják); nyilvános ingyenes szint nincs, 14 napos próbaidő bankkártya nélkül van; korai ügyfél árgarancia 12 hónap, ajánlói jutalom 1 hónap mindkét félnek; webáruház-motorok WooCommerce, PrestaShop (saját PrestaShop-modullal a valós idejű termékszinkronhoz), Shopify, külön modulokban; marketplace: eMAG, Allegro, Pepita, Árukereső, foodora, feeddel, ahol csak az van; a 19. pont kiegészítő funkciói mind bekerülnek (Shoprenter, UNAS, Google és Meta feed, bankkártya-terminál SumUp és Stripe Terminal, a hazai bankok figyelése, vevőkijelző, mobil leltár, NTAK, állapotoldal, teljes adatexport, nyilvános API, demo bolt, könyvelői hozzáférés, importprofilok); a termékimport a népszerű magyar számlázókkal legyen kompatibilis (az Axel Pro és a JutaSoft mellé), a mintafájlokat a tulajdonos szerzi be; a fejlesztés T3 Code-ban, modulonként külön ügynökkel.
- Skillek: online keresés minden tervezett `ft-*` skillhez, majd a skills.sh auditjainak ellenőrzése (Gen Agent Trust Hub, Snyk, Socket). Kizárva (HIGH, CRITICAL vagy Fail): `laravel-multi-tenancy` (leeovery), `laravel-specialist` és `legacy-modernizer` (jeffallan), `laravel-internationalization-and-translation` (noartem), `release-manager` (borghei), `google-merchant-feed` (agusabas), `shopify-admin`. A többi elfogadva (a felhasználó döntése), a közepes kockázatúak csak a tervben leírt feltételekkel (pl. a `szamlazz-invoicing` nem telepíthető, csak forrás; a Shopify toolkit telemetriáját ki kell kapcsolni).
- Nem ellenőrzött, csak nyilvános forrásból vagy tudásból: a versenytárs-árak (részben összesítő oldalakról), a fiskalizációs és e-számla kötelezettségek országonként, a marketplace- és webshop-API-k részletei, az MNB-szolgáltatás, a Billingo API, a Laravel 13 és a csomagok kompatibilitása, a skillek tartalma (csak az auditjuk). A teljes lista a terv 18. pontjában.
- Megjegyzés: az előző munkamenet (CI, PR #3, self-hosted runner) itt nem folytatódott; a PR #3 és a `CI Gate` állapota változatlanul nyitott az előző bejegyzés szerint.
- Második kör (2026-11-27, ugyanebben a munkamenetben): a tervbe bekerült a 21. pont (döntések). Webshop-fizetést a webshop-motor kezeli, saját checkout nincs. Bekerült a 2.0.0-ba: akciók és árlisták (`Pricing` modul), FEFO és sorozatszám (`Inventory`), mérleg-integráció (`POS`), vásárlói értesítések (`Customers`), készletérkezési értesítő (a Marketplace csomagban), adatvédelmi alapok (EU, UK, USA-beli eltérésekkel). Később: szállítás (`Shipping`, 2.1 után), műszakbeosztás (2.1 után), bolti hardver. Ütemterv: 6a, 7a, 8a, 9b sorok.
- Harmadik kör (2026-11-27, ugyanebben a munkamenetben): a tervbe bekerült a 22., 23. pont és a kedvezmény-szabályok. Pótolt funkciók: Discounts modul (kedvezmények, személyre szabás), ajándékutalvány a végösszegből, névnapok a főoldalon, ügyfél- és beszállító-import, termék-részletező, bizonytalan számla kezelése, kézi tétel eladáskor. Nincs SMTP-beállítás (a webapp kezeli a levelezést) és telepítő-varázsló (nem desktop app). Kombinálhatóság: az ajándékutalvány mindennel kombinálható; az akciós ár nem kap további kedvezményt; a szintkedvezmény csak a nem akciós tételekre érvényes. A ROADMAP.md átvétele: a 1.x „később” tételei a 2.0 szabályai közé kerültek (beszerzés állapotgép, központi ÁFA-számító, NAV módosítási lánc, hibaüzenet-szivárgás tiltása, séma-egyezőség teszt, CA-tároló ellenőrzés, terminál-hibakezelés, HTTP-szintű tesztek).
- Negyedik kör (2026-11-27, ugyanebben a munkamenetben): a tervbe bekerült a 24. pont, a Manufacturing modul (gyártás és összeszerelés). Döntések: 2.0.0-ban, a Purchasing mellett (8a. sor); a termék-típus (alapanyag, félkész, készáru) már a 3. szakaszban bekerül a Catalogba; önköltség: komponensek + munkabér + rezsi; eladáskor a komponens-fogyasztás automatikus, ha van BOM; a gyártási mód a Beállítások → Gyártás menüben választható (egyszerű összeszerelés vagy valódi gyártás), az adatmodell közös.
- Ötödik kör (2026-11-27, ugyanebben a munkamenetben): a tervbe bekerült a 25. pont (javaslatok a nyitott kérdésekre és a 0–2. szakasz megvalósítási terve) és a 26. pont (elfogadott javaslatok, „production először” kitétel). Elfogadott javaslatok: modulbetöltő saját ModuleManager; jogosultság spatie/laravel-permission (csapat-mód); php-fpm és nginx, FrankenPHP csak mérés után; NAV-adószám lekérdezés a platform technikai felhasználójával; hosting Contabo VPS, a méretet terheléses teszt dönti el; CI self-hosted runner, izolált konténerben; AI modul 2.1; NAV-árfolyam az MNB teljesítés napi árfolyama. Kitétel: a 2.0 először a production környezetbe kerül, a staging később külön VPS-en. Kompenzáló intézkedések: nincs újratelepítés, mentés minden kiadás előtt, kék-zöld telepítés automatikus visszalépéssel, feature flag alapból kikapcsolva, külső rendszerek tesztmódban, belső pilot először, havi visszaállítási próba. Nyitott: a wpcaregrid-eset részletei (a tulajdonos ír róla), és az 1.x átállási idővonala. A 0. szakasz kiegészült: kék-zöld telepítő, mentés- és visszaállítás-próba, feature flag.
- Következő: a terv átvitele az új tárba; a 0. szakasz (új tár, Laravel 13 váz, Docker, CI, Laravel Boost, CODEOWNERS, a modul-`AGENTS.md` sablon és az alap `ft-*` skillek megírása), és a 17. pont nyitott döntései.

### 2026-11-24, Claude (Claude Code), CI és ékezetes útvonal
- CI: `.github/workflows/ci.yml` (PR-re és a `main` pushra, `contents: read`): `linux` job (a repo `Dockerfile`-jából épített PHP 8.5 image, teljes PHPUnit), `windows` job (`windows-latest`, `shivammathur/setup-php@v2` PHP 8.5, ASCII-s `GITHUB_WORKSPACE`/`TEMP` ellenőrzéssel, teljes PHPUnit), és a `CI Gate` job (a `main` védelmében kötelező ellenőrzés pontos neve, `needs: [linux, windows]`, `if: always()`, csak akkor zöld, ha mindkettő sikeres). A `Dockerfile` kapott `nodejs` csomagot, hogy az 5 frontend-teszt Dockerben is lefusson.
- A workflow NINCS végigpróbálva: a GitHub Actions jobok 6 másodperc alatt, lépések nélkül elbuktak ("recent account payments have failed or your spending limit needs to be increased"). A YAML érvényes (a jobok létrejöttek), de a Linux, Windows és a Node-os futás a számlázási blokk feloldásáig ismeretlen. A `CI Gate` addig piros, a PR #3 emiatt nem olvasztható be. Az actions főverzióra rögzítve (`actions/checkout@v4`, `shivammathur/setup-php@v2`), ezek elérhetősége nem lett ellenőrizve.
- Ékezetes útvonal, natív Windows PHP 8.5.13 (az ACP 1250, `php.exe` UTF-8 manifest nélkül, `chcp` 852). A 42 failure a korábbi natív futásban NEM bind mount volt (nem Docker), hanem a natív `php.exe` ékezetes helyen (`C:\Users\Felhasználó\.t3\scratch\...\php85`) volt. Ugyanaz a `php.exe` (azonos SHA-256) ASCII-s helyen: minden OK, akkor is, ha a projekt ékezetes (`C:\work\Árvíztűrő tükör\sm`, `C:\work\Felhasználó\sm`) vagy cp1250-en kívüli karaktereket tartalmaz (`C:\work\Çağrı Łukasz 中文\sm`): PHPUnit, dispatcher, SQLite WAL, mentés/visszaállítás, post-deploy ellenőrzés mind OK.
- A hiba feltétele: a `php.exe` útvonala ÉS a gyermeknek átadott argumentum is nem ASCII. Ekkor a `proc_open`-nal (tömbös, string, `bypass_shell`, és `exec(escapeshellarg())`) indított gyermek `argv`-ja dupla kódolt (`Felhasználó` helyett `FelhasznĂˇlĂł`), a gyermek nem találja a fájlokat (`Could not open input file`). Ha a `php.exe` útvonala ASCII, vagy a rövid (8.3) útvonalát használjuk (`C:\work\RVZTRP~1\php.exe`, `cmd /c for %I in ("...") do @echo %~sI`), minden OK.
- Érintett élesbeli folyamatindítások, ha a `php.exe` ékezetes helyen van ÉS a projekt útvonala is ékezetes: `tools/http-dispatcher.php` háttérfolyamatai (`A(z) N háttérfolyamat nem indult el 15 s alatt`, 0 nyitott port, PowerShellből és az installer VBS-launcherével is), `UpdateInstaller` (`proc_open([$phpCli, $script, $appRoot])`: `Could not open input file`; a `-r` próba OK) és az `update-post-deploy-check.php` `php -l` hívásai. A `Database`, a `BackupManager` és a SQLite WAL nem érintett. Ha csak a projekt ékezetes és a `php.exe` ASCII-s, vagy fordítva (ékezetes `php.exe`, ASCII-s projekt), minden működik. Az installer VBS indítói UTF-16LE-vel íródnak, ez ékezetes projektútvonalon is jó; UTF-8 BOM nélkül vagy BOM-mal elbukna, `.cmd` fájlban UTF-8 szöveg `chcp 65001` nélkül is elbukik (az installer nem ír `.cmd`-et).
- Hol lehet a valóságban ékezetes `php.exe`: az `install-windows.ps1` sorrendje: `-PhpPath`, `$PhpDir\php.exe` (alapértelmezett `C:\tools\php85`), PATH (`Get-Command php.exe`), majd hivatalos ZIP a `$PhpDir` alá, végül winget. A winget `PHP.PHP.8.5` csomag portable zip, a felhasználói gyökér `%LOCALAPPDATA%\Microsoft\WinGet\Packages` (ékezetes felhasználónévnél ékezetes, "Felhasználó" a magyar Windows alapértelmezett fióknév lehet). A mérőgépen valóban van ilyen PHP: `C:\Users\Felhasználó\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.4_...\php.exe`. PHP 8.5 winget-csomagmappát nem mértünk.
- Döntés vár a felhasználótól, nem javítottam: (a) az installer kényszerítsen ASCII-s `php.exe` helyet (ha a talált PHP útvonala nem ASCII, telepítse a saját példányát `C:\tools\php85` alá, és a launcherek/konfig azt használják), (b) a kód használja a `php.exe` rövid útvonalát a `proc_open` hívásoknál (a 8.3-as nevek volume-onként kikapcsolhatók, nem megbízható), vagy (c) mindkettő. Javaslat: (a), a kód-oldali védelem nélkül.
- Nem próbáltuk ki: az installer teljes futását, a Pester teszteket, az 5 frontend-teszt futását az új Docker image-ben (Node), és a PHP 8.5 winget-telepítés tényleges helyét.
- Következő: számlázási blokk feloldása és a CI első valódi futása, döntés az ASCII-s `php.exe` kényszerítéséről, majd Composer és autoload, és a `Database.php` bontásának kezdete.

### 2026-11-24, Claude (Claude Code), PHP 8.5 lezárás
- Kihagyott tesztek (Docker, PHP 8.5, 12 darab): 5 Node-függő (`CatalogPaginationFrontendTest::testProductsPageRendersOnlyTheCurrentPageAndKeepsSelectionSemantics`, `DashboardAiCardEscapingTest::testRenderAiUsageStatusRendersHostileModelAndProviderNamesAsTextInRealJsEngine`, `FrontendIdempotencyKeyTest::testTransferAndReturnButtonsKeepAStableKeyAndSendOnce`, `ProductCatalogScalingTest::testTextSortsMatchJavaScriptHungarianLocaleCompare`, `SearchListboxKeyboardTest::testArrowKeysEnterAndEscapeActuallyDriveTheListbox`: "a node nem érhető el"), 1 platformfüggő (`HttpDispatcherTest::testRequestsFailOverWhenABackendProcessDies`: a háttérfolyamat nem azonosítható), 1 Windows-only (`MysqlBackupRestoreIntegrityTest::testCommandDetectionWorksOnWindows`), és az 5 szándékosan Windows-only teszt (`OllamaProvisionerTest` 2, `WindowsDispatcherActivatorTest` 3). A 7-ről 12-re nőtt szám tehát pontosan az 5 Windows-only teszt. A Docker image-ben nincs Node, ezért az 5 frontend-teszt Dockerben nem fut le (Windowson natívan lefutott). Ez lefedettségi hiány, a Dockerfile-ba Node kell.
- Natív Windows (PHP 8.5.13 `php-8.5.13-Win32-vs17-x64.zip`, a windows.php.net hivatalos forrásából, PHPUnit 10.5.67), ASCII-s útvonalon (`C:\work\...`, TEMP is ASCII-s), `c2ee8d3` commiton:

  | Környezet | Tesztek | Failure | Error | Warning | Deprecation | Skipped | Idő |
  |---|---:|---:|---:|---:|---:|---:|---|
  | Docker, PHP 8.5 | 2198 | 0 | 0 | 0 | 0 | 12 | 10:29 |
  | Natív Windows, PHP 8.5 | 2198 | 0 | 0 | 0 | 0 | 2 | 11:04 |

  A natív 2 skip: `BackupManagerTest` két POSIX-jogosultsági tesztje. Az 5 Windows-only teszt natívan lefutott és sikeres. A `MigrationAtomicityTest` konkurrens tesztje natívan 0/20 hibás. A migrációs `flock` NTFS-en működik: külön szkriptben 8 folyamat, 160/160 növelés, 0 átlapolódás. A zár a teljes tesztkészletben, valódi migrációkon is lefutott (a teszt zöld).
- Fontos: ékezetes útvonalon (`C:\Users\Felhasználó\...`) a natív futás 42 failure, 2 error eredménnyel jár, az eredeti, PHP 8.5 előtti kódon (`28827fc`) is ugyanazokkal a tesztnevekkel, és a `MigrationAtomicityTest` 20/20 hibás (a gyerekfolyamat `require` hívása nem találja a `Database.php`-t: `Failed opening required`). Ez a környezet (nem ASCII-s útvonal a `proc_open`-nal indított PHP-nál) hibája, nem a kódé. A Windows telepítésnél ASCII-s telepítési útvonal ajánlott, ezt nem vizsgáltam tovább (az installer ezt jelenleg nem ellenőrzi).
- PHP 8.5 a windows.php.net-en: a `releases.json` `8.5` kulcsa 8.5.13, `ts-vs17-x64` (zip: `php-8.5.13-Win32-vs17-x64.zip`, SHA-256 a JSON-ban). A `windows.php.net/downloads/releases/...` címek 302-vel a `downloads.php.net/~windows/releases/...`-re irányítanak. A winget-ben a `PHP.PHP.8.5` létezik (8.5.12, 8.5.13). Az `install-windows.ps1` már a `8.5`/`ts-vs17-x64` kulcsot használta, javítva: egy nem létező `$v83.version` hivatkozás a sikerüzenetben (`$v85`), a `C:\tools\php83` alapértelmezett mappa `php85` lett (installer, `install.txt`, Pester tesztek), a Linux szerver-leírás és a README cron-útvonala `php8.5`. Nem ellenőrzött: az `install-windows.ps1` tényleges végigfuttatása (letöltés, SHA-256, kicsomagolás), a Pester tesztek futtatása, és hogy a Debian/Ubuntu csomagforrásokban elérhető-e `php8.5-*` (az `telepites-tavoli-szerver.txt` ezt feltételezi).
- Pull request: `chore/php85-docker` a `main`-be. A `main` védett (`CI Gate` kötelező státusz), de a tárban nincs `.github/workflows`, ezért a `CI Gate` státuszt jelenleg semmi nem állítja elő. A beolvasztást a felhasználó végzi.
- Következő: a `CI Gate` workflow létrehozása (vagy annak kiderítése, honnan jön), Node a Docker image-be, ASCII-s útvonal ellenőrzés az installerben, majd Composer és autoload, és a `Database.php` bontásának kezdete.

### 2026-11-24, Claude (Claude Code)
- Döntések: az új rendszer Dockerben fut (a PHP 8.5-öt a konténer adja). Az 1. szakasz még a mostani kódon fut (Docker, Composer-autoload, tesztek, a `Database.php` bontásának kezdete), a Laravel a 2. szakaszban jön a bérlőkezeléssel és a Core modullal.
- Készült: `Dockerfile` (php:8.5-cli, csak a hiányzó kiterjesztések: gd, zip, pdo_mysql, pcntl; PHPUnit 10 phar), `compose.yaml` (`app` a 8080-as porton, `test` a `test` profilban: `docker compose run --rm test`), `.dockerignore`. Elavulások javítva: 114 `curl_close`, `finfo_close`, `imagedestroy` hívás törölve; 64 `setAccessible` hívás törölve a tesztekből; a CSV függvények (`fputcsv`, `fgetcsv`) explicit `escape` paramétert kapnak (a korábbi alapértelmezett `\`-sel, viselkedés nem változik); `Database.php`: `PDO::connect()` és `Pdo\Sqlite::createFunction()`. A README, az `install.txt` és az `install-windows.ps1` minimum PHP 8.5-re állítva.
- Kipróbálva (B16G314, Docker Desktop 4.98.0, PHPUnit 10.5.67): a build sikeres, a PHPUnit 10 phar fut PHP 8.5 alatt. Teljes tesztkészlet, 2198 teszt (az ág `c4dc8d7` commitja és az eredeti `28827fc` kód):

  | Futás | Failure | Warning | Deprecation | Skipped |
  |---|---:|---:|---:|---:|
  | 8.5, eredeti kód + Docker fájlok (a javítások előtt) | 6 | 6 | 151 | 7 |
  | 8.5, `chore/php85-docker` ág | 2 | 0 | 0 | 12 |
  | 8.3, eredeti kód (`28827fc`) | 6 | 0 | 0 | 7 |

  A deprecationök és warningok az ágon megszűntek. A skipped 7-ről 12-re nőtt az 5 Windows-függő teszt miatt.
- Hibák: az 5 Windows-függő teszt (`OllamaProvisionerTest` 2, `WindowsDispatcherActivatorTest` 3) 8.3 alatt is bukott, vagyis nem 8.5 miatti, hanem Windows-függő. Futásidejű feltételt kaptak (`PHP_OS_FAMILY !== 'Windows'` esetén skipped), nem törölte őket senki. Ellenőrizetlen, hogy Windowson (natívan) továbbra is lefutnak.
- `MigrationAtomicityTest::testConcurrentDatabaseInstantiationMigratesSafelyAcrossRealProcesses`: nem a Windows bind mount miatti és nem PHP 8.5 miatti. A konténerben a `/tmp` overlayfs, a teszt ott hozza létre az SQLite fájlt. 25 futásból (alap `/tmp`, `--tmpfs /tmp`, named volume, `--cpus 1`, és PHP 8.3 alap `/tmp`, konfigurációnként 5) 3 sikerült, a többi `database is locked` hibát adott (12 helyett 8–11 sikeres folyamat). Ez valószínűleg a SQLite migrációs zárolás egyidejű folyamatoknál instabil volta (a `Database::ensureSchema` párhuzamos migrációja), a kiváltó okot a mérés nem bizonyítja és nincs javítva. A CHANGELOG szerint ez a teszt a Windows gépen korábban zöld volt, ott nem mértük újra.
- `ActionProposalExpiryExecutionTest::testConcurrentExecuteOfExpiredApprovedProposalExecutesNothing` (`tests/ActionProposalExpiryExecutionTest.php:275`) instabil, PHP 8.5-től és 8.3-tól függetlenül: 41 ismételt futásból 4 bukott (célzott futás 8.5: 1/10, 8.3: 1/10, 8.5 `--cpus 1`: 1/10, teljes fájl 8.5: 1/5). A hiba mindig ugyanaz: elvárt `[]`, kapott egy vagy két `approved` válasz. Az `ActionProposalConcurrencyTest` és az `ActionExecutionConcurrencyTest` 3-3 futásból sikeres, az utóbbi naplójában viszont `PDOException: no such table: purchase_order_drafts` alkalmazáshiba szerepel (nem okoz tesztbukást, nincs kivizsgálva). A hiba lehet valódi versenyhelyzet a lejárt javaslatok végrehajtásában, a mérés ezt nem bizonyítja.
- Nem ellenőrzött feltevések az `install-windows.ps1`-ben: a windows.php.net `releases.json` `8.5` kulcsa és a `ts-vs17-x64` build neve, valamint a winget `PHP.PHP.8.5` azonosító. A `C:\tools\php83` alapértelmezett mappanév és a Pester tesztek hivatkozása változatlan, a Pester tesztek nem futottak. A `telepites-tavoli-szerver.txt` még php8.3 csomagokat ír.
- Párhuzamossági hibák javítása (PHP 8.5, Docker, Windowsos gépen mérve):
  - `ActionExecutor::execute()`: sikertelen claim után a végrehajtó előbb olvasta a státuszt, és csak utána próbálta lejárttá tenni a sort. Egy másik folyamat közben már `expired`-re állíthatta, így a `rowCount` 0 lett, és a régi `approved` státusz került a válaszba. Most az atomi, feltételes `expireUnexecutedActionProposal()` fut először, a státusz olvasása csak utána jön. A claim maga (`claimActionProposalExecution()`) már korábban is atomi volt, a lejárat-ellenőrzéssel együtt. Javítás előtt kb. 10% hibás, utána 0/50.
  - `Database::connect()`: a `journal_mode = WAL` PRAGMA a `busy_timeout` beállítása előtt futott, így egy másik folyamat zárja miatt azonnal `database is locked` hibát adhatott. A sorrend megcserélve.
  - `Database::ensureSchema()`: a SQLite-migrációk a `<adatbázis>.migrate.lock` fájlon megszerzett `flock` alatt futnak, a zár megszerzése után a verzió újraolvasásával. A migrációk saját tranzakciói és atomicitása változatlan. Egy önálló migráció 30 ms, tehát a hiba nem időtúllépés volt.
  - A `MigrationAtomicityTest` konkurrens tesztje: csak a `busy_timeout` sorrendjével 23/30 hibás, a zárral együtt 0/30.
  - `purchase_order_drafts` naplóüzenet: nem migrációs hiba. Az `ActionExecutionConcurrencyTest` szándékosan nevezi át a táblát a sikertelen végrehajtás szimulálásához, az `ActionExecutorTest` pedig eldobja.
- Teljes készlet PHP 8.5 alatt, három egymás utáni futás a javítások után:

  | Futás | Tesztek | Failure | Error | Warning | Deprecation | Skipped | Idő |
  |---|---:|---:|---:|---:|---:|---:|---|
  | 1 | 2198 | 0 | 0 | 0 | 0 | 12 | 09:15 |
  | 2 | 2198 | 0 | 0 | 0 | 0 | 12 | 09:25 |
  | 3 | 2198 | 0 | 0 | 0 | 0 | 12 | 09:15 |

- Következő: a Windows-függő tesztek natív Windows-futtatása. Utána Composer és autoload, és a `Database.php` bontásának kezdete. A munka a `chore/php85-docker` ágon van, a `main`-be nincs beolvasztva. A Linux gépen a Docker csak a `docker` csoportba vétel után érhető el.

### 2026-11-24, Claude (chat)
- A tár (`zsoltacsai/stock-manager-app`, main, 1.6.0) átvizsgálva, az `AGENTS.md` ehhez igazítva. Az előző, régebbi chat-másolat alapján írt változat (séma 12, 17 oldal, közös jelszó) elavult volt, ez a fájl váltja.
- Döntések: minimum PHP 8.5 (a Laravel 13 támogatja), Laravel, közös adatbázis `tenant_id`-vel, offline kassza az első felhős verzióban (12 órás korlát a legutóbbi szinkrontól), böngészős nyomtatás, Inertia és Vue 3 a vezérlőpulton és külön Vue PWA a kasszán, WebP alapértelmezetten és Pepitához JPG.
- Árak előzetesen: Alap 3990 Ft/hó, Marketplace 5500 Ft/hó, nettó, tárhelykerettel. ÁFA későbbre halasztva.
- Kód nem változott, csak dokumentáció (`AGENTS.md`, `CLAUDE.md`, `docs/ARCHITEKTURA.md`).
- Következő: 0. szakasz (a helyi gép PHP-jának frissítése 8.5-re, a tesztek lefuttatása 8.5 alatt és az elavulási figyelmeztetések javítása), majd az 1. szakasz (Docker, Composer, a `Database.php` modulokra bontása, tesztek).
