# FountainTrade 2.0 – átépítési terv (Laravel)

Állapot: tervezet, 2026-11-27. Kód nem készült, a meglévő 1.6.0 kód csak olvasva lett.
Alapja: `AGENTS.md`, `docs/ARCHITEKTURA.md` (elfogadott felhős irány), `README.md`, `ROADMAP.md`, a `schema.sql` táblái, a `src/` osztályai és a `webroot/api/` 173 végpontja.

## 1. Cél és alapdöntések

| Téma | Terv |
|---|---|
| Verzió | **FountainTrade 2.0.0** az első kiadás. Az 1.x ág karbantartási ágként él tovább (a pilot ügyfeleknek), új funkció csak a 2.x-be kerül. |
| Alap | Teljesen új kódbázis Laravelen (a `docs/ARCHITEKTURA.md` szerint Laravel 13, **PHP 8.5 minimum, ez alatt nem fut és nem támogatott**, `declare(strict_types=1)`). Az 1.x kódot nem portoljuk soronként: az üzleti szabályokat és a 2198 tesztet specifikációként használjuk. |
| Felépítés | Moduláris monolit: egy alkalmazás, belül szigorúan elválasztott, külön verziózott modulokkal. |
| Bérlők | Közös adatbázis, `tenant_id` minden bérlői táblában, központi globális szűrővel (elfogadott döntés). |
| Felhasználók | Több bérlő, bérlőnként több felhasználó, szerepkörök és jogosultságok, kasszán gyors PIN. |
| Csomagok | A bérlő csomagja határozza meg, mely modulok és milyen korlátok (termékszám, felhasználó, telephely, csatorna) érvényesek. |
| Nyelv | Angol és magyar induláskor, fordítófájlokkal, új nyelv fájl hozzáadásával bővíthető. |
| Felület | Vezérlőpult: Inertia + Vue 3 (Vite). Kassza: külön Vue 3 PWA, offline-first. Saját CSS, CSS változók. |
| Futtatás | Docker fejlesztésben, tesztben és a VPS-en is. |
| Frissítés | GitHub Release → aláírt Docker image → egy kattintás a rendszergazdai felületen, automatikus mentéssel és visszaállással. |
| Méret | Első cél kb. 500 ügyfél (bérlő), **több országból**: az EU 27 tagállama, az Egyesült Királyság és az USA (döntve). |
| Ország és deviza | Bérlőnként ország és alapdeviza, többdevizás árak és bizonylatok, napi MNB-árfolyam (13. pont). |
| Marketplace | eMAG, Allegro, Pepita, Árukereső, foodora; ahol a platform csak feedet fogad, ott feedet adunk (12. pont). |
| Tár | **Új tár** a 2.0-nak (döntve, 2026-11-27). Az 1.x a `stock-manager-app` tárban marad karbantartásra. |
| Felületek | Nyilvános marketing- és tájékoztató oldalak; az **ügyfélfelület** (POS, vezérlőpult) csak e-mail cím és jelszó megadása után érhető el. A bérlőt a belépés határozza meg, nincs aldomain (döntve). |

A korábbi napló szerint az 1. szakasz (Composer, a `Database.php` bontása) a mostani kódon futott volna, és a Laravel a 2. szakaszban jött volna. Ez a terv ezt felváltja: a 2.0 új tárban indul, az 1.x-en csak hibajavítás és a pilothoz szükséges dolgok készülnek.

### Döntések (2026-11-27)

| Kérdés | Döntés |
|---|---|
| Tár | új tár a 2.0-nak |
| NAV nyugtaadat az 1.x-ben | még nem kell, az 1.x-ben csak a számla marad; a 2.0-ban a ReceiptData modul helye, adatmodellje (napi összesítő adómértékenként) és eseményei előkészítve, a beküldés később |
| Bérlő-feloldás | belépés után; a főoldal és az aloldalak marketing jellegűek, az ügyfélfelület belépéshez kötött |
| Számlázó | bérlőnként egyszerre csak egy szolgáltató (Számlázz.hu, Billingo vagy NAV közvetlen); a szolgáltató-felület bővíthető marad további (pl. külföldi) számlázókkal |
| Ország, deviza | választható ország és deviza, MNB-árfolyam lekérése |
| Marketplace | eMAG, Allegro, Pepita, Árukereső, foodora; feed ott, ahol csak az van |
| Országok a 2.0.0-ban | az EU 27 tagállama, Egyesült Királyság, USA |
| Marketing oldal | a 2.0 része (Website modul), a különálló landing oldal kiváltva |
| Webáruház-motorok | WooCommerce, PrestaShop, Shopify, mindegyik külön modulban, közös Webshop réteggel (12. pont) |
| Fiskalizáció | saját országmodulok; sorrend: Ausztria, Csehország, Szlovákia, Lengyelország, Románia, Egyesült Királyság, USA |
| Ingyenes csomag | nyilvánosan nincs; Barát csomag csak speciális URL-ről, adminból kikapcsolható |
| Fizetés | Stripe és PayPal |
| Előfizetés | Start, Üzlet, Prémium csomag, Marketplace és AI kiegészítő, kuponkód, rejtett, csak kóddal elérhető ingyenes Barát csomag (5. pont) |

## 2. Funkcióleltár (1.6.0) és célmodul

Minden meglévő funkció átkerül egy modulba. A modulok kisebbek, mint a `docs/ARCHITEKTURA.md` eredeti listájában, hogy egy javítás egy kis modult érintsen (WordPress-bővítmény szerű elv).

| Jelenlegi funkció (1.6.0) | Fő források ma | 2.0 modul |
|---|---|---|
| Bérlő, felhasználó, belépés, CSRF, munkamenet, PIN-es dolgozók, jogszintek (Eladó/Vezető) | `Auth.php`, `staff.php`, `staff-*` API | **Core** |
| Beállítások, logó, nyugta fej- és lábléc | `Settings.php`, `beallitasok.php` | **Core** (beállítás-tár), a modulspecifikus kulcsok a modulokban. SMTP-beállítás nincs: a levelezést a webapp kezeli (döntve). |
| Tevékenységnapló, rendszeresemény-napló, értesítési központ, globális kereső (Ctrl+K) | `audit_log`, `system_events`, `global-search` | **Core** (Audit, Notifications, Search szolgáltatás, modulok regisztrálnak bele) |
| Termékek, csoportok, márkák, kép, leírás, ártörténet, ár-validáció | `products`, `price_history`, `PriceValidator.php` | **Catalog** |
| Vonalkód-generálás (EAN-13), címkenyomtatás, vonalkód-olvasó | `ean13.js`, `label-print.html`, `generate-barcode` | **Catalog** (Labels almodul) |
| Import más programból (CSV, XLS, XLSX, importprofilok, pl. JutaSoft), export | `CsvImporter.php`, `ImportProfiles.php`, `Xls*Reader.php` | **Import** (külön modul, mert gyakran változik) |
| Készlet, telephelyek, átvezetés, készletmozgások, leltár, alacsony készlet, előrejelzés | `locations`, `location_stock`, `stock_transfers`, `stock_takes`, `LowStockNotifier.php` | **Inventory** |
| Beszállítók, beszerzés, beszerzési javaslat, árrés, beszerzési piszkozat | `suppliers`, `purchases`, `PurchaseDecisionService.php`, `purchase_order_drafts` | **Purchasing** |
| Kassza, eladás, kézi tétel, nyugta, QR titkos tokennel, részleges visszárú és sztornó, nyugta e-mailben | `sales`, `sale_items`, `returns`, `receipt.html`, `send-receipt-email` | **POS** (Sales) |
| Napi zárás, ÁFA-bontás, pénztárgépek, kasszanyitás/zárás, pénzmozgás | `closings`, `cash_registers`, `cash_sessions`, `cash_movements`, `VatAllocation.php` | **CashManagement** (a POS-ra épül) |
| Vásárlói törzs, ügyfélprofil, GDPR export és törlés, cégadat-lekérés adószámból, irányítószám-kereső | `customers`, `NavTaxpayerLookup.php`, `irsz-lookup` | **Customers** |
| Törzsvásárlói pont, hűségszintek, ajándékutalvány | `loyalty_transactions`, `gift_cards` | **Loyalty** |
| Kedvezménykód, kupon, szintkedvezmény, akciók kezelése | `coupons`, `kedvezmenyek.php` | **Discounts** (új modul, lent: 4.a pont) |
| Kimenő számla, számlaszám-sorozat, MODIFY/STORNO, sor és háttérfeldolgozó, PDF | `invoices`, `InvoiceService.php`, `InvoiceNumbering.php`, `InvoiceProviderInterface.php` | **Invoicing** (mag) + szolgáltató-modulok |
| Számlázz.hu | `SzamlazzClient.php`, `SzamlazzInvoiceProvider.php` | **Invoicing.Szamlazz** |
| NAV Online Számla (saját számlázó, XML, token-cache) | `NavClient.php`, `NavInvoiceProvider.php`, `NavInvoiceXmlBuilder.php` | **Invoicing.Nav** |
| Billingo | nincs | **Invoicing.Billingo** (új) |
| Beérkezett számlák NAV-ból | `NavIncomingInvoiceSync*.php`, `incoming_invoices` | **Invoicing.NavIncoming** |
| NAV nyugtaadat-szolgáltatás (2026. 09. 01-től kötelező) | nincs | **ReceiptData** (új; összesítő export, majd M2M) |
| WooCommerce kétirányú szinkron, webhook, push-sor, beérkező webshop-rendelések jóváhagyással | `WooCommerceClient.php`, `wc_push_queue`, `webshop_orders`, `processed_webhook_orders` | **Channels** (mag) + **Webshop** (közös webáruház-réteg) + **Channels.WooCommerce** |
| PrestaShop, Shopify | nincs | **Channels.PrestaShop**, **Channels.Shopify** (új, külön modulok, 12. pont) |
| Marketplace-ek | nincs (a `ROADMAP.md` foodora-pontja ötletként) | **Channels.Emag**, **Channels.Allegro**, **Channels.Pepita**, **Channels.Arukereso**, **Channels.Foodora** (új, 12. pont) |
| Gyártás, összeszerelés, BOM | nincs (1.x-ben nincs gyártási modul) | **Manufacturing** (új, 24. pont; 2.0.0-ban, a Purchasing mellett) |
| Deviza | a táblák `currency` mezőt visznek, de minden HUF-ban összesít, árfolyam nincs (`ROADMAP.md`) | **Core.Money** és **ExchangeRates** (új, 13. pont) |
| Dashboard, forgalmi, készlet-, kassza-riport, top termékek, árbevétel-trend, CSV/XLS exportok | `dashboard.php`, `sales-report.php`, `export-*` API | **Reports** (a modulok riport-csempéket regisztrálnak) |
| AI Copilot, napi intelligencia, anomália, jóváhagyásos javaslatok és végrehajtás, költségkorlát, streaming | `src/Ai/*`, `ai-*` API | **AI** |
| Automatikus mentés, Dropbox, Google Drive, visszaállítás | `BackupManager.php`, `*Provider.php` | **Backup** (bérlői export/import) + üzemeltetési mentés (nem modul, infrastruktúra) |
| Rendszerállapot, kapcsolat-tesztek | `HealthMonitor.php`, `rendszerallapot.php` | **Admin** (rendszergazdai felület) + bérlői „Kapcsolatok” nézet |
| Önfrissítés GitHub Release-ből | `Update*.php`, `GitHubReleaseClient.php` | **Admin.Updates** (új, image-alapú) |
| ESC/POS nyomtatás, hálózati nyomtató | `EscPosPrinter.php`, `ReceiptPrinter.php` | **POS** böngészős nyomtatással (döntve); helyi segédprogram később, opcionális modul |
| PWA, mobil UI | `sw.js`, `manifest.json` | **POS** PWA |
| Beépített útmutató | `utmutato.php` | **Core** (súgó, modulonként saját oldalakkal, fordítható) |
| Névnapok | `HungarianNameDays.php` | **Core** dashboard-widget (belépés utáni főoldal; magyar nyelvhez kötött adat, más nyelven nem jelenik meg) |

Ami **nem** kerül át, mert a felhőben értelmét veszti, vagy mást vált ki:

| 1.x elem | Mi váltja |
|---|---|
| Önálló/Szerver/Kliens üzemmód, HMAC kliens-hitelesítés (`Client*.php`, `registered_clients`) | Felhős, több eszköz egy bérlőn; eszköz-tokenek (Laravel Sanctum) |
| Windows telepítő, `HttpDispatcher`, `WindowsDispatcherActivator`, `install.php`, telepítő-varázsló | Docker image és regisztrációs folyamat. Telepítő-varázsló nincs (döntve: nem desktop app); a regisztráció utáni beállítás-varázsló (6. pont) marad, ez a bérlő onboardingja, nem telepítő. |
| Saját ZIP-es önfrissítő | Image-alapú frissítő (10. pont) |
| `GeoBlocker` | WAF (Cloudflare), opcionális bérlői IP-engedélylista |
| `SimpleXlsWriter`, `XlsReader`, `XlsxReader`, PHPMailer | Composer csomagok (pl. OpenSpout vagy PhpSpreadsheet), Laravel Mail |
| Helyi Ollama telepítés (`OllamaProvisioner`) | Felhős szolgáltatók; Ollama csak megadott végpontként |
| Lineáris `SCHEMA_VERSION` migráció | Laravel migrációk modulonként, időbélyeggel |

## 3. Modulrendszer

### Felépítés

```
app/                    csak a keretrendszer-ragasztó (Kernel, alap szolgáltatók)
modules/
  Core/
    module.json
    composer.json
    src/                Providers, Http, Models, Services, Contracts, Events, Policies
    database/migrations/
    lang/en/, lang/hu/
    resources/js/Pages/ resources/css/
    routes/web.php, routes/api.php
    tests/
  Catalog/
  Inventory/
  ...
  Invoicing/
  InvoicingSzamlazz/
  InvoicingBillingo/
  InvoicingNav/
lang/                   közös fordítások (en.json, hu.json)
```

- Minden modul saját Composer-csomag (`fountaintrade/module-catalog`), a gyökér `composer.json` path repository-ként húzza be. Így a modul önállóan verziózható és tesztelhető, és később külön tárba is kiemelhető.
- Alternatíva a saját betöltő helyett: `nwidart/laravel-modules`. A Laravel 13 és PHP 8.5 támogatását kezdés előtt ellenőrizni kell. Javaslat: saját, vékony `ModuleManager` (a modulok a Composer path csomagjai, a leírót mi olvassuk), mert kevesebb külső függés és pontosan a bérlőnkénti engedélyezéshez igazítható.

### Modul-leíró (`module.json`)

```json
{
  "name": "invoicing-szamlazz",
  "version": "2.0.0",
  "requires": { "core": "^2.0", "invoicing": "^2.0" },
  "provides": ["invoice-provider"],
  "permissions": ["invoicing.issue", "invoicing.storno"],
  "plans": ["basic", "marketplace"],
  "settings": "settings.schema.json",
  "navigation": "navigation.json"
}
```

### Szabályok

- Egy modul csak a másik modul `Contracts` felületét hívhatja, táblájához és belső osztályaihoz nem nyúl (architektúra-teszt, pl. Pest arch vagy deptrac).
- Kommunikáció eseményekkel: `ProductUpdated`, `StockChanged`, `SaleCompleted`, `SaleReturned`, `InvoiceIssued`, `OrderReceived`, `TenantCreated`, `PlanChanged`.
- Táblanév-előtag modulonként (`catalog_products`, `pos_sales`, `invoicing_invoices`).
- Migráció modulonként, időbélyeggel; csak bővítő (expand) migráció egy kiadáson belül, a régi elem törlése (contract) legkorábban két kiadással azután, hogy a kód már nem használja, hogy a visszaállás lehetséges legyen (részletek: 10. pont, „Expand és contract migrációk”).
- Feature flag (Laravel Pennant) az új funkciókhoz: a kiadás és a bekapcsolás külön.
- Modulonként saját `CHANGELOG.md` és verzió; a kiadási jegyzet modulonként mutatja, mi változott.
- Szerződéses tesztek a `Contracts` felületeken.

### Mit jelent a „célzott modulfrissítés” a felhőben

A futó rendszer egy Docker image, ezért élesben nem cserélünk fájlokat a konténerben (biztonsági és visszaállíthatósági okból). Amit a modulrendszer ad:
1. Egy javítás egy modul kódját, migrációit és verzióját érinti, a többi modul nem változik, a tesztek is csak ott és a szerződéseken futnak teljes körben.
2. A kiadás kis image-frissítés; a frissítő csak a változott modul migrációit futtatja (a többinek nincs új migrációja).
3. A rendszergazdai felület modulonként mutatja a telepített és az elérhető verziót, és a kiadási jegyzetet.
4. Bérlőnként a modul ki- és bekapcsolható (csomag vagy rendszergazdai döntés alapján), adatvesztés nélkül.

Külső (harmadik féltől származó) modul futás közbeni telepítése a 2.0-ban nem cél; később privát Composer-tárból (Satis), aláírt csomaggal lehetséges.

## 4. Bérlők, felhasználók, jogosultságok

### Bérlőkezelés
- `tenants` tábla; minden bérlői modell `BelongsToTenant` traitet kap (globális scope + `tenant_id` automatikus kitöltése). Lekérdezésenkénti kézi szűrés tilos.
- Bérlő feloldása: **belépés után** (döntve). Egy domain: a nyilvános rész (`/`, `/arak`, `/funkciok`, `/kapcsolat`, `/aszf`, `/adatvedelem`, blog, súgó) marketing és tájékoztató jellegű, az ügyfélfelület (`/app`, a kassza `/pos`) e-mail cím és jelszó után érhető el. Ha egy felhasználó több bérlőhöz tartozik (pl. könyvelő), belépés után választ, és a felületen válthat. A kiválasztott bérlő a munkamenetben van, kérésenként a jogosultság újraellenőrzött (nem a kliens adja meg a `tenant_id`-t).
- A marketing oldalak a Laravel alkalmazás része (Blade, gyors, SEO-barát, többnyelvű URL-ekkel: `/hu/...`, `/en/...`), külön modulban (**Website**), hogy a tartalom az alkalmazástól függetlenül frissíthető legyen.
- Sorokra, várólistákra, ütemezett feladatokra, fájlokra (`tenants/{id}/...`) és cache-kulcsokra is kiterjed.
- Bérlőnként titkosított titkok (Számlázz.hu kulcs, Billingo API-kulcs, NAV technikai felhasználó és kulcsok, WooCommerce, AI kulcsok): Laravel `encrypted` cast, a kulcs környezeti változóban, sosem naplóba vagy API-válaszba.
- Kötelező elkülönítési teszt minden modulban (A bérlő nem látja és nem módosítja B adatát, API-n és sorfeladaton keresztül sem).

### Szerepkörök és jogosultságok
- Szintek: **Rendszergazda** (platform, külön felület és guard), **Tulajdonos**, **Vezető**, **Pénztáros**, **Könyvelő** (csak olvasás és export), egyedi szerepkörök a bérlőn belül.
- Jogosultságokat a modulok deklarálják (`module.json` → `permissions`); `spatie/laravel-permission` csapat (team = tenant) módban, vagy saját egyszerű táblák. Javaslat: spatie, ha a Laravel 13 támogatása megvan.
- Az 1.x „engedékeny admin-kapu, ha nincs PIN-es dolgozó” viselkedés megszűnik: minden kérés felhasználóhoz kötött.
- Belépés: e-mail + jelszó, e-mail megerősítés, jelszó-visszaállítás, meghívás e-mailben, opcionális 2FA (TOTP) a tulajdonosnak és a rendszergazdának kötelező. Laravel Fortify.
- Kassza: eszköz párosítása tokennel (Sanctum), a pénztárosok PIN-nel váltanak az eszközön; a PIN csak párosított eszközön érvényes, rate limittel.
- Megmaradó biztonsági elvek az 1.x-ből: minden adat és művelet csak API-n át, CSRF token minden állapotváltoztató kérésen, munkamenet-süti SameSite=Lax (döntve, 2026-11-28; a Strict eltöri a levélből, fizetésből és OAuth-ból visszatérő linkeket), rate limit, XSS-védelem, a nyugta-QR titkos tokenje nem kerül lista- vagy részlet-válaszba, a hibaválasz nem tartalmaz SQL-t, útvonalat vagy titkot.

## 5. Előfizetési csomagok, kuponok, fizetés

Az árak **javaslatok**, piackutatás nélkül; kiindulás az `AGENTS.md` előzetes ára (Alap 3990 Ft/hó, Marketplace 5500 Ft/hó). Minden ár nettó. A deviza szerinti árak **fix árlisták** (nem napi árfolyammal átszámolva), hogy az ügyfél havi díja ne ingadozzon.

### Csomagok

| | **Start** | **Üzlet** | **Prémium** | **Barát** (rejtett) |
|---|---|---|---|---|
| Kinek | egy kisbolt, egy kassza | több telephely, webshop | lánc, nagy forgalom | csak kóddal hívható elő |
| Havi díj (nettó) | 3 990 Ft / € 10.90 / £ 9.90 / $ 11.90 | 7 990 Ft / € 19.90 / £ 17.90 / $ 21.90 | 14 990 Ft / € 39.90 / £ 34.90 / $ 42.90 | 0 |
| Telephely | 1 | 3 | 10 | korlátlan* |
| Pénztárgép (kassza-eszköz) | 1 | 3 | 15 | korlátlan* |
| Felhasználó | 2 | 10 | 50 | korlátlan* |
| Termék | 2 000 | 20 000 | 100 000 | korlátlan* |
| Tárhely (képek) | 2 GB | 5 GB | 20 GB | 20 GB |
| Kassza, nyugta, visszárú, napi zárás, offline mód | ✓ | ✓ | ✓ | ✓ |
| Termékek, vonalkód, címke, import, készlet, leltár | ✓ | ✓ | ✓ | ✓ |
| Vásárlói törzs | ✓ | ✓ | ✓ | ✓ |
| Számlázás (egy szolgáltató) | ✓ | ✓ | ✓ | ✓ |
| Alap riportok, CSV-export | ✓ | ✓ | ✓ | ✓ |
| Törzsvásárlói pont, kupon, ajándékutalvány | – | ✓ | ✓ | ✓ |
| Beszerzés, beszállítók, beszerzési javaslat | – | ✓ | ✓ | ✓ |
| Kasszakezelés (pénztárgép-szintű nyitás, zárás) | – | ✓ | ✓ | ✓ |
| Beérkezett számlák (NAV) | – | ✓ | ✓ | ✓ |
| WooCommerce | – | ✓ | ✓ | ✓ |
| Több deviza a kasszán és az árlistában | – | ✓ | ✓ | ✓ |
| Haladó riportok, előrejelzés, árrés | – | ✓ | ✓ | ✓ |
| Bérlői mentés Dropboxba, Google Drive-ra | – | ✓ | ✓ | ✓ |
| API-hozzáférés, egyedi szerepkörök | – | – | ✓ | ✓ |
| Kiemelt támogatás | – | – | ✓ | – |
| Marketplace kiegészítő (jelölőnégyzet) | + 1 000 Ft / + € 3 | + 1 000 Ft / + € 3 | + 1 000 Ft / + € 3 | benne |
| AI kiegészítő (jelölőnégyzet) | + 1 000 Ft / + € 3 | + 1 000 Ft / + € 3 | + 1 000 Ft / + € 3 | benne, havi keretig |

\* „korlátlan”: technikai felső határral (pl. 100 telephely, 1 000 000 termék), a rendszer védelmére; a rendszergazda bérlőnként módosíthatja.

### Kiegészítők a csomagválasztóban (bejelölhető)

A csomagválasztón minden csomag kártyáján (és később a Számlázás oldalon) **jelölőnégyzet**: „Marketplace” és „AI”. Bejelölve a havi díj azonnal frissül, és a regisztráció vagy a váltás ezzel az összeggel megy tovább. A felár minden csomagnál ugyanannyi, így az euróár `.90` végződése megmarad (pl. € 10.90 + € 3 = € 13.90).

| Kiegészítő | Felár havonta | Tartalom |
|---|---|---|
| ☐ **Marketplace** | + 1 000 Ft / + € 3 / + £ 3 / + $ 3 | Árukereső, Pepita, eMAG, Allegro, foodora (és a 13. pont szerinti országos csatornák); csatornaszám: Start 2, Üzlet 5, Prémium korlátlan; havi marketplace-rendelés: Start 300, Üzlet 2 000, Prémium 10 000; +3 GB tárhely |
| ☐ **AI** | + 1 000 Ft / + € 3 / + £ 3 / + $ 3 (javaslat) | napi intelligencia, beszerzési javaslatok, Copilot; havi AI-költségkeret bérlőnként (pl. 1,5 $ szolgáltatói költség); a keret fölött leáll, vagy a bérlő saját API-kulcsával fut tovább |

Példa a csomagválasztó végösszegére (havi, nettó):

| | Start | Üzlet | Prémium |
|---|---|---|---|
| csak csomag | 3 990 Ft / € 10.90 | 7 990 Ft / € 19.90 | 14 990 Ft / € 39.90 |
| + Marketplace | 4 990 Ft / € 13.90 | 8 990 Ft / € 22.90 | 15 990 Ft / € 42.90 |
| + Marketplace + AI | 5 990 Ft / € 16.90 | 9 990 Ft / € 25.90 | 16 990 Ft / € 45.90 |

Megjegyzések a felárhoz:
- A Marketplace korábbi ára 5 500 Ft/hó volt (`AGENTS.md`); az 1 000 Ft-os felár jóval a piaci ár alatt van (lásd lent), ezért **a rendelésszám-korlát a fenntarthatóság feltétele**: a korlát fölött vagy magasabb csomag, vagy rendelésenkénti díj (javaslat: 3 Ft / € 0.01 rendelésenként). A feed-csatornák (Árukereső, Pepita) alig okoznak költséget, az API-csatornák (eMAG, Allegro, foodora) szinkronja és támogatása igen.
- Az AI-felárnál a költségkeret a lényeg: a felár akkor fedezi a valódi API-költséget, ha a havi keretet a választott modell árához igazítjuk. A végleges keretet a 2.0 AI-moduljának mérése (az 1.x `AiPricing`/`AiCostLimits` adatai) alapján kell beállítani.
- Barát csomagban mindkét kiegészítő benne van.

### Egyéb kiegészítők

| Kiegészítő | Havi díj | Tartalom |
|---|---|---|
| Plusz telephely | 1 990 Ft / € 4.90 / £ 4.90 / $ 5.90 | +1 telephely és +1 kassza-eszköz |
| Plusz kassza-eszköz | 990 Ft / € 2.90 / £ 2.90 / $ 2.90 | +1 eszköz |
| Plusz tárhely | 400 Ft / € 0.90 / £ 0.90 / $ 0.90 GB-onként | a csomag kerete fölött (az `AGENTS.md` 300–500 Ft/GB javaslata szerint) |

### Piaci összehasonlítás (2026-11-27, nyilvános forrásokból; az összegeket a szolgáltatók oldalán ellenőrizni kell)

| Szolgáltatás | Ár | Felépítés |
|---|---|---|
| Loyverse | alap POS ingyenes; kiegészítők boltonként: korlátlan eladási előzmény 5 $/hó, dolgozókezelés 25 $/hó, haladó készlet 25 $/hó | freemium, boltonkénti kiegészítők |
| SumUp POS Pro | 55 €/hó (IE), 49 £/hó (UK), haladó készlet +20 €/hó | évente lekötött, a készlet külön |
| Square for Retail Plus | 89 $/hó (US), 49 £/hó (UK) helyszínenként | helyszínenkénti díj |
| Shopify POS Pro | 79 €/hó helyszínenként, a Shopify-előfizetés felett | helyszínenkénti díj |
| Lightspeed Retail | 109 / 179 / 339 $/hó (havi), 89 / 149 / 289 $/hó (éves) | három szint, nincs ingyenes |
| Base.com (BaseLinker) marketplace-integrátor | ingyenes 100 rendelésig; üzleti csomag fix díj + rendelésenkénti díj (a források ellentmondanak: 19 $ vagy 99 € + 0,19 €/rendelés) | rendelésszám alapú, Allegro és eMAG integrációval |
| Magyar felhős kasszák | egy szolgáltatói összehasonlítás szerint 8 000–20 000 Ft/hó; Smart-Cash teljes csomag 12 000 Ft + ÁFA/hó (raktárkezeléssel); C-Order 18 000 Ft + ÁFA/hó-tól | csomagonként, sok helyen pénztárgép-hardverrel |
| Számlázz.hu, Billingo (csak számlázás) | ingyenes alapcsomag, fizetős szintek; a Billingo egy összesítő szerint évi 4 990–39 990 Ft | számlázás, kassza és készlet nélkül |

Következtetés:
- A Start 3 990 Ft / € 10.90 a magyar felhős kasszák alsó sávja alatt van, a nemzetközi helyszínenkénti díjaknak (49–109 $/€) a töredéke. **Döntés: ez induló marketing ár**, később emelünk. Ha a szolgáltatás eléri az alanyi adómentesség határát (500 ügyfélnél kb. 25–40 millió Ft/év), cég alakul, és az árak ÁFA-val értendők; ezt a könyvelővel akkor egyeztetjük. A rendszer ezért már induláskor kezeli: a nettó ár mellett beállítható ÁFA-kulcs (most 0%, AAM jelöléssel a számlán), és árváltozás a következő ciklustól, előzetes e-mail értesítéssel.
- A piac jellemzően **helyszínenként vagy kasszánként** számláz; a mi csomagjaink több telephelyet és kasszát adnak egy díjért. Ez egyszerűbb, de a Prémium felett a „Plusz telephely” kiegészítő tartja arányban a díjat a használattal.
- A Loyverse ingyenes alapja a fő árversenytárs a legkisebb boltoknál. **Döntés: nyilvános ingyenes szint nincs**, ingyenes csomagot csak a barátok kapnak (Barát csomag).
- A marketplace-integrátorok rendelésszám alapján díjaznak; ezért kapott a Marketplace felár rendelés-korlátot.

Források: [Loyverse árak](https://loyverse.com/pricing), [SumUp POS Pro (IE)](https://sumup.com/en-ie/point-of-sale-overview/pos-pro/pricing), [SumUp POS Pro (UK)](https://sumup.com/en-gb/point-of-sale-overview/pos-pro/pricing), [Square for Retail (US)](https://square.com/us/en/point-of-sale/retail/pricing), [Square for Retail (UK)](https://squareup.com/gb/en/point-of-sale/retail/pricing), [Shopify POS (PL)](https://www.shopify.com/pl/pos/pricing), [Lightspeed Retail (NerdWallet)](https://www.nerdwallet.com/reviews/small-business/lightspeed-retail-pos), [Base.com (G2)](https://www.g2.com/products/base-2025-07-22/pricing), [felhős kassza havidíjak (vendeglatoprogram.com)](https://vendeglatoprogram.com/blog/hirek-aktualitasok-a-vendeglatasban/felhos-kassza-program-vs-hagyomanyos), [Smart-Cash](https://smart-cash.hu/), [C-Order](https://eurocassa.hu/penztargep/android/), [Számlázz.hu csomagok](https://szamlazz.hu/packages-and-prices), [Billingo (Subger)](https://subger.com/hu/service/billingo-hu).

### Fizetési ciklus, próbaidő, váltás
- Havi vagy éves fizetés; éves fizetésnél 2 hónap ingyen (kb. 17% kedvezmény), az éves ár is kerek végződéssel (pl. € 109 / év).
- Árképzési szabály: forintban `…990 Ft`, euróban, fontban és dollárban `.90` végződés; a kiegészítők felára egész összeg, hogy a végződés megmaradjon.
- 14 napos ingyenes próbaidő az Üzlet csomaggal, bankkártya nélkül (döntve, 2026-11-27; ez időkorlátos kipróbálás, nem ingyenes csomag); bérlőnként és e-mail címenként egyszer, visszaélés ellen (azonos adószámmal vagy e-maillel nem indítható újra); a végén Start-ra vagy fizetősre vált, különben az adat 30 napig csak olvasható, utána (értesítés után) exportálható és törölhető.
- Csomagváltás bármikor: felfelé azonnal, időarányos elszámolással; lefelé a ciklus végén. Ha a bérlő túllépi az alacsonyabb csomag korlátját (pl. 3 telephely Start-ra váltáskor), a váltás előtt a felület megmutatja, mit kell lezárni; adat nem törlődik, a fölösleg csak olvasható.
- Sikertelen fizetés: türelmi idő (pl. 7 nap, e-mail értesítésekkel), utána csak olvasható mód; a kassza a türelmi idő alatt is elad.

### Kuponkód az előfizetésnél
- Kupontípus: százalékos vagy fix összegű (devizánként megadva) kedvezmény, vagy **csomag-hozzárendelés** (a kód egy rejtett csomagot ad, lásd Barát).
- Időtartam: egyszeri (első számla), N hónap, vagy határozatlan.
- Feltételek: mely csomagokra és kiegészítőkre, havi vagy éves ciklusra érvényes; csak új ügyfélnek; országra szűkíthető; lejárati dátum; összes beváltás korlátja; bérlőnként egyszer.
- Beváltás regisztrációkor (`/register?code=...` hivatkozással is) vagy később a Számlázás oldalon.
- A rendszergazdai felületen: kuponok létrehozása, kódok generálása (egy közös kód vagy sok egyedi, egyszer használatos kód), beváltások listája, visszavonás.
- Az igazság forrása a saját Billing modulunk; a Stripe felé a kupon `coupon`/`promotion code`-ként szinkronizálódik. A PayPal előfizetésekben nincs a Stripe-éhoz hasonló kuponkezelés, ezért PayPalnál a kedvezményes árat mi számoljuk (külön árterv vagy az adott ciklus összegének felülírása), ezt kezdés előtt ellenőrizni kell.
- Visszaélés ellen: rate limit a kódbeváltásra, a kódok nem kitalálhatók (véletlen, legalább 12 karakter), audit minden beváltásról.

### Barát csomag (ingyenes, teljes, csak speciális URL-ről és kóddal)
- Nem jelenik meg az árlistán, a marketing oldalon és a csomagválasztón. **Csak speciális URL-ről** érhető el (pl. `/hu/barat/{kód}`), amely a regisztrációt a kóddal előtöltve nyitja meg; a kód meglévő fiókon a Számlázás oldalon is beváltható, ha a felület engedi.
- A speciális oldal `noindex`, a keresők nem indexelik, és a kód nélkül 404-et ad (nem árulja el, hogy létezik).
- **Rendszergazdai kapcsoló**: „Barát regisztráció engedélyezve” (be/ki). Kikapcsolva a speciális URL és az új kódok beváltása nem működik, de **aki már Barát csomagon van, az megtartja** (a kapcsoló csak az új beváltásokra hat). A kódonkénti visszavonás ettől függetlenül megmarad.
- Tartalma: a Prémium csomag minden modulja, a Marketplace és az AI kiegészítővel együtt. Az AI havi költségkerete alacsony (pl. 5 $), mert az valódi költség; a fölött a bérlő saját API-kulccsal használhatja.
- Kódok: egyediek, egyszer használatosak, a rendszergazda generálja és név szerint megjelölheti (kinek adta). Lejárat megadható (pl. 12 hónap vagy határozatlan), a rendszergazda bármikor visszavonhatja; lejáratkor a bérlő választ fizetős csomagot, az adat megmarad.
- Fizetési mód nem kell hozzá; számla nem készül (0 Ft). A könyvelővel egyeztetni kell, hogy az ingyenes szolgáltatásnyújtásnak van-e adózási következménye.
- Az admin felületen külön szűrő: hány Barát bérlő van, mennyi erőforrást és AI-költséget használnak.

### Fizetés: Stripe és PayPal (döntve)
- **Stripe** (bankkártya, SEPA, Apple Pay, Google Pay): Stripe Billing előfizetés, Laravel Cashier (Stripe) a mi Billing modulunk mögött. Webhookok aláírás-ellenőrzéssel, idempotensen.
- **PayPal**: PayPal Subscriptions API, saját illesztéssel (a Cashiernek nincs hivatalos PayPal-változata).
- Közös Billing modul: `plans`, `plan_prices` (deviza és ciklus szerint), `plan_modules`, `plan_limits`, `addons`, `subscriptions`, `subscription_items`, `coupons`, `coupon_redemptions`, `billing_invoices`; a fizetési szolgáltató csak végrehajt.
- Az ügyfélnek kiállított számla a saját számlázó fiókunkon megy ki (Számlázz.hu vagy Billingo, az Invoicing felületén), devizában is.
- **Adózás több országba eladva** (a könyvelővel egyeztetendő, mielőtt külföldi ügyfél fizet): uniós cégnek fordított adózás (közösségi adószám VIES-ellenőrzéssel), uniós magánszemélynek OSS; az Egyesült Királyságban a nem ott letelepedett szolgáltatónak digitális szolgáltatásnál jellemzően az első értékesítéstől regisztrálnia kell; az USA-ban államonként eltérő forgalmi adó (economic nexus). Az alanyi adómentesség határon átnyúló szolgáltatásnál nem feltétlenül alkalmazható. Segítség lehet a Stripe Tax; alternatíva egy „merchant of record” szolgáltató (pl. Paddle), amely az adót átvállalja; ez most nincs a döntésben, csak jelzés.

### Érvényesítés
- Központi `Entitlements` szolgáltatás (Core): a bérlő csomagjából, kiegészítőiből és a rendszergazdai egyedi beállításokból számolt jogosultság és korlát. A modul útvonalai és menüje csak engedélyezett modulnál élnek, a korlátok a létrehozáskor (pl. új telephely) ellenőrződnek, és a felület előre jelzi a közelgő határt.
- A csomagok, árak, korlátok és kiegészítők a rendszergazdai felületen szerkeszthetők, kódváltoztatás nélkül; a meglévő előfizetés az árváltozásnál a következő ciklustól (értesítés után) vált.

## 6. Regisztráció és fiókadatok

Az online számlázók (Számlázz.hu, Billingo) regisztrációja és a NAV számlaadat-igénye alapján. A cégadatok egyben a bérlő **eladói adatai** a számlán, ezért a NAV és a számlázók által kötelezőnek tekintett mezők kötelezők.

### Felhasználó (a regisztráló személy)
- teljes név, e-mail (megerősítve), telefon, jelszó, felület nyelve, időzóna (alap: Europe/Budapest)
- ÁSZF és adatkezelési tájékoztató elfogadása (verzió + időbélyeg tárolva), opcionális hírlevél-hozzájárulás

### Vállalkozás (bérlő)
- **ország** (elsőként kérdezzük, mert ez határozza meg a további mezőket, az adószám formátumát, az ÁFA-kulcsokat, a címformátumot és az elérhető számlázókat), alapdeviza, alapnyelv
- A lenti mezőlista a magyar vállalkozásra vonatkozik. Más országnál: helyi adóazonosító és formátum-ellenőrzés, EU-n belül közösségi adószám VIES-ellenőrzéssel, a helyi cégnyilvántartási szám; a magyar-specifikus mezők (csoportos adószám, KATA, statisztikai számjel) elrejtve.
- vállalkozás típusa: egyéni vállalkozó, társas vállalkozás (Kft., Bt., Zrt.), egyéb (alapítvány, egyesület)
- név (hivatalos cégnév), rövid név
- adószám (`12345678-1-23`), csoportos adószám és csoporttag-azonosító (ha van), közösségi adószám (`HU12345678`)
- cégjegyzékszám (társas) vagy nyilvántartási szám (egyéni vállalkozó), statisztikai számjel (opcionális)
- ÁFA-státusz: általános ÁFA-alany, alanyi adómentes (AAM), pénzforgalmi elszámolás, KATA-s vagy egyéb jelölés a számlán
- székhely: ország, irányítószám, település, közterület neve, jellege, házszám (a NAV címformátumához bontva is tárolva)
- levelezési cím (ha eltér)
- bankszámla: bank neve, számlaszám (GIRO formátum-ellenőrzés), IBAN, SWIFT (opcionális)
- kapcsolattartó: név, e-mail, telefon; számlaértesítő e-mail
- pénznem (alap Ft), alapértelmezett fizetési mód és határidő
- logó, nyugta fej- és lábléc
- telephely(ek): név, cím, nyitvatartás (az Inventory modul első telephelye)

### Kényelmi funkciók
- Adószám beírásakor a NAV `queryTaxpayer` lekérdezésből előtöltés (az 1.x-ben `NavTaxpayerLookup.php` már megvan, technikai NAV-felhasználó kell hozzá; regisztrációkor a platform saját technikai felhasználójával vagy kézi kitöltéssel).
- Irányítószámból település (`irsz-lookup` már megvan).
- Regisztráció után beállítás-varázsló (onboarding, nem telepítő): csomag, számlázó kiválasztása és kulcsainak megadása (kapcsolat-teszttel), első telephely és pénztárgép, termékimport.

### Kedvezmények kezelése (Discounts modul, döntve)

Új modul (`Discounts`), amely a kedvezményeket egy helyen kezeli, és személyre szabhatók. A Loyalty, a Pricing és a Billing ezt a modult használja, nem saját kedvezményt számol.

Kedvezményfajták:
- kupon (kódos, egyszeri vagy többször használható, lejárattal, feltételekkel),
- szintkedvezmény (hűségszint szerint, a Loyalty modul adja a szintet),
- csoportos kedvezmény (vásárlócsoport, B2B-árlista, pl. Pricing modul),
- akció (termékre, kategóriára, időablakra, mennyiségre: pl. 3 fizet 2),
- személyre szabott kedvezmény (egy adott vevőnek fix százalék vagy összeg, a rendszergazda vagy a tulajdonos állítja).

Személyre szabás: kedvezmény csak kiválasztott vevőnek, vevőcsoportnak vagy szintnek adható; ütemezhető; kombinálhatósági szabály szerint megadható, hogy egy vásárláson más kedvezménnyel együtt használható-e.

**Kombinálhatóság (döntve, 2026-11-27):**
- **Ajándékutalvány** bármely másik kedvezménnyel és akciós áras tétellel kombinálható. Mindig a végösszegből vonódik le, az akciós tételeket is beleértve.
- **Akciós ár** (Pricing modul: időzített, szezonális vagy termékakció) **nem kap további kedvezményt**. Kupon, pont-beváltás, szintkedvezmény és csoportos kedvezmény csak a nem akciós tételekre vonatkozik.
- A többi kedvezmény (kupon, pont, szint, csoportos) egymással a 6. lépés szerinti sorrendben kombinálható, a bérlő beállításától függően (pl. kupon és pont együtt, vagy kizáró szabállyal).
- Személyre szabott kedvezmény a Discounts modulban ugyanígy: akciós tételre nem vonatkozik.

**Szintkedvezmény és akciós ár (döntve):** a szintkedvezmény a nem akciós tételekre érvényes. Akciós tételen a vevő szintje nem ad többletet, az akciós ár a végleges.

**Alkalmazási sorrend (döntve, a végösszegből):**
1. termék- és akciós árak (Pricing, a kedvezmény előtti bruttó ár),
2. kupon, 3. pont-beváltás, 4. szintkedvezmény, 5. csoportos kedvezmény,
6. **ajándékutalvány a végösszegből vonódik le**, a fennmaradó összeget csökkenti (nem kedvezményként, hanem fizetési eszközként kezelve).

Az 1.x szabályát (kupon, pont, szint, utalvány) így pontosítjuk: az utalvány már nem a kedvezmények között, hanem a fizetés előtt levonható összegként szerepel. A visszárúnál a visszatérítés arányos a rendelés kedvezményével (AGENTS.md), és a NAV-számlán a kedvezmény utáni nettó ár szerepel.

### Vevőadatok a számlázáshoz (Customers modul)
- vevő típusa: magánszemély, belföldi cég, EU-s cég, harmadik országbeli (NAV `customerVatStatus`: PRIVATE_PERSON, DOMESTIC, OTHER)
- név, adószám vagy közösségi adószám, cím (bontva), e-mail, telefon, megjegyzés
- az 1.x `customers` tábla mezői (név, telefon, e-mail, adószám, irsz., város, cím, ország, megjegyzés, pont, összes költés) ezt bővítik

## 7. Többnyelvűség

- Laravel fordítás: `lang/en.json`, `lang/hu.json` (közös), modulonként `modules/*/lang/{locale}/*.php`. Kulcs-alapú fordítás (`pos.receipt.total`), nem szöveg-alapú.
- Frontend: ugyanazokból a fájlokból generált JSON (pl. `laravel-vue-i18n` vagy saját Vite plugin), lazy betöltés nyelvenként.
- Nyelv bővítése: új `lang/{locale}` mappa és bejegyzés a `config/locales.php`-ban (név, irány, dátum- és számformátum). Hiányzó kulcsnál angol tartalék.
- Nyelvválasztás sorrendje: felhasználó beállítása → bérlő alapértelmezése → böngésző → angol.
- Formázás: `Intl` (szám, pénznem, dátum) a nyelv és a bérlő pénzneme szerint.
- Ellenőrző parancs (CI-ben): hiányzó és felesleges kulcsok listája nyelvenként; a rendszergazdai felületen fordítás-export/import (CSV vagy JSON) fordítónak.
- Nem fordítandó: a NAV XML, a számlázók felé menő mezők, a jogszabályi szövegek a számlán (a számla nyelve a vevő nyelvéhez külön választható, ahol a számlázó támogatja: Számlázz.hu és Billingo több nyelvű számlát ad).
- E-mail sablonok, nyugta, súgó és hibaüzenetek is fordíthatók.

## 8. Számlázás modul

- Mag (`Invoicing`): számla-modell, tétel, ÁFA-kulcsok, számlatípusok (normál, módosító, sztornó, előleg később), `operation_key` idempotencia, `original_invoice_id` lánc, sor és újrapróbálás, PDF tárolása objektumtárban, audit. Az 1.x README „Számla-műveletek adatmodell” és „MODIFY/STORNO” fejezetei a specifikáció.
- Szolgáltató-felület (az 1.x `InvoiceProviderInterface` alapján): `isAsync`, `issue`, `enqueue`, `supportsOperation`, `requestModification`, `requestStorno`, `testConnection`, `fetchPdf`.
- Bérlőnként **egyszerre csak egy** aktív szolgáltató (döntve). Váltáskor a régi szolgáltató számlái olvashatók maradnak (sztornó és módosítás az eredeti szolgáltatón fut le), új számla már az újon megy. A szolgáltatók modulként érkeznek, ezért később új (pl. külföldi) számlázó egy új modullal felvehető, a mag változtatása nélkül. A szolgáltató-modul a `module.json`-ban jelzi, mely országokban és devizákban használható.
- Magyar szolgáltatók (csomag szerint választható):
  - **Számlázz.hu**: Számla Agent kulcs, XML API (meglévő tudás az 1.x-ben).
  - **Billingo**: API v3, API-kulcs; dokumentumtömb (számlatömb) kiválasztása, partner-szinkron. Új fejlesztés, a hivatalos API-dokumentációt kezdés előtt ellenőrizni kell.
  - **NAV Online Számla közvetlenül**: saját számlaszám-sorozat, XML 3.0, technikai felhasználó, aláírókulcs, cserekulcs, teszt és éles környezet (meglévő tudás az 1.x-ben).
- Számlázz.hu és Billingo esetén a NAV-beküldést a számlázó végzi, mi csak az állapotot követjük.
- Beérkezett számlák (NAV lekérdezés) külön modul, mert csak a NAV technikai felhasználóval működik, a szolgáltatótól független.
- Devizás számla: a számla devizája eltérhet a bérlő alapdevizájától. A NAV forintos ÁFA-összeget és árfolyamot kér; az árfolyam alapból az MNB hivatalos árfolyama a teljesítés napjára (13. pont), és a számlán tárolva marad. A választott árfolyam-szabályt a könyvelővel egyeztetni kell.
- Nyugtaadat-szolgáltatás (ReceiptData) külön modul, csak magyar bérlőnek: napi összesítő adómértékenként, export, majd M2M. **Döntés: egyelőre csak előkészítés** (a modul váza, a napi összesítő adatmodell és a `SaleCompleted`/`SaleReturned` eseményekre épülő gyűjtés; a beküldés később). Az 1.x-ben nem készül. A NAV specifikációt kezdés előtt ellenőrizni kell.
- Más ország bérlőjénél: amíg nincs helyi számlázó modul, a számla a rendszer saját PDF-je (országonként a kötelező számlaadatokkal), a helyi adóhatósági bejelentés nélkül. Ez csak ott elég, ahol nincs kötelező e-számlázás vagy kassza-fiskalizáció; lásd a 13. pont országkészültségi szintjeit. A regisztrációkor és a beállításoknál jelezni kell, mit nem old meg a rendszer az adott országban.

## 9. Rendszergazdai felület (Admin)

Külön útvonal (`/admin`), külön guard, kötelező 2FA, külön audit.

- Bérlők: lista, keresés, létrehozás, felfüggesztés, törlés (GDPR szerinti késleltetéssel), csomag és korlátok módosítása, modulok engedélyezése, használat (tárhely, termékszám, AI-költség).
- Megszemélyesítés (impersonation) csak indoklással, időkorláttal, a bérlő auditjában is látszik.
- Csomagok és árak, feature flagek (globális, csomag, bérlő szintű).
- Előfizetési kuponok és Barát kódok: generálás, kinek adtuk, beváltások, lejárat, visszavonás; Stripe- és PayPal-állapot bérlőnként (5. pont).
- „Barát regisztráció engedélyezve” kapcsoló: kikapcsolva új Barát beváltás nincs, a meglévő Barát bérlők megtartják a csomagot.
- Országok készültségi szintje (Teljes, Kereskedelmi, Tervezett) és országmodulok bekapcsolása (13. pont).
- Modulok: telepített verziók, függőségek, migrációs állapot, kiadási jegyzetek.
- **Frissítések**: elérhető kiadások, egy kattintásos frissítés, előzmények, visszaállás (10. pont).
- Rendszerállapot: sorok (Horizon), ütemező, hibás feladatok, külső kapcsolatok (NAV, Számlázz.hu, Billingo, WooCommerce, AI), tárhely, mentések állapota, hibafigyelés (Sentry vagy saját).
- Rendszereseményi napló és biztonsági napló (belépések, sikertelen próbák, admin-műveletek).
- Országok és ÁFA-kulcsok törzse (érvényességi dátummal), devizák, árfolyam-források állapota (utolsó sikeres MNB- és EKB-lekérés).
- Csatornák platform-szintű állapota: API-hibák, rate limit, feed-generálási sor.
- Fordítások kezelése (export, import, hiányzó kulcsok).
- E-mail sablonok, rendszerüzenetek, karbantartási közlemény a bérlőknek.
- Mentések: platform-szintű adatbázis-mentés állapota, visszaállítási próba eredménye; bérlői export.

## 10. Egy kattintásos frissítés GitHubról

### Kiadás
1. Verziócímke a GitHubon (`v2.1.0`), szemantikus verziózás, a modulok saját verziója a `module.json`-ban.
2. A CI lefuttatja a teljes tesztet, felépíti az image-et, közzéteszi a GitHub Container Registry-ben (`ghcr.io/.../fountaintrade:2.1.0`), aláírja (cosign) és SBOM-ot csatol, majd létrehozza a GitHub Release-t a modulonkénti kiadási jegyzettel és a migrációk listájával.
   - Előfeltétel: a GitHub Actions számlázási blokkjának feloldása, vagy self-hosted runner a VPS-en (lásd az `AGENTS.md` CI-bejegyzését).

### Telepítés a VPS-en
- Az alkalmazás konténer nem kap Docker-socketet. A frissítést egy külön, minimális **frissítő ügynök** végzi a gazdagépen (systemd szolgáltatás vagy külön konténer szűk jogokkal), amely csak egy jól definiált parancsot fogad: „telepítsd a vX.Y.Z-t”.
- Az admin felület gombja egy aláírt kérést tesz a sorba; az ügynök végrehajtja:
  1. előellenőrzés: aláírás, verzió-kompatibilitás (nem ugorható át kötelező közbenső verzió), szabad hely, futó sorfeladatok
  2. adatbázis-mentés és objektumtár-pillanatkép
  3. új image letöltése, migrációk futtatása (csak bővítő migráció), új konténerek indítása a régiek mellett
  4. egészség-ellenőrzés (`/health`, füstteszt)
  5. forgalom átváltása, régi konténerek leállítása; hiba esetén automatikus visszaállás az előző image-re
  6. eredmény, napló és időtartam az admin felületen
- Karbantartási mód csak akkor, ha a migráció nem kompatibilis visszafelé (ezt a kiadás jelzi).

#### Expand és contract migrációk (döntve, 2026-11-28)
Cél: séma-törlés leállás nélkül, a visszalépés végig működjön.

| Kiadás | Mit csinál | Visszaléphető |
|---|---|---|
| N (expand) | új oszlop vagy tábla; a kód mindkét helyre ír, és az újat olvassa; az adatátmásolás kötegelt, bérlőnkénti, folytatható sorfeladat (soha nem a migrációban) | N−1-re |
| N+1 | a kód a régi elembe sem ír | N-re |
| N+2 (contract) | a régi elem törlése az átváltás és a régi szín leállítása után | N+1-re |

- Átnevezés is így: új oszlop, kettős írás, átmásolás, olvasás az újból, majd a régi törlése. Közvetlen `RENAME` nincs.
- Expand-migrációk: `database/migrations/` (modulonként is). Contract-migrációk: külön `database/migrations/contract/` mappa, mindegyik kötelező `#[UnusedSince('X.Y.Z')]` jelöléssel (melyik verzió óta nem használja a kód).
- A telepítő (`ft:migrate`): expand fázisban, az átváltás előtt destruktív utasítás tilos; contract fázisban (a régi szín leállítása után) csak a contract mappa fut, és csak ha a telepített verzió a kiadási manifest kiadáslistája szerint legalább két kiadással későbbi az `UnusedSince`-nél (N → legalább N+2). A contract után a visszalépési határ N+1: N-re már nem lehet visszalépni, mert átnevezésnél az N kiadás még írja a régi elemet (döntve, 2026-11-28, a szigorúbb értelmezés).
- Közvetlenül a contract előtt mentés (0.13). A telepítő naplózza a visszalépési határt, és az ennél régebbire visszalépést megtagadja. Elbukó contract nem állítja meg a forgalmat: riasztás, a következő telepítés újrapróbálja.
- CI: (a) kiadáskor az új sémán lefut az előző kiadás image-ének füsttesztje és tesztkészlete (kompatibilitási próba); (b) destruktív utasítás csak a contract mappában, `UnusedSince` jelöléssel.
- Nagy táblák (eladás, tétel, készletmozgás): a DDL kifejezetten `ALGORITHM=INSTANT` vagy `INPLACE, LOCK=NONE` módot kér, hogy zárolás helyett hibát adjon. Karbantartási mód csak online nem végezhető változásnál (pl. elsődleges kulcs cseréje), a kiadás előre jelzi, és az állapotoldalon megjelenik.
- Az offline kassza a frissítés alatt is elad; a szinkron a frissítés után folytatódik (az API verziózott, `/api/v1`).
- Az 1.x frissítőjének biztonsági elvei (aláírás- és hash-ellenőrzés, semmit nem fogad el vakon, zár, állapotgép, előzmények) megmaradnak.

## 11. Technológia és Docker

| Elem | Terv |
|---|---|
| PHP | **8.5 a minimum, amelyen a rendszer fut** (döntve, 2026-11-27); 8.5 alatti verziót nem használunk, sem fejlesztésben, sem tesztben, sem a Docker image-ben. `php-fpm` vagy FrankenPHP (döntendő; FrankenPHP egyszerűbb image-et ad) |
| Keretrendszer | Laravel 13 |
| Adatbázis | **MariaDB** éles és teszt (döntve, 2026-11-27), SQLite csak gyors egységtesztekhez |
| Sor, cache, munkamenet | Redis, Laravel Horizon |
| Ütemező | `schedule:work` külön konténerben |
| Fájlok | S3-kompatibilis tár (döntve, 2026-11-27): **élesben szolgáltatott S3** (pl. Contabo Object Storage, Hetzner, Backblaze B2 vagy Cloudflare R2; a választás a 0.9-es mérésnél), saját objektumtár nem fut a VPS-en; **fejlesztésben és tesztben RustFS** (Apache 2.0). A MinIO kiesett: a hivatalos image megszűnt, a közösségi fork egy szereplőtől függ. Laravel S3-meghajtó: `league/flysystem-aws-s3-v3`. Képek WebP-re, Pepitához JPG |
| E-mail | Laravel Mail, fejlesztésben Mailpit |
| Frontend | Vite, Vue 3, Inertia; kassza: Vue 3 PWA, Workbox, Dexie (IndexedDB), TypeScript a szinkron rétegben |
| Tesztek | Pest vagy PHPUnit (Laravel 13 alapértelmezése szerint), Vitest a frontendhez, Playwright a kassza végponttól végpontig tesztjéhez |
| Minőség | Larastan/PHPStan, Pint, architektúra-teszt a modulhatárokra |
| Hibafigyelés | Sentry (vagy önhosztolt GlitchTip) |

`compose.yaml` szolgáltatások: `app`, `web` (Caddy vagy nginx), `worker`, `scheduler`, `mariadb`, `redis`, `rustfs`, `mailpit`, `vite` (fejlesztés); `test` profil a CI-hez.

## 12. Marketplace-összeköttetések (Channels)

### Webáruház-motorok (külön modulonként)

Döntés: a legnépszerűbb webáruház-motorokat támogatjuk, mindegyiket **külön modulban**: **WooCommerce**, **PrestaShop**, **Shopify**. A közös logika egy **Webshop** rétegben (a Channels mag része) van, a motor-modulok csak a motor API-ját illesztik. Egy bérlő több webshopot is köthet (csomag-korláttal).

Közös réteg (`Webshop`):
- Termék-párosítás SKU, EAN vagy a motor azonosítója alapján; első összekötéskor párosító varázsló (egyező, csak nálunk, csak a webshopban).
- Változatok (méret, szín) kezelése: a Catalog modul változat-modellje a motorok változat-modelljére képezve.
- Mezőnkénti igazságforrás, bérlőnként állítható (pl. ár és készlet nálunk, leírás és SEO a webshopban), ütközésnél időbélyeg és napló (`AGENTS.md` szinkron elvek).
- Készlet: belül eseményként (`StockChanged`) változik; a motorok többsége abszolút készletet fogad, ezért kiküldéskor a saját, eseményekből számolt aktuális értéket küldjük, a biztonsági tartalékkal; a webshopban közben keletkezett rendelés a rendelés-áthozatalnál mozgásként jön vissza, így nem írják felül egymást.
- Kategóriák, képek (WebP, a motor követelménye szerint), ár devizánként (a webshop devizája szerint, 13. pont).
- Rendelések: a közös rendelés-tárba, az 1.x jóváhagyásos folyamatával (jóváhagyás után eladás, készletcsökkenés, opcionálisan számla); idempotens a motor rendelésazonosítója alapján.
- Szinkron-monitor (az 1.x `woocommerce-sync.php` mintájára): sor, hibák, újrapróbálás, utolsó sikeres szinkron.

| Modul | Kapcsolódás | Változás-értesítés | Megjegyzés |
|---|---|---|---|
| **Channels.WooCommerce** | REST API (consumer key és secret), az 1.x tudása átvehető | webhookok aláírással | az 1.x `WooCommerceClient`, push-sor és webhook-feldolgozás a specifikáció |
| **Channels.PrestaShop** | Webservice API (API-kulcs) + **saját PrestaShop-modul** (döntve) | a saját modul a PrestaShop horgaira (termék mentése, törlése, készlet- és árváltozás, új rendelés) aláírt (HMAC) értesítést küld nekünk; a lényeg a **valós idejű termékszinkron**; kimaradt értesítésnél ütemezett egyeztető lekérdezés pótol | a modul a PrestaShop saját moduljaként telepíthető ZIP, külön tárban vagy a `Channels.PrestaShop` modul mellett, saját verzióval; a támogatott PrestaShop-verziókat (pl. 8.x, 9.x) kezdés előtt rögzíteni kell; később a PrestaShop Addons piactérre is feltehető |
| **Channels.Shopify** | Admin GraphQL API, OAuth-os alkalmazás (Shopify Partner fiók, alkalmazás-regisztráció) | webhookok (HMAC aláírással) | költség-alapú rate limit; készlet helyszínenként (Shopify location ↔ telephely); a nyilvános alkalmazásboltba kerüléshez Shopify-jóváhagyás kell, addig egyedi (custom) alkalmazás |

Csomag szerint: a webshop-modulok az Üzlet csomagtól érhetők el (mint az 1.x WooCommerce), a marketplace-ek a Marketplace kiegészítővel.

### Közös mag (`Channels`)
- Csatlakozó-felület képességekkel, nem minden csatlakozó tud mindent: `feed`, `pushProducts`, `pushPriceStock`, `pullOrders`, `ackOrder`, `updateOrderStatus`, `pullReturns`. A csatlakozó a `module.json`-ban deklarálja, mit támogat, a felület ehhez igazodik.
- **Ahol a platform csak feedet fogad, ott feedet adunk** (döntve): a csatlakozó ilyenkor csak `feed` képességű.
- Termék-hozzárendelés csatornánként: mely termékek mennek ki, csatorna-kategória (a platform kategóriafájához rendelve, bérlőnként), kötelező attribútumok, csatornaár (fix ár vagy felár az alapárhoz), csatorna-deviza (pl. eMAG Románia RON, Allegro Lengyelország PLN; átváltás a 13. pont szerint, kerekítési szabállyal).
- Készlet: biztonsági tartalék csatornánként (fix darab vagy százalék, `docs/ARCHITEKTURA.md`), a küszöb alatt 0 megy ki; a készletváltozás eseményként (`StockChanged`) indítja a frissítést, összevonva (debounce), hogy a platform rate limitje ne teljen be.
- Képek: WebP alapból, a csatornánkénti követelményt (formátum, méret, darabszám) a csatlakozó írja le, pl. Pepitához JPG.
- Beérkező rendelések: közös rendelés-tár és az 1.x-ben bevált jóváhagyásos folyamat (`webshop-order-confirm`/`reject` mintája); jóváhagyás után eladás, készletcsökkenés és opcionálisan számla.
- Megbízhatóság: sor, exponenciális újrapróbálás, 429 kezelése, idempotens rendelés-átvétel (platform-azonosító alapján), hibasor és csatorna-állapot a felületen, napló minden kimenő és bejövő hívásról (titkok nélkül).
- Csak a Marketplace csomagban érhető el; csatornaszám-korlát csomagonként.

### Feed-alapú csatlakozók
- Bérlőnként és csatornánként saját feed-URL titkos, visszavonható tokennel (`/feeds/{token}/arukereso.xml`), nincs benne belső azonosító.
- A feed előre generált fájl az objektumtárban (nem kérésenként épül), eseményre (`ProductUpdated`, `StockChanged`, árváltozás) összevonva és ütemezetten újraépül; a generálás időpontja és az érvényességi hibák (hiányzó EAN, kép, kategória) listája a felületen látszik.
- Formátumot a csatlakozó adja (XML vagy CSV a platform specifikációja szerint), a feed validálása a platform sémája ellen a tesztekben.

### Platformok (a pontos API-lehetőségeket kezdés előtt ellenőrizni kell)

| Platform | Várható mód | Megjegyzés |
|---|---|---|
| **eMAG** (HU, RO, BG) | API: ajánlatok (termék, ár, készlet), rendelések lekérése és nyugtázása, státusz | IP-engedélylista kell, ezért fix kimenő IP (már szempont a hostingnál); országonként külön fiók és deviza |
| **Allegro** | API: OAuth, ajánlatok, készlet, ár, rendelések eseménynaplóból | Allegro-fiók és alkalmazás-regisztráció kell; a magyar piaci jelenlétet és a támogatott országokat ellenőrizni kell |
| **Pepita** | feed (termék), képek JPG-ben | rendelés-API megléte ellenőrizendő; ha nincs, a rendelések kézzel vagy e-mailből kerülnek be |
| **Árukereső** | feed (árösszehasonlító termékfeed) | ár-összehasonlító, nem rendelésfogadó csatorna; a „Megbízható Bolt” (vásárlói értékelés) és az esetleges piactér-funkció API-ja külön ellenőrizendő, a vásárló adatainak átadása GDPR-hozzájáruláshoz kötött |
| **foodora** | partner (POS-integrációs) API: menü, elérhetőség, rendelések | partneri regisztráció és jóváhagyás kell; vendéglátós profil (allergének, nyitvatartás, menükategóriák), ezért a Catalog-ban a vendéglátós mezők külön bővítményként |

Sorrend: (1) Channels mag, Webshop réteg és WooCommerce (meglévő tudás), (2) Shopify, (3) PrestaShop, (4) Árukereső és Pepita feed (gyors, kevés kockázat), (5) eMAG, (6) Allegro, (7) foodora, ha van vendéglátós pilot ügyfél.

## 13. Országok, devizák, árfolyamok

### Ország
- Bérlőnként ország (székhely) és telephelyenként is (egy bérlőnek lehet más országban telephelye). Az ország adja: ÁFA-kulcsok, adószám-formátum, címformátum, alap időzóna, alapdeviza, elérhető számlázó modulok, jogi modulok (pl. NAV és nyugtaadat csak Magyarország).
- ÁFA-kulcsok országonként, érvényességi dátummal (`valid_from`), mert a kulcsok változnak; a bizonylat a rögzítéskori kulcsot tárolja.
- Nyelv és ország külön: egy magyar nyelvű felhasználó dolgozhat román bérlőnél.
- EU-s távértékesítés (webshop, marketplace más tagállamba): OSS-kötelezettség jelölése és riport (a kötelező részleteket a könyvelővel egyeztetni).

### Támogatott országok és készültségi szintek

Döntés: a 2.0.0-ban választható az EU 27 tagállama, az Egyesült Királyság és az USA. Fontos korlát: sok országban a **kassza (nyugta) kötelező fiskalizációhoz** vagy tanúsított pénztárszoftverhez kötött, a **számla** pedig egyre több helyen kötelező e-számlázáshoz. Ezt a rendszer nem tudja egy saját PDF-fel kiváltani, ezért országonként készültségi szintet tartunk nyilván (`country_capabilities`), és a felület csak azt engedi, ami az adott országban jogszerűen használható.

| Szint | Mit enged | Országok induláskor |
|---|---|---|
| **Teljes** | kassza, nyugta, számla (helyi számlázóval vagy adóhatósági bejelentéssel), készlet, csatornák | Magyarország |
| **Kereskedelmi** | készlet, termékek, beszerzés, webshop és marketplace csatornák, saját PDF-számla, riportok; a kasszát csak nem fiskális (belső) módban, vagy egyáltalán nem | a többi ország, amíg a helyi kassza- és számlázási modul el nem készül |
| **Tervezett** | országmodul fejlesztés alatt | a pilot igényei szerint |

Országonként vizsgálandó (kezdés előtt, jogi forrásból ellenőrizni; a lista a tudásom szerinti állapot, nem végleges):
- kassza-fiskalizáció vagy tanúsított pénztárszoftver: pl. Németország (TSE), Ausztria (RKSV aláírás), Olaszország, Portugália, Spanyolország (Verifactu, TicketBAI), Szlovákia (eKasa), Horvátország, Lengyelország, Görögország, Csehország, Belgium, Svédország, Szlovénia, Románia és mások;
- kötelező e-számlázás vagy valós idejű számlajelentés: pl. Olaszország (SDI), Lengyelország (KSeF), Görögország (myDATA), Spanyolország, Franciaország és Belgium (bevezetés alatt), Portugália, Románia (RO e-Factura);
- Egyesült Királyság: ÁFA (Making Tax Digital), kasszára nincs fiskális eszköz-előírás;
- USA: nincs ÁFA, államonként és településenként eltérő forgalmi adó (sales tax), az árak adó nélkül szerepelnek, az adó a nyugtán külön sor; adómotor (pl. Stripe Tax, Avalara) később.

Ennek következménye a modulrendszerre: a fiskalizáció és az e-számla **országmodulként** készül (`Fiscal.AT`, `Fiscal.DE`, `EInvoice.IT`, `EInvoice.PL` stb.), a POS és az Invoicing mag szerződésén keresztül, így egy ország bekapcsolása nem érinti a többit.

### Első országmodulok a magyar után (döntve, 2026-11-27): Románia, Szlovákia, Csehország, Lengyelország, Ausztria

A táblázat a tudásom szerinti állapotot írja le, **nem ellenőrzött jogi forrás**; kezdés előtt országonként hivatalos forrásból és helyi könyvelővel meg kell erősíteni (18. pont).

| Ország | Deviza | Kassza (nyugta) | Számla | Várható modul | Helyi csatornák |
|---|---|---|---|---|---|
| **Románia** | RON | fiskális pénztárgép (AMEF) kötelező, az ANAF-hoz kapcsolt hardver; szoftveres kassza önmagában nem elég, a fiskális nyomtató vezérlése kell | RO e-Factura kötelező (B2B és B2C), SAF-T | `Fiscal.RO` (fiskális nyomtató-illesztés a helyi segédprogramon át), `EInvoice.RO` | eMAG, Compari.ro (az Árukereső román testvéroldala, feed) |
| **Szlovákia** | EUR | eKasa: online pénztár (ORP) vagy virtuális pénztár (VRP), tanúsított, a pénzügyi igazgatósághoz valós időben küld | e-számla kötelezővé tétele tervezett | `Fiscal.SK` (eKasa) | Heureka.sk (feed), Allegro.sk |
| **Csehország** | CZK | az EET 2023-ban megszűnt; új elektronikus nyilvántartás bevezetése tervben, az aktuális állapotot ellenőrizni kell | e-számla nem kötelező (változhat) | induláskor valószínűleg csak országadat; `Fiscal.CZ`, ha az új EET bevezetésre kerül | Heureka.cz (feed), Allegro.cz |
| **Lengyelország** | PLN | pénztárgép (kasa fiskalna, online pénztár) kötelező; virtuális pénztár csak egyes ágazatokban | KSeF kötelező e-számla (bevezetés 2026-ban) | `Fiscal.PL` (fiskális nyomtató-illesztés), `EInvoice.PL` (KSeF) | Allegro, Ceneo (feed) |
| **Ausztria** | EUR | RKSV: regisztrációs pénztár aláíró egységgel (kártya vagy felhős aláírás), regisztráció a FinanzOnline-on, QR-kód a nyugtán, nyugtaadási kötelezettség | e-számla csak közbeszerzésnél kötelező | `Fiscal.AT` (RKSV, felhős aláírás-szolgáltatóval) | Geizhals, idealo (feed) |

Sorrend (döntve, 2026-11-27): (1) **Ausztria** (szoftveresen, felhős aláírással megoldható, euró), (2) **Csehország** (most a legkevesebb kötelezettség), (3) **Szlovákia** (eKasa), (4) **Lengyelország** (KSeF és fiskális nyomtató), (5) **Románia** (fiskális hardver és e-Factura), (6) **Egyesült Királyság**, (7) **USA**.

| Ország | Deviza | Kassza | Számla, adó | Várható modul |
|---|---|---|---|---|
| **Egyesült Királyság** | GBP | nincs fiskális eszköz-előírás | ÁFA (VAT) a nyugtán; az ÁFA-bevallás digitális (Making Tax Digital) a vállalkozás könyvelésének feladata, mi exportot adunk | `Country.UK`: ÁFA-kulcsok, címformátum (postcode), angol (brit) nyelvi változat |
| **USA** | USD | nincs fiskális eszköz-előírás | ÁFA nincs; államonként és településenként eltérő forgalmi adó (sales tax), az árak adó nélkül, az adó külön sorban; telephelyenkénti adókulcs, később adómotor (pl. Stripe Tax, Avalara) | `Country.US`: sales tax kezelés, állam és ZIP cím, dátum `MM/DD/YYYY`, Letter papírméret a riportokhoz, amerikai angol |

Az Egyesült Királyság és az USA technikailag egyszerűbb (nincs fiskalizáció), ezért később előrébb hozható, ha pilot ügyfél jön onnan. Amíg egy ország modulja nincs kész, ott a „Kereskedelmi” szint érvényes (készlet, csatornák, webshop, saját vagy helyi e-számla nélkül).

**Döntés: saját fiskalizációs modulok** készülnek (`Fiscal.AT`, `Fiscal.SK` stb.), a fiskaltrust csak összehasonlításként. Amit a fiskaltrustról nyilvánosan találtam (2026-11-27):
- Lefedett országok a saját oldaluk és dokumentációjuk szerint: Ausztria, Németország, Franciaország, Olaszország, Spanyolország, Portugália, Görögország, Belgium, Lengyelország. **Románia, Szlovákia és Csehország nem szerepel** a talált listákban, így az öt országunkból csak Ausztriát és Lengyelországot fedné.
- Ár: hivatalos árlistát nem találtam. Egy dátum nélküli, viszonteladóknak szóló anyag helyszínenkénti éves díjakat ír (javasolt nettó ár csomagonként 0, 74, 500, 900, 1 200 €/év, a „Premium” 500 €/helyszín/év, helyszínenként legfeljebb 25 kasszáig). Ez egy € 10.90-es havi csomaghoz képest (kb. 130 €/év) aránytalan, ezért a saját modul indokolt.
- Összehasonlításként egy másik szolgáltató (OpenFiskal) az osztrák RKSV-t és a német TSE-t kasszánként 14,99–19,99 $/hó díjért adja a Shopify-boltban.
- Következmény: a saját `Fiscal.AT` egy felhős aláírás-szolgáltatóval (pl. A-Trust vagy más, az RKSV-nek megfelelő tanúsítványkiadó) készül; az aláírás díját a szolgáltatónál ellenőrizni kell, és a csomagárba vagy kiegészítőbe be kell építeni.

Források: [fiskaltrust országok (docs)](https://docs.fiskaltrust.eu/docs/posdealers/business-basics/countries), [fiskaltrust Lengyelország (docs)](https://docs.fiskaltrust.eu/docs/poscreators/middleware-doc/poland), [fiskaltrust PosCreator](https://fiskaltrust.eu/en-at/partner/commercial/poscreator/), [fiskaltrust árak (viszonteladói anyag)](https://query.prod.cms.rt.microsoft.com/cms/api/am/binary/RW1pEN3), [OpenFiskal (Shopify App Store)](https://apps.shopify.com/openfiskal).

A fiskális nyomtatót igénylő országokban (Románia, Lengyelország) a felhőből a bolti nyomtató nem érhető el; itt a `docs/ARCHITEKTURA.md` „helyi segédprogram” változata kell (tokennel kapcsolódó kis program a boltban), a böngészős nyomtatás nem elég.

Ország-törzsadat minden támogatott országra induláskor: ÁFA-kulcsok (érvényességgel; USA-ban sales tax helyett kézi kulcs a telephelyhez), adóazonosító-formátum (EU-ban VIES), címformátum (USA: állam és ZIP; UK: postcode), alapdeviza, alapnyelv, dátum- és számformátum, időzóna(k).

Devizák induláskor: HUF, EUR, USD, GBP, valamint az EU nem euróövezeti devizái (CZK, PLN, RON, SEK, DKK; a bolgár levát az euró bevezetése után már nem kell kezelni, ezt ellenőrizni kell).

Nyelvek: induláskor angol és magyar; az első öt országmodulhoz igazodva ezután német (Ausztria), cseh, szlovák, lengyel és román, mindig az adott országmodullal együtt kiadva.

### Deviza és pénzösszegek
- Minden összeg egész számként, a deviza legkisebb egységében, ISO 4217 kóddal (`brick/money` vagy saját `Money` érték-objektum). Lebegőpontos szám (az 1.x-ben `REAL`) nem marad, az átvitelnél konvertálni kell.
- Bérlőnként alapdeviza (a riportok ebben összesítenek); árak devizánként megadhatók (árlista), vagy az alapárból árfolyammal és kerekítési szabállyal (pl. 0,90-re, 5 Ft-ra, készpénz-kerekítés) számolva.
- Minden devizás bizonylat (eladás, beszerzés, számla, marketplace-rendelés) tárolja a használt árfolyamot, forrását és dátumát, így a riport utólag sem változik.
- Kassza: idegen deviza készpénzes elfogadása (pl. euró egy magyar boltban) a bérlő által megadott kasszaárfolyamon vagy az MNB-árfolyam ± bérlői felárral; a visszajáró alapdevizában; a napi zárás devizánként is bont.
- A felületen a devizaváltó csak megjelenítést vált (riportok más devizában, tájékoztató jelleggel), a könyvelt értékek nem változnak.

### Árfolyamok
- **MNB** hivatalos árfolyam (SOAP webszolgáltatás: aktuális és dátum szerinti árfolyamok, devizalista, egység, pl. JPY 100 egységre). Ütemezett lekérés munkanapokon, amíg a napi árfolyam meg nem jelenik; ünnepnapon és hétvégén az utolsó közzétett árfolyam érvényes. A pontos közzétételi időt és a szolgáltatás címét kezdés előtt ellenőrizni kell.
- Nem forint alapdevizájú bérlőnél keresztárfolyam forinton át, vagy második forrásként az EKB referenciaárfolyam (euró alapú). A forrás bérlőnként választható, alapból: magyar bérlő MNB, többi EKB.
- Tárolás: `exchange_rates` (forrás, dátum, deviza, egység, árfolyam, lekérés ideje); platform-szintű, nem bérlői adat.
- Ha a lekérés elmarad, az admin rendszerállapot jelez; devizás számla nem megy ki elavult árfolyammal szó nélkül (figyelmeztetés, kézi megerősítés).
- A NAV számlán az árfolyam a teljesítés napjára vonatkozó MNB-árfolyam (vagy más, a törvény szerint választható árfolyam, a bérlő beállítása szerint, könyvelővel egyeztetve).

## 14. Méretezés (első cél: kb. 500 bérlő)

- Induló felállás egy VPS-en: alkalmazás, worker, ütemező, MariaDB, Redis konténerekben; a képek és a feedek objektumtárban, CDN mögött. A Docker felépítés miatt a MariaDB és a Redis később külön gépre költöztethető kódváltozás nélkül.
- Sorok típusonként (`default`, `invoicing`, `channels`, `feeds`, `ai`, `mail`) és **bérlőnkénti méltányos ütemezéssel** (bérlőnkénti rate limit és párhuzamossági korlát), hogy egy bérlő nagy marketplace-szinkronja ne akassza meg a többiek számlázását.
- Minden bérlői index `(tenant_id, ...)` kezdetű; a nagy táblák (eladás, tétel, készletmozgás, napló) dátum szerinti archiválási terve a 2.x-ben.
- Terheléses teszt a pilot előtt: 500 bérlő szintetikus adattal, csúcsidei kassza-forgalom, egyidejű feed-generálás és marketplace-szinkron; a cél-válaszidőket a 0. szakaszban rögzíteni.
- Mentés: napi teljes (Mariabackup) és folyamatos binlog-alapú adatbázis-mentés külső helyre, titkosítva (age), havi visszaállítási próba. **Cél: RPO ≤ 5 perc, RTO ≤ 30 perc** (döntve, 2026-11-28; a 0.13 mérése alapján becsült, a valódi VPS-en igazolni kell; `docs/backup.md`).

## 15. Adatátvitel az 1.x-ből

- Parancs: `php artisan fountaintrade:import-v1 --source=<sqlite|mysql dsn> --tenant=<id>`; egy 1.x telepítés = egy bérlő.
- Sorrend: telephelyek, termékek és ártörténet, készlet, beszállítók, vásárlók és pontok, kuponok és ajándékutalványok, eladások és visszárúk, zárások, számlák és számlaszám-sorozatok, beérkezett számlák, audit.
- Kötelező megőrizni: számlaszám-sorozatok folytonossága, `modificationIndex`, NAV azonosítók, nyugta titkos tokenek (a kinyomtatott QR-kódok működjenek), pontegyenlegek.
- Ellenőrző riport: darabszámok, összegek (napi forgalom, készletérték, ÁFA-bontás) az 1.x és a 2.0 között.
- Pénzösszegek: az 1.x `REAL` értékei egész számra (fillér) konvertálva, deviza-kóddal; eltérés esetén a riport jelzi.
- Titkok átvitele nem automatikus: a bérlő újra megadja (vagy titkosított átadással).

## 16. Ütemterv

| Szakasz | Tartalom | Kimenet |
|---|---|---|
| 0. Előkészítés | projekt-skillek alapkészlete és modul-`AGENTS.md` sablon (20. pont), Laravel Boost, CODEOWNERS, merge queue, új tár, a 17. pont nyitott döntései, CI (Actions blokk feloldása vagy self-hosted runner), Docker környezet, kódolási szabályok, cél-válaszidők | üres, futó Laravel 13 váz CI-vel |
| 1. Core | modulbetöltő, névnapok a dashboardon, bérlő, felhasználó, szerepkör, belépés utáni bérlőválasztás, regisztráció a 6. pont szerint (országgal), fordítás (en, hu), Money, ország- és ÁFA-törzs, Entitlements, audit, értesítés | regisztrálható, többnyelvű, több felhasználós üres rendszer |
| 2. Website és Admin alap | nyilvános marketing oldalak (hu, en), rendszergazdai felület: bérlők, csomagok, modulok, rendszerállapot | kezelhető platform, bemutatkozó oldal |
| 3. Catalog, Inventory, Import | termékek és termék-típus (alapanyag, félkész, készáru), vonalkód, címke, telephely, készletmozgás, leltár, import (termék, ügyfél, beszállító), termék-részletező | termékkezelés kész |
| 4. ExchangeRates, POS, CashManagement, Customers, Loyalty, Discounts (kedvezménykezelés, utalvány sorrend), kézi tétel | MNB- és EKB-árfolyam, kassza online (devizás készpénz is), nyugta, visszárú, zárás, pénztárgép, vásárlók, pont, kupon, utalvány | eladás online |
| 5. Invoicing | mag (egy aktív szolgáltató bérlőnként, devizás számla), Számlázz.hu, NAV, Billingo, beérkezett számlák, bizonytalan állapot kezelése; ReceiptData előkészítése | számlázás |
| 6. Kassza offline | PWA, offline sor, eszközönkénti nyugtaszám, 12 órás korlát, ütközés-szabályok (`docs/ARCHITEKTURA.md`) | éles bolti használat |
| 7. Frissítő és üzemeltetés | image-kiadás, frissítő ügynök, egy kattintásos frissítés, mentés és visszaállítási próba, monitorozás, terheléses teszt 500 bérlőre | VPS-re telepíthető |
| 8. Purchasing, Reports, Backup | beszerzés és javaslat, riportok (alapdevizában, devizánkénti bontással), bérlői export | funkcióparitás az 1.6.0-val (AI nélkül) |
| 8a. Manufacturing | `Manufacturing` modul: termék-típusok használata, BOM, gyártási megrendelés, összeszerelés, komponens-készlet, utánrendelés; a Purchasing-gal együtt | gyártás és összeszerelés 2.0.0-ban |
| 9. Channels mag, Webshop réteg, WooCommerce, AI | csatlakozó-felület, rendelés-tár, közös webáruház-réteg, WooCommerce kétirányú szinkron, AI modul | teljes paritás |
| 9a. Shopify, PrestaShop | `Channels.Shopify` (egyedi alkalmazásként, majd App Store), `Channels.PrestaShop` (Webservice API és saját PrestaShop-modul a valós idejű termékszinkronhoz) | három webáruház-motor |
| 10. Billing alap, adatátvitel, pilot | csomagok, Entitlements a csomagból, kuponok, Barát kódok (a pilot ügyfelek kóddal, fizetés nélkül), `import-v1`, pilot ügyfelek átállítása | 2.0.0 kiadás |
| 11. Feed-csatornák | Árukereső és Pepita feed | Marketplace csomag első része |
| 12. API-csatornák | eMAG, Allegro, majd foodora (vendéglátós pilot ügyfél esetén) | teljes Marketplace csomag |
| 13. Billing fizetés | Stripe és PayPal előfizetés, próbaidő, csomagváltás, türelmi idő, saját számlázás az ügyfelek felé, adózás a könyvelő döntése szerint | fizető ügyfelek |
| 6a. Akciók, árlisták, FEFO, mérleg | időzített és szezonális ár, időablak, vásárlócsoportonkénti árlista (B2B), lejárati idő, tétel- és sorozatszám, mérleg-integráció | akciós és súlyra mért áru a kasszán |
| 7a. Adatvédelmi alapok | adatfeldolgozói szerződés sablon, sütikezelés, hozzájárulás-nyilvántartás, adatmegőrzési szabályok (EU, UK és USA-beli bérlőknek is) | jogszerű éles használat |
| 8a. Vásárlói értesítések | e-mail és SMS sablonok, készletérkezési értesítő (várólista), születésnapi és visszahívó üzenetek | a törzsvásárlói rendszer kiegészítése |
| 9b. Szállítás (2.1 után) | `Shipping` modul: csomagpont- és futárcsatlakozók, címkenyomtatás, követés (Packeta, GLS, Foxpost, Magyar Posta) | 2.1 utáni kiadás |
| 14a. Kiegészítő funkciók | a 19. pont ütemezése szerint (Shoprenter, UNAS, bankkártya-terminál, nyilvános API, NTAK) | 2.1 és tovább |
| 15. Országmodulok | Ausztria, Csehország, Szlovákia, Lengyelország, Románia, Egyesült Királyság, USA (ebben a sorrendben): fiskalizáció, e-számla, sales tax, nyelv, helyi feed-csatornák (Heureka, Ceneo, Compari.ro, Geizhals, idealo) | „Teljes” szint hét országban |
| 14. Nyugtaadat | ReceiptData beküldés (export, majd M2M) | jogi megfelelés a kasszára |

Minden szakasz végén futó, kipróbálható állapot és bejegyzés az átadási naplóba. Egy feladat egy modul és egy ág.

## 17. Nyitott döntések

Eldöntve 2026-11-27: az import mintafájlokat a tulajdonos szerzi be; korai ügyfél árgarancia 12 hónap; ajánlói jutalom 1 hónap mindkét félnek; terminál: SumUp és Stripe Terminal, a hazai bankok figyelése; termékimport a népszerű magyar számlázókkal kompatibilis (Axel Pro, JutaSoft mellé); 14 napos próbaidő bankkártya nélkül marad; saját PrestaShop-modul a valós idejű termékszinkronhoz; a 19. pont összes ötlete bekerül; országmodulok sorrendje Ausztria, Csehország, Szlovákia, Lengyelország, Románia, Egyesült Királyság, USA; saját fiskalizációs modulok (a fiskaltrust csak összehasonlítás); nyilvános ingyenes szint nincs, a Barát csomag csak speciális URL-ről, adminból kikapcsolható (a meglévők megtartják); AI felár + 1 000 Ft / + € 3; a Start ár induló marketing ár, ÁFA a cégalapítás után; webáruház-motorok: WooCommerce, PrestaShop, Shopify, külön modulokban; a Marketplace és az AI bejelölhető kiegészítő a csomagválasztón, a Marketplace felára + 1 000 Ft / + € 3; euróárak `.90` végződéssel; új tár; nyugtaadat az 1.x-ben nem, a 2.0-ban előkészítve; bérlő belépés után, marketing oldalak nyilvánosan, a 2.0 részeként; bérlőnként egy számlázó, bővíthetően; országok: EU 27, Egyesült Királyság, USA; több deviza, MNB-árfolyam; marketplace-ek feeddel, ahol csak az van; fizetés Stripe és PayPal; csomagok, kupon és Barát csomag az 5. pont szerint (az árak javaslatok).

Nyitott, javaslat jóváhagyásra vár (a 25. pont részletezi):
1. **Csomagárak és korlátok:** a számok javaslatok, a felhasználói visszajelzés után véglegesítendők.
2. **Külföldi bérlő számlája:** feltételezés: ahol nincs e-számla vagy fiskalizáció, a saját PDF elég. Könyvelővel megerősítendő.
3. **Előfizetés adózása külföldre** (OSS, UK, USA): könyvelő; Stripe Tax vagy merchant of record.
4. **Osztrák aláírás-szolgáltató** a `Fiscal.AT`-hoz: a 2.x-es országmodul szakaszában dől el, nem a 0–2. szakaszban.
5. **Modulbetöltő:** saját, vékony `ModuleManager` (javaslat: 25. pont, 5. tétel).
6. **Jogosultság-csomag:** `spatie/laravel-permission`, csapat-módban (javaslat: 25. pont, 6. tétel).
7. **Futtató:** php-fpm és nginx; FrankenPHP csak mérés után (javaslat: 25. pont, 7. tétel).
8. **NAV-adószám lekérdezés:** platform technikai felhasználóval, GDPR-megfelelő tárolással (javaslat: 25. pont, 8. tétel).
9. **Hosting:** Contabo VPS. **Éles: 6 vCPU / 12 GB, alkalmazás és MariaDB egy gépen; belső pilot és staging: 4 vCPU / 8 GB** (döntve, 2026-11-28, a 0.9-es mérés alapján, `docs/load-test.md`). A mérés a B16-on korlátozott konténerekkel készült becslés, a valódi VPS-en meg kell ismételni. Külön adatbázisgép akkor, ha a valós csúcsban a CPU tartósan 60–70% fölött van és ennek legalább fele a MariaDB-é, vagy a buffer pool találati aránya 99% alá esik.
10. **CI:** self-hosted runner a VPS-en, izolált konténerben (javaslat: 25. pont, 10. tétel).
11. **AI modul:** 2.1 (javaslat: 25. pont, 11. tétel).
12. **Árfolyam a NAV-számlán:** MNB a teljesítés napján (javaslat: 25. pont, 12. tétel), könyvelővel megerősítendő.

## 18. Ellenőrizendő a kezdés előtt (nem feltételezhető)

- Laravel 13 aktuális verziója és PHP 8.5 támogatása, valamint a választott csomagok (Inertia, Fortify, Sanctum, Horizon, Pennant, spatie/permission, laravel-vue-i18n, brick/money) kompatibilitása.
- Billingo API v3 dokumentáció (hitelesítés, dokumentumtömb, sztornó, PDF, devizás számla).
- Számlázz.hu Számla Agent aktuális XML sémája (az 1.x-ben működő változat az alap).
- NAV Online Számla 3.0 és a nyugtaadat-szolgáltatás M2M specifikációja (hivatalos eNyugta oldal, NAV GitHub).
- MNB árfolyam-webszolgáltatás címe, műveletei és a napi közzététel időpontja; EKB referenciaárfolyam-forrás.
- eMAG Marketplace API (hitelesítés, IP-engedélylista, országok), Allegro REST API és magyar elérhetőség, Pepita feed-specifikáció és rendelés-API léte, Árukereső feed-specifikáció és a Megbízható Bolt / piactér API, foodora partner-API hozzáférés feltételei.
- A GHCR és a cosign használata privát tárral a VPS-en (hozzáférési token tárolása titokként).
- Laravel Cashier (Stripe) és a PHP 8.5 / Laravel 13 kompatibilitás; Stripe kupon- és promóciós kód-kezelés; PayPal Subscriptions API kedvezmény-lehetőségei.
- Országonként a kassza-fiskalizációs és e-számlázási kötelezettség aktuális állapota (EU 27, UK, USA), mielőtt egy ország a „Kereskedelmi” szintnél többet kap; elsőként Románia (AMEF, e-Factura), Szlovákia (eKasa), Csehország (új EET), Lengyelország (kasa fiskalna, KSeF), Ausztria (RKSV).
- Fiskalizációs köztes szolgáltatás (pl. fiskaltrust) országlefedettsége, API-ja és díja.
- Heureka, Ceneo, Compari.ro, Geizhals és idealo feed-specifikációja.
- A 20. pontban talált skillek tartalma, licence, karbantartottsága (egyenként megnyitva); a T3 Code melyik skill-mappát (`.claude/skills`, `.agents/skills`, `.codex/skills`) olvassa Claude és Codex szolgáltatónál.
- Laravel Boost aktuális telepítése és skill-kezelése a Laravel 13-mal; a közösségi skillek (laravel-specialist, laravel-tdd) tartalma, licence és frissessége; a Codex skill-támogatása.
- Az importhoz: valódi exportfájl minden célprogramból (Számlázz.hu, Billingo, Kulcs-Soft, Novitax, eKalmár, Infocentrum, InnVoice, Native Számlázó), és hogy a Számlázz.hu és a Billingo API-ja adja-e a terméktörzset.
- SumUp és Stripe Terminal: felhőből vezérelhető terminálok, országos elérhetőség kereskedőként.
- Shoprenter és UNAS API-hozzáférés feltételei, Google Merchant és Meta katalógus feed-specifikáció, NTAK-specifikáció és tanúsítás, a kiválasztott bankkártya-terminál SDK-ja.
- Shopify Admin GraphQL API (rate limit, készlet helyszínenként, webhookok, alkalmazás-jóváhagyás), PrestaShop Webservice API a támogatott verziókban, WooCommerce REST API aktuális verziója.
- fiskaltrust hivatalos árlistája és országlefedettsége (a talált ár viszonteladói anyagból származik); osztrák RKSV aláírás-szolgáltatók díjai.
- A versenytársak árai a szolgáltatók saját oldalán (az 5. pont táblázata részben összesítő oldalakból származik).
- Az előfizetési díj adózása külföldi ügyfélnél (könyvelő).

## 19. Kiegészítő funkciók (döntve, 2026-11-27: mind bekerül)

Mindegyik külön modul vagy egy meglévő modul jól elkülönülő része, hogy önállóan fejleszthető és kapcsolható legyen.

### Ügyfélszerzés (Billing, Core, Import)

| Funkció | Modul | Lényeg |
|---|---|---|
| **Korai ügyfél árgarancia** | Billing | az induló marketing áron előfizetők az áremelés után is megtartják az árat **12 hónapig** (döntve); árlista-verzióként kezelve, a bérlőnél látszik, meddig érvényes |
| **Ajánlói program** | Billing (`Referrals`) | egyedi ajánlói link bérlőnként; ha az ajánlott ügyfél fizetőssé válik, mindkét fél **1 hónap** kedvezményt kap (döntve); a kuponrendszerre épül, visszaélés ellen azonos adószámra nem jár |
| **Ingyenes könyvelői hozzáférés** | Core (`Accountant` szerepkör) | a könyvelő egy belépéssel több bérlőt lát (bérlőnként a tulajdonos hívja meg), csak olvasás és export (számlák, napi zárások, ÁFA-összesítő); a könyvelőnek nem kell előfizetés; könyvelő-irodák ajánlói csatornaként is |
| **Importprofilok versenytársakból** | Import | kész profilok a gyakori magyar és nemzetközi programok exportjához, mezőpárosítással és próbaimporttal; az első ügyfeleknek átállási segítség; részletesen lent („Termékadat-import”) |

### Csatornák (Channels)

| Funkció | Modul | Lényeg |
|---|---|---|
| **Shoprenter** | `Channels.Shoprenter` | Shoprenter API, termék, készlet, ár, rendelés; a Webshop rétegre épül; az API-hozzáférés feltételeit ellenőrizni kell |
| **UNAS** | `Channels.Unas` | UNAS API, termék, készlet, ár, rendelés; a Webshop rétegre épül; az API-hozzáférés (UNAS-csomagtól függhet) ellenőrizendő |
| **Google Merchant Center** | `Channels.GoogleMerchant` | termékfeed (és később a Merchant API), a feed-rétegre épül; helyi készlet (local inventory) a bolti termékekhez |
| **Facebook/Instagram katalógus** | `Channels.MetaCatalog` | termékfeed a Meta Commerce Managerhez, a feed-rétegre épül |

A Shoprenter és az UNAS a webshop-motorokkal azonos csomagszabályt kap (Üzlet csomagtól); a Google és a Meta feed a Marketplace kiegészítő része.

### Kassza és bolt (POS-bővítmények)

| Funkció | Modul | Lényeg |
|---|---|---|
| **Bankkártya-terminál** | `Payments.Terminal` mag + `Payments.SumUp`, `Payments.StripeTerminal` | az összeg a kasszából a terminálra megy, a sikeres fizetés visszaigazolása lezárja az eladást; **induló szolgáltatók: SumUp és Stripe Terminal** (döntve); a hazai bankok terminálja figyelendő (lent); offline módban a terminál nélküli kézi rögzítés marad |
| **Vevőkijelző** | `POS.CustomerDisplay` | második képernyő vagy tablet a böngészőben, párosítva a kasszával: tételek, végösszeg, kedvezmény, QR a digitális nyugtához |
| **Digitális nyugta** | POS | QR-kód vagy e-mail papír helyett (az 1.x titkos nyugta-token mintájára) |
| **Kasszacsilingelés eladáskor** | POS | a sikeres eladás hangot ad (kasszacsengő). A Beállítások → Kassza menüpontban be- és kikapcsolható, bérlői szinten, alapból kikapcsolva. A hang a PWA-ban van tárolva, így offline is szól. Beállításkulcs: `pos.sale_sound.enabled`. Eredete: jövőbeli megrendelő kérése (2026-11-27). |
| **Mobil leltár kamerával** | `Inventory.MobileCount` | a PWA a telefon kamerájával olvassa a vonalkódot, darabszám, offline is, szinkron után a leltárba kerül |
| **NTAK adatszolgáltatás** | `Hospitality.NTAK` | magyar vendéglátós bérlőknek kötelező adatszolgáltatás; vendéglátós profillal (asztalok, rendelés, foodora) együtt; a hivatalos NTAK-specifikációt és a tanúsítási folyamatot kezdés előtt ellenőrizni kell |

### Üzemeltetés és bizalom

| Funkció | Modul | Lényeg |
|---|---|---|
| **Nyilvános állapotoldal** | Admin + Website | szolgáltatásonkénti állapot (ügyfélfelület, kassza-szinkron, számlázók, csatornák), incidensek és karbantartás előre jelezve; a HealthMonitor adataiból, de a fő rendszertől független helyen is elérhető (ha az leáll, az oldal akkor is látszik) |
| **Bármikori teljes adatexport** | Backup | a tulajdonos egy kattintással letölti minden adatát (CSV és JSON, képekkel ZIP-ben), sorfeladatként, e-mail értesítéssel; GDPR-hordozhatóság is |
| **Nyilvános API és webhookok** | `Api` | `/api/v1` OpenAPI-leírással, bérlői API-tokenek jogosultsági körrel, rate limit, kimenő webhookok aláírással (`SaleCompleted`, `StockChanged`, `OrderReceived`); a Prémium csomagban |
| **Demo bolt** | Website + Core | a marketing oldalról regisztráció nélkül kipróbálható mintabolt (termékek, eladások, riportok); minden látogató saját, rövid életű bérlőt kap, vagy egy közös, naponta visszaálló bérlőt; külső kapcsolatok (számlázó, csatornák, e-mail) letiltva |

### Ügyfél- és beszállító-import (Import modul, döntve)

A termékimport mintájára: ügyféllista (név, cím, adószám, e-mail, telefon, pont, összes költés) és beszállító-törzs importálható CSV, XLS és XLSX fájlból, ugyanazzal az előnézettel, hibalistával és próbaimporttal. Egyeztetés: ügyfélnél e-mail vagy adószám, beszállítónál adószám vagy név. Ha a forrásprogram ügyfélexportja a magyar számlázókból (pl. Számlázz.hu, Billingo) jön, a mintafájl a tulajdonostól érkezik, mint a termékeknél.

### Termékadat-import a magyar számlázó- és ügyviteli programokból (Import modul)

Cél (döntve, 2026-11-27): a termékadat-import a legnépszerűbb magyar számlázó- és ügyviteli programokkal legyen kompatibilis. Az 1.x ma két profilt ismer (`src/ImportProfiles.php`): **Axel Pro** és **JutaSoft**; ezek a 2.0-ba változatlan viselkedéssel átkerülnek (a JutaSoft regressziós mintafájllal együtt).

Felépítés:
- A profil **adat, nem kód**: modulonként `profiles/*.json` (forrásprogram neve, verziója, várt oszlopnevek és változataik, mezőpárosítás, számformátum, karakterkódolás, ÁFA-kezelés: nettó, bruttó vagy kulcs). Új program támogatása egy profilfájl és egy mintafájl-teszt; a rendszergazda a felületen is feltölthet profilt.
- **Automatikus felismerés**: a fejléc alapján a rendszer javasolja a profilt; ha egyik sem illik, kézi oszloppárosítás, amit a bérlő saját profilként elmenthet.
- Bemenet: CSV, XLS, XLSX; kódolás felismerése (UTF-8, UTF-8 BOM, Windows-1250, ISO-8859-2), tizedesvessző és ezres elválasztó, Ft-jel, ÁFA-kulcs az árarányból (az 1.x `SpreadsheetNumber`, `ProductRowNormalizer` szabályai a specifikáció).
- Mezők: név, cikkszám, vonalkód (több is), csoport, márka, mértékegység, ÁFA-kulcs, nettó és bruttó eladási ár, beszerzési ár, készlet telephelyenként, minimum készlet, beszállító, leírás, kép URL.
- Folyamat: előnézet (új, frissül, hibás sorok, duplikált vonalkód, hiányzó oszlop), soronkénti hibalista letölthető fájlként, próbaimport, végleges import sorfeladatként; egyeztetés vonalkód, majd cikkszám alapján; a készlet induló leltárként kerül be (mozgásként, nem felülírásként).
- Ahol a program API-t ad (pl. Billingo, Számlázz.hu, ha a termék- vagy tételtörzs lekérhető), ott fájl helyett közvetlen áthozatal is, a bérlő kulcsával; ezt programonként ellenőrizni kell.

Célprogramok (a sorrend és a lista a pilot ügyfelektől kapott valódi exportfájlok alapján véglegesítendő; **mindegyikhez valódi mintafájl kell**, enélkül a profil nem készíthető el megbízhatóan; **a mintafájlokat a tulajdonos (Zsolt) szerzi be**, döntve 2026-11-27; a fejlesztés a beérkezett fájlok sorrendjében halad, és a fájlok személyes adat nélkül, anonimizálva kerülnek a tesztek közé):

| Program | Állapot | Megjegyzés |
|---|---|---|
| Axel Pro | 1.x-ben megvan | átvétel |
| JutaSoft | 1.x-ben megvan | átvétel, regressziós mintafájllal |
| Számlázz.hu | új | a legnagyobb magyar online számlázó (több százezer vállalkozás); termék- és tételexport, esetleg API |
| Billingo | új | online számlázó; termékexport vagy API |
| Kulcs-Soft (Kulcs-Számla, Kulcs-Ügyvitel, Kulcs-Bolt) | új | elterjedt asztali ügyviteli és számlázó család |
| Novitax | új | ügyviteli és számlázó program |
| eKalmár, Infocentrum Számlázó | új | egy magyar hírportál a legnépszerűbb számlázók között említi |
| InnVoice, Native Számlázó | új | készletkezeléssel is rendelkező számlázók |

Források a listához: [HVG: Hogyan válasszunk számlázó programot?](https://hvg.hu/tudomany/Hogyan_valasszunk_szamlazo_programot_ACMIBU), [Számlázz.hu](https://szamlazz.hu/packages-and-prices), [InnVoice (App Store)](https://apps.apple.com/hu/app/innvoice-%C3%BCgyvitel/id1529861375?l=hu), [Native Számlázó (App Store)](https://apps.apple.com/hu/app/native-sz%C3%A1ml%C3%A1z%C3%B3/id1596075494). A népszerűségi sorrendről nem találtam friss, független felmérést.

A külföldi országmodulokhoz ugyanez a minta: országonként a helyi számlázók exportprofiljai (pl. SmartBill Romániában), az adott országmodullal együtt.

### Termék-részletező (Catalog + Inventory, döntve)

Egy termék egy oldalon: aktuális készlet telephelyenként, készletmozgások, ártörténet, akciók és árlisták (Pricing), beszállítók és beszerzési árak, eladási statisztika, FEFO-tételek lejárattal és sorozatszámmal, csatornánkénti állapot (webshop, marketplace), és a kapcsolódó vevői értesítések (készletérkezési várólista). Ez az 1.x „Termék mini-dashboard” („Áttekintés” fül) funkciójának 2.0-s megfelelője.

### Bizonytalan számla kezelése (Invoicing, döntve)

Ha a számlázóhoz vagy a NAV-hoz küldés állapota bizonytalan (nem tudjuk, hogy a szolgáltató megkapta-e, vagy elutasította-e, pl. időtúllépés), a számla **„bizonytalan” állapotot** kap, és nem küldhető újra ellenőrzés nélkül (duplikált számla elkerülése). A rendszer lekérdezi a szolgáltatótól a tényleges állapotot; ha nem dönthető el automatikusan, a tulajdonos vagy a könyvelő a felületen dönt (megerősítés vagy újraküldés), az 1.x `szamlazz-invoice-resolve-uncertain` és `szamlazz-operation-retry` mintájára. Minden döntés naplózott. A bizonytalan állapot a riportban és a napi zárás ellenőrzésében is látszik.

### Kézi tétel eladáskor (POS, döntve)

A kasszán, a vonalkód nélküli vagy nem törzsadatos tétel (pl. szolgáltatás, egyedi termék) kézzel felvehető: név, ÁFA-kulcs, nettó vagy bruttó ár, mennyiség. A kézi tétel nem módosítja a készletet, és riportban külön csoportban szerepel. Jogosultsághoz kötött (vezetői jóváhagyás, ha a bérlő így állítja be), és naplózott.

### Bankkártya-terminál: indulás és figyelés

Indulás (döntve): **SumUp** és **Stripe Terminal**, egy közös `Payments.Terminal` felület mögött (fizetés indítása összeggel, állapot, megszakítás, visszatérítés, napi egyeztetés a napi záráshoz). Kezdés előtt ellenőrizni kell: melyik terminál- és olvasótípus vezérelhető felhőből (böngészős kasszából, helyi segédprogram nélkül), és mindkét szolgáltató elérhető-e kereskedőként a célországokban (Magyarország, Ausztria, Csehország, Szlovákia, Lengyelország, Románia, Egyesült Királyság, USA).

Hazai bankok: csak figyeljük, melyikkel lehet felhős kasszát összekötni. Negyedévente újranézendő; ha valamelyik nyilvános vagy partneri integrációt ad, új `Payments.*` almodul lehet.

| Szolgáltató | Mit találtam (2026-11-27) | Állapot |
|---|---|---|
| OTP Bank | kínál kasszához csatlakoztatható terminált (a végösszeget a kassza küldi), és dokkolós hordozható típust; nyilvános fejlesztői leírást nem találtam | figyelendő, partneri megkeresés |
| Worldline (Magyarország) | pénztárgéphez integrált terminálokat kínál, az integrációhoz kapcsolatfelvételt kér | figyelendő, partneri megkeresés |
| UniCredit | nyilvános fejlesztői leírás csak a webes fizetéshez (vPOS), kassza-terminálhoz nem | figyelendő |
| Raiffeisen | kártyaelfogadási tájékoztató van, integrációs leírást nem találtam | figyelendő |
| K&H, MBH, CIB, Erste | nem találtam információt | figyelendő |

Források: [OTP: POS-terminál](https://www.otpbank.hu/portal/hu/kartyaelfogadas/pos-uj), [Worldline: pénztárgéphez csatlakoztatott terminálok](https://worldline.com/hu-hu/home/main-navigation/solutions/merchants/products/terminals/integrated-payment-terminals), [UniCredit vPOS fejlesztői segédlet](https://unicreditbank.hu/content/dam/cee2020-pws-hu/Vallalatok/Cash_management/2023/202303/Fejleszt%C5%91i%20seg%C3%A9dlet%20vPOS_hu.pdf), [Raiffeisen kártyaelfogadás](https://fizetesimegoldasok.raiffeisen.hu/kartyaelfogadas.pdf).

### Hely az ütemtervben
- Könyvelői hozzáférés és demo bolt: a Core és a Website szakaszban (1–2.), mert a marketinghez és a pilothoz kell.
- Importprofilok: a 3. szakaszban (Import).
- Digitális nyugta, vevőkijelző, mobil leltár: a 4. és 6. szakaszban (POS, offline kassza).
- Bármikori adatexport, állapotoldal: a 7–8. szakaszban (üzemeltetés, Backup).
- Shoprenter, UNAS: a 9a. szakasz után; Google és Meta feed: a 11. szakaszban (feed-csatornák).
- Korai ügyfél árgarancia, ajánlói program: a 10. szakaszban (Billing alap), hogy az induláskor éljen.
- Bankkártya-terminál (SumUp, Stripe Terminal), nyilvános API: a 2.0.0 után (2.1).
- Importprofilok a magyar számlázókhoz: a 3. szakaszban az Axel Pro és a JutaSoft, a többi a mintafájlok beérkezése szerint, legkésőbb a pilot előtt (10. szakasz).
- NTAK: a vendéglátós profillal együtt, a foodora-modul előtt.

## 20. Több AI-ügynökös fejlesztés

A fejlesztés **T3 Code**-ban történik (döntve, 2026-11-27): a modulonkénti ügynökök T3 Code szálakként (thread) futnak, saját worktree-ben, Claude Code és Codex szolgáltatóval vegyesen; a részletes T3 Code beállítás (szálak, worktree-stratégia, delegálás, review-szálak) a 0. szakaszban készül.

Alapelv: **egy ügynök = egy modul = egy ág (worktree)**. A modulhatárok (3. pont) teszik lehetővé, hogy az ügynökök párhuzamosan dolgozzanak úgy, hogy ne nyúljanak egymás kódjához.

### Szabályok
- Az ügynök csak a saját modul mappájában (`modules/<Modul>/`) módosíthat. A `Contracts` felület, a közös események és a Core változtatása az **Architekt** ügynök feladata, külön, előre jelzett ágon; a többi ügynök ezt kérésként jelzi (a modul `AGENTS.md`-jében, „Szerződés-igény” alatt).
- Migráció csak a saját modulban, időbélyeggel; két ág nem kezd migrációt ugyanabban a modulban egyszerre.
- Ágnév: `module/<modul>/<feladat>`; worktree ügynökönként, hogy a futó tesztek és a függőségek ne akadjanak össze. Minden ügynök ugyanazt a Docker környezetet használja (`docker compose run --rm test`).
- `CODEOWNERS` modulonként: a modulon kívüli fájl módosítása kötelező review-t vált ki.
- CI minden PR-en: a modul saját tesztjei, a szerződéses tesztek, az architektúra-teszt (modulhatár), bérlő-elkülönítési tesztek, fordítás-ellenőrzés (hiányzó kulcs), statikus elemzés. Beolvasztás merge queue-n át, hogy a párhuzamos PR-ek egymás után, frissen tesztelve kerüljenek be.
- Minden modulban `modules/<Modul>/AGENTS.md`: felelős ügynök, a modul célja, nyilvános szerződései, kiadott és figyelt események, beállítás-kulcsok, nyitott feladatok, modul-szintű átadási napló. A központi `AGENTS.md` csak a teljes rendszerre vonatkozó döntéseket és a modul-összesítőt tartja.
- A projekt szabályai minden ügynökre érvényesek: új kódba nincs magyarázó megjegyzés, `declare(strict_types=1)`, PHP 8.5, a commitban nincs AI-hivatkozás, ami nincs kipróbálva, arról nem állítjuk, hogy működik.

### Ügynökszerepek

| Ügynök | Modulok | Megjegyzés |
|---|---|---|
| **Architekt / integrátor** | Core szerződések, `ModuleManager`, események, modul-leíró, architektúra-tesztek | egyedül módosít `Contracts`-ot; review-zza a modulhatárt érintő PR-eket |
| **Core** | Core (bérlő, felhasználó, szerepkör, belépés, Entitlements, audit, értesítés, Money) | az első hullám, minden más rá épül |
| **Website és i18n** | Website, közös fordítások, fordítás-ellenőrző | a marketing oldal, a demo bolt belépési pontja |
| **Admin és Billing** | Admin, Billing (csomagok, Stripe, PayPal, kupon, Barát, ajánló) | |
| **Catalog és Import** | Catalog, Import (importprofilok) | az importprofilok a beérkező mintafájlok szerint |
| **Inventory és Purchasing** | Inventory, Purchasing, `Inventory.MobileCount` | |
| **POS** | POS, CashManagement, `POS.CustomerDisplay`, offline PWA | TypeScript a szinkron rétegben; a legnagyobb kockázatú modul, ezért külön review |
| **Customers és Loyalty** | Customers, Loyalty | |
| **Invoicing** | Invoicing mag; szolgáltatónként külön ügynök futtatható: `InvoicingSzamlazz`, `InvoicingBillingo`, `InvoicingNav`, NavIncoming, ReceiptData | az 1.x README számlázási fejezetei a specifikáció |
| **Channels (webshop)** | Channels mag, Webshop réteg, WooCommerce, Shopify, PrestaShop (és a PrestaShop-oldali modul), Shoprenter, UNAS | motoronként külön ügynök futtatható a közös réteg elkészülte után |
| **Channels (feed és marketplace)** | Árukereső, Pepita, Google Merchant, Meta, eMAG, Allegro, foodora, helyi feedek | |
| **Ország** | `Country.*`, `Fiscal.*`, `EInvoice.*`, ExchangeRates | országonként külön ügynök |
| **Payments** | `Payments.Terminal`, SumUp, Stripe Terminal | |
| **Reports és AI** | Reports, AI | |
| **DevOps és kiadás** | Docker, CI, frissítő ügynök, állapotoldal, mentés | |
| **QA és biztonság** | nem fejleszt; review, bérlő-elkülönítés, végponttól végpontig tesztek, biztonsági átnézés; **egy másik AI-ügynök végzi, nem az, amelyik a PR-t írta**, lehetőleg más szolgáltatótól (pl. OpenCode DeepSeek) (döntve, 2026-11-28) | minden modul PR-jét átnézi beolvasztás előtt |

### Hullámok (mi mehet párhuzamosan)
1. **Sorban:** Architekt, majd Core alap (bérlő, felhasználó, Money, modulbetöltő, szerződések). Amíg ez nincs kész, más modul nem indul.
2. **Párhuzamosan:** Website és i18n, Admin, Catalog és Import, Customers, DevOps.
3. **Párhuzamosan:** Inventory és Purchasing, POS (online), Loyalty, ExchangeRates, Invoicing mag.
4. **Párhuzamosan:** a számlázó-szolgáltatók, POS offline, Reports, Channels mag és Webshop réteg, Billing.
5. **Párhuzamosan:** webshop-motorok, feedek, marketplace-ek, országmodulok, Payments, AI.

### Skillek

A skill egy `SKILL.md` fájl (név, leírás, utasítások), amelyet az ügynök a feladathoz betölt. A Laravel Boost a projekt `.ai/skills/{név}/SKILL.md` mappájából telepíti a saját skilleket a saját beépített skilljei mellé, és a Claude Code-hoz is. Ezért a projekt skilljei a tárban élnek, verziózva, mindenki ugyanazt használja.

**Külső skillek, eszközök** (használat előtt a tartalmat és a licencet át kell nézni, és rögzített verzióval, a tárba másolva kell használni, nem élő telepítéssel; egy külső skill utasításokat ad az ügynöknek, ezért ellátási lánc-kockázat):

| Skill vagy eszköz | Forrás | Mire |
|---|---|---|
| **Laravel Boost** | hivatalos Laravel csomag (dev-függőség) | Laravel-irányelvek, beépített skillek, MCP-eszközök (dokumentáció-keresés a telepített verziókhoz, adatbázis-séma, napló); a saját skillek telepítője. **Elsődleges.** |
| ~~`laravel-specialist`~~ | jeffallan/claude-skills (közösségi) | **kizárva** (Gen Agent Trust Hub: CRITICAL, rosszindulatú URL-ek és egy kártevőnek jelölt fájl); helyette a Boost és a `laravel-architecture` |
| `laravel-tdd` | affaan-m/everything-claude-code (közösségi) | Pest-alapú tesztvezérelt fejlesztés |
| `webapp-testing` | anthropics/skills (hivatalos Anthropic) | Playwright-os felületi ellenőrzés; Snyk MEDIUM (külső tartalom, közvetett prompt injection kockázat), Socket figyelmeztetés (`shell=True` a szerverindító szkriptben): csak átnézve, a saját tesztkörnyezetben |
| `code-review`, `security-review`, `simplify` | a Claude Code beépített skilljei | a QA és biztonság ügynök munkájához |
| `frontend-design` | Anthropic skill | a Website és a vezérlőpult felülete, a saját CSS tokenekkel |

**Saját projekt-skillek** (meg kell írni, `.ai/skills/` alatt; mindegyik rövid, egy témára, a tervből és az 1.x tudásából):

| Skill | Tartalma | Kinek |
|---|---|---|
| `ft-module-scaffold` | új modul létrehozása: mappaszerkezet, `module.json`, szolgáltató, útvonal, fordítás, teszt, `AGENTS.md` sablon | mindenki |
| `ft-module-boundaries` | mit szabad hívni (Contracts, események), mit nem; szerződés-igény jelzése | mindenki |
| `ft-tenancy` | `BelongsToTenant`, globális scope, sorfeladat és fájl bérlő-kontextusa, kötelező elkülönítési teszt mintája | mindenki |
| `ft-migrations` | modulonkénti migráció, táblaelőtag, csak bővítő migráció egy kiadáson belül, MariaDB és SQLite | mindenki |
| `ft-i18n` | kulcs-alapú fordítás, új kulcs mindkét nyelvre, formázás `Intl`-lel, mit nem fordítunk | mindenki |
| `ft-money` | egész szám a legkisebb egységben, deviza, árfolyam-pillanatkép a bizonylaton, kerekítés | POS, Invoicing, Billing, Channels |
| `ft-security` | az 1.x biztonsági invariánsai (API-only, CSRF, XSS, titkos nyugta-token, titok nem kerül naplóba és válaszba, hibaválasz tartalma) | mindenki, QA |
| `ft-testing` | Docker-parancsok, Pest/PHPUnit minták, szerződéses teszt, végponttól végpontig teszt, „ami nincs kipróbálva” szabály | mindenki |
| `ft-handoff` | modul-szintű és központi átadási napló formátuma, commit-szabályok (conventional commit, nincs AI-hivatkozás) | mindenki |
| `ft-invoicing-provider` | a szolgáltató-felület, idempotencia (`operation_key`), MODIFY/STORNO lánc, sor és újrapróbálás; az 1.x README számlázási fejezeteiből | Invoicing |
| `ft-nav` | NAV Online Számla és nyugtaadat szakmai tudás az 1.x-ből (XML, token, számlaszám-sorozat, `modificationIndex`) | Invoicing, Ország (HU) |
| `ft-channel-connector` | csatlakozó-képességek, rendelés-áthozatal jóváhagyással, készlet eseményből, biztonsági tartalék, rate limit és újrapróbálás | Channels |
| `ft-feed` | feed-generálás, titkos URL, validálás, képformátumok | Channels (feed) |
| `ft-country-module` | országmodul felépítése: ÁFA-törzs, cím- és adószám-formátum, fiskalizáció és e-számla szerződései, készültségi szint | Ország |
| `ft-pos-offline` | offline szabályok (12 óra, UUID, eszközönkénti nyugtaszám, ütközés-szabályok) a `docs/ARCHITEKTURA.md`-ből | POS |
| `ft-billing` | csomagok, Entitlements, kupon, Barát, ajánló, Stripe és PayPal webhookok idempotensen | Admin és Billing |
| `ft-legacy-spec` | hogyan használjuk az 1.x kódot és teszteket specifikációként (hol mi van, melyik README-fejezet), mit nem portolunk soronként | mindenki |
| `ft-release` | kiadás menete, modulverzió, kiadási jegyzet, migrációs lista, frissítő ügynök | DevOps |

#### Online talált alapok a saját skillekhez (keresés: 2026-11-27)

Kizárási szabály: ha egy skill **bármelyik** biztonsági auditja (skills.sh oldalon: Gen Agent Trust Hub, Snyk, Socket) HIGH vagy CRITICAL, vagy „Fail”, a skillt nem használjuk, forrásként sem, amíg kézi átnézéssel a kifogás okát meg nem találjuk és ki nem zárjuk. A táblázat minden sorát átvétel előtt ilyen szempontból is ellenőrizni kell (az ellenőrzés eredménye lent, „Biztonsági ellenőrzés” alatt).

Elv: amit találtunk, azt **nem telepítjük élőben**, hanem átnézzük, a hasznos részt a saját `ft-*` skillbe átírjuk (a forrást és a licencet a skill végén megjelölve), és a projektre szabjuk (Laravel 13, PHP 8.5, saját modulrendszer, megjegyzés nélküli kód). A közösségi skillek minősége és frissessége változó, a népszerűségi és biztonsági adatok összesítő oldalakról származnak, a tartalmukat egyenként nem nyitottam meg.

| Saját skill | Talált alap | Értékelés |
|---|---|---|
| `ft-module-scaffold` | `laravel-module` (nwidart-alapú, claudskills), `laravel-modules` (csomag nélküli, kézi regisztrációs modulok, claudskills), `laravel-architecture` (leeovery/claude-laravel) | a csomag nélküli változat áll a legközelebb a saját `ModuleManager`-hez; mintaként |
| `ft-module-boundaries` | `laravel-architecture` (leeovery), `project-ddd` (nasrulhazim/claude) | nincs pontosan illő; saját, a 3. pont szabályaiból |
| `ft-tenancy` | ~~`laravel-multi-tenancy` (leeovery/claude-laravel)~~ **kizárva**: a Gen Agent Trust Hub 2026-02-17-i auditja CRITICAL („1 rosszindulatú URL, ne használd”), a Snyk LOW, a Socket rendben; az audit nem nevezi meg a kifogásolt URL-t, és a részletes kategóriái mind SAFE-ek, de az ellentmondás nincs feloldva, ezért nem használjuk, forrásként sem; a modellje is eltér (bérlőnként külön adatbázis). Spatie `laravel-multitenancy-development` (kevés telepítés, átnézendő) | a mi modellünk közös adatbázis és `tenant_id`: saját skill, a 4. pontból és a Laravel dokumentációjából |
| `ft-migrations` | `migration-patterns` (softspark ai-toolkit, expand–contract, Flyway-példákkal), `laravel-strong-migrations` csomag, `phased-migrations` csomag | expand–contract elv átvehető, a Laravel-részt nekünk kell megírni; a veszélyes migrációt jelző csomag a CI-be is jöhet |
| `ft-i18n` | `laravel-i18n` (fusengine/agents, Laravel 12, `__()`, JSON, többes szám, nyelvi URL), `web-i18n-vue-i18n` (agents-inc, vue-i18n Composition API), ~~`laravel-internationalization-and-translation` (noartem/laravel-vue-skills)~~ kizárva (HIGH: helyi fájlbeolvasás útvonal-bejárással a példakódban) | jó alap a backendhez és a Vue-hoz; a kulcs-alapú, modulonkénti fordítást mi tesszük hozzá |
| `ft-security` | `laravel-owasp-security` (asyrafhussin/agent-skills, Laravel 13, OWASP Top 10), `laravel-security-audit` (popey/claude-code-skills, sickn33), a Claude Code beépített `security-review` skillje | egy korábbi keresés szerint az asyrafhussin skillt a Snyk magas, az Agent Trust Hub közepes kockázatúnak jelölte (`.env` és konfigurációs fájlok olvasása), a 2026-11-27-i ellenőrzéskor mindhárom audit tiszta; az ingadozás miatt csak forrásként, átírva, és a `.env` olvasására vonatkozó utasítást kihagyva; az 1.x biztonsági invariánsai a mi részünk |
| `ft-testing` | `laravel-testing` (asyrafhussin, Pest 4 / PHPUnit 12, Laravel 13), `pest-testing` (Coolify tárából), `laravel-tdd` (affaan-m), `laravel-tester` (Dockerben futó tesztek, `docker compose exec`) | jó alap; a mi `docker compose run --rm test` parancsunkra és a bérlő-elkülönítési, szerződéses tesztekre szabva |
| `ft-handoff` | `conventional-commits` skillek (pl. jamie-bitflight/claude_skills, samber `conventional-git`) | a commit-rész átvehető; az átadási napló és a „nincs AI-hivatkozás a commitban” szabály saját |
| `ft-invoicing-provider` | `szamlazz-invoicing` (davepoon/buildwithclaude: Számlázz.hu Agent API, számla, sztornó, letöltés, NAV adózó-lekérdezés), a Számlázz.hu hivatalos fejlesztői dokumentációja (docs.szamlazz.hu), a Billingo API leírása (Jentic) | Számlázz.hu-hoz van közvetlen alap; Billingóhoz skill nincs, csak API-leírás; az idempotencia és a MODIFY/STORNO lánc az 1.x-ből |
| `ft-nav` | NAV Online Számla MCP-szerver (aiamindennapokban, Smithery) | skill nincs; az MCP-t átnézni; a fő forrás az 1.x README NAV-fejezetei és a NAV hivatalos dokumentációja |
| `ft-money` | `brick/money` dokumentációja (pontos számítás, devizakeverés tiltása, kötelező kerekítési mód, átváltó), `laravel-brick-money` csomag | skillt nem találtunk; a könyvtár dokumentációjából saját |
| `ft-channel-connector` | **Shopify AI Toolkit** (hivatalos: Claude Code plugin és skillek, Dev MCP-szerver, GraphQL-séma és -validálás), **woocommerce/agent-skills** (hivatalos, WooCommerce-bővítmény fejlesztéshez), WordPress/agent-skills, közösségi WooCommerce REST API skillek | Shopify és WooCommerce hivatalos forrás van (a Shopify Dev MCP a `Channels.Shopify` ügynöknek közvetlenül is hasznos); PrestaShop skillt nem találtunk, a saját PrestaShop-modulhoz saját skill kell |
| `ft-feed` | `merchant-feed` (claudskills: Google, Meta, TikTok, Bing feed egy forrásból), ~~`google-merchant-feed` (agusabas/django-skills)~~ kizárva (CRITICAL; a kifogásolt URL valószínűleg csak példa-domain, de a szabály szerint kizárt), `google-shopping-feed` (finsilabs, tiszta), feed-ellenőrző skillek, a Google hivatalos feed-specifikációja | jó alap a Google és a Meta feedhez; Árukereső, Pepita, Heureka, Ceneo specifikációját mi adjuk hozzá |
| `ft-country-module` | KSeF skillek (`poland-einvoice`, `nex-einvoice-pl`, `ksef-accountant-en`), `indirect-tax-einvoicing-advisor` (több ország, kísérleti), `eu-tax-accounting`, Invopop `skill.md`, fiskaly szakmai cikkek | Lengyelországhoz van alap; Romániához csak kísérleti, Ausztria RKSV-hez és Szlovákia eKasa-hoz nem találtunk; a jogi adatokat hivatalos forrásból kell ellenőrizni |
| `ft-pos-offline` | `web-pwa-offline-first` (agents-inc: Dexie, szinkron-státusz mezők), `pwa-offline-first` (awesome-agent-skills: service worker, háttérszinkron, IndexedDB sor) | jó alap; a 12 órás korlát, az UUID-idempotencia, az eszközönkénti nyugtaszám és az ütközés-szabályok sajátok |
| `ft-billing` | **`stripe-best-practices`** (hivatalos Stripe, stripe/agent-toolkit; előfizetéshez a Billing API és a Checkout Session) | Stripe-hoz hivatalos alap; PayPal, kupon, Barát és ajánló saját |
| `ft-release` | `semver-changelog` (prulloac, tiszta); ~~`release-manager`~~ (borghei) kizárva (Snyk CRITICAL: veszélyes, figyelmeztetés nélküli `redis-cli FLUSHALL` lépés) | az elv átvehető; az image-kiadás, a modulverzió és a frissítő ügynök saját |
| `ft-legacy-spec` | ~~`legacy-modernizer` (jeffallan/claude-skills)~~ kizárva (CRITICAL: rosszindulatú URL-ek), `framework-migration-legacy-modernize` (strangler fig, nincs ellenőrizve), `characterization-tests` (AdamBien/airails: rögzített viselkedés visszajátszása) | a jellemző tesztek (characterization) elve hasznos: az 1.x viselkedését mintafájlokkal rögzítjük, és a 2.0-nak ugyanazt kell adnia (pl. ÁFA-bontás, napi zárás, import) |

Források: [Laravel Boost](https://laravel.com/docs/13.x/boost.md), [laravel-module (claudskills)](https://claudskills.com/skills/laravel-module/), [laravel-modules (claudskills)](https://claudskills.com/skills/laravel-modules/), [leeovery laravel-architecture](https://skills.sh/leeovery/claude-laravel/laravel-architecture), [leeovery laravel-multi-tenancy](https://skills.sh/leeovery/claude-laravel/laravel-multi-tenancy), [Spatie multitenancy skill](https://www.skills.sh/spatie/laravel-multitenancy/laravel-multitenancy-development), [migration-patterns](https://cdn.jsdelivr.net/npm/@softspark/ai-toolkit@4.20.0/app/skills/migration-patterns/SKILL.md), [laravel-strong-migrations](https://packagist.org/packages/parsaaftabi/laravel-strong-migrations), [fusengine laravel-i18n](https://skills.sh/fusengine/agents/laravel-i18n), [vue-i18n skill](https://www.skills.sh/agents-inc/skills/web-i18n-vue-i18n), [laravel-owasp-security](https://www.skills.sh/asyrafhussin/agent-skills/laravel-owasp-security), [laravel-owasp-security Snyk](https://skills.sh/asyrafhussin/agent-skills/laravel-owasp-security/security/snyk), [laravel-security-audit](https://tessl.io/registry/skills/github/popey/claude-code-skills/laravel-security-audit), [laravel-testing](https://skills.sh/AsyrafHussin/agent-skills/laravel-testing), [Coolify pest-testing](https://skills.sh/coollabsio/coolify/pest-testing), [conventional-commits](https://skills.sh/jamie-bitflight/claude_skills/conventional-commits), [szamlazz-invoicing](https://skills.sh/davepoon/buildwithclaude/szamlazz-invoicing), [Számlázz.hu Agent dokumentáció](https://docs.szamlazz.hu/agent/), [Billingo API (Jentic)](https://jentic.com/apis/billingo.hu/billingo), [NAV Online Invoice MCP](https://smithery.ai/servers/aiamindennapokban/nav-online-invoice-mcp), [brick/money](https://github.com/brick/money), [Shopify AI Toolkit](https://shopify.dev/docs/apps/build/ai-toolkit), [woocommerce/agent-skills](https://skillsmp.com/creators/woocommerce/agent-skills), [merchant-feed](https://claudskills.com/skills/merchant-feed/SKILL.md), [google-merchant-feed](https://skills.sh/agusabas/django-skills/google-merchant-feed), [Google feed-specifikáció](https://support.google.com/merchants/answer/160589), [poland-einvoice](https://claudskills.com/skills/poland-einvoice/SKILL.md), [indirect-tax-einvoicing-advisor](https://claudskills.com/skills/indirect-tax-einvoicing-advisor/SKILL.md), [Invopop skill](https://docs.invopop.com/skill.md), [fiskaly: KSeF](https://www.fiskaly.com/blog/ksef-e-invoicing-poland-pos-erp-providers), [web-pwa-offline-first](https://www.skills.sh/agents-inc/skills/web-pwa-offline-first), [pwa-offline-first](https://raw.githubusercontent.com/mayurrathi/awesome-agent-skills/main/skills/pwa-offline-first/SKILL.md), [stripe-best-practices](https://skills.sh/stripe/agent-toolkit/stripe-best-practices), [semver-changelog](https://skills.sh/prulloac/agent-skills/semver-changelog), [legacy-modernizer](https://tessl.io/registry/skills/github/jeffallan/claude-skills/legacy-modernizer), [characterization-tests](https://raw.githubusercontent.com/AdamBien/airails/main/migrations/characterization-tests/SKILL.md).

#### Biztonsági ellenőrzés (skills.sh auditok, 2026-11-27)

**Döntés (2026-11-27):** a kizárt skilleken kívül a többi elfogadva és használható: a tiszták közvetlen forrásként, a „csak forrásként” jelöltek az ott leírt feltételekkel. A „Nincs ellenőrizve” csoport elemei átvétel előtt ugyanígy átnézendők.

A skills.sh három auditot mutat skillenként: Gen Agent Trust Hub (ATH), Snyk, Socket. Az eredmények az oldalakról származnak, a skillek kódját és szövegét nem olvastam el. Az auditok változnak (pl. a `laravel-owasp-security`-nél egy korábbi keresés Snyk HIGH-t mutatott, most mindhárom tiszta), ezért **átvétel előtt újra meg kell nézni**.

**Kizárva** (bármelyik audit HIGH, CRITICAL vagy Fail):

| Skill | Audit | Ok |
|---|---|---|
| `laravel-multi-tenancy` (leeovery/claude-laravel) | ATH: Fail, CRITICAL (2026-02-17) | „1 rosszindulatú URL”; a kategóriák SAFE-ek, az ellentmondás nincs feloldva |
| `laravel-specialist` (jeffallan/claude-skills) | ATH: Fail, CRITICAL (2026-10-04) | 2 rosszindulatú URL, 1 fájl kártevőnek jelölve (FileRep) |
| `legacy-modernizer` (jeffallan/claude-skills) | ATH: Fail, CRITICAL (2026-10-16) | 2 rosszindulatú URL; parancsfuttatás, külső letöltés, közvetett prompt injection |
| `laravel-internationalization-and-translation` (noartem) | ATH: Fail, HIGH (2026-09-14) | a példakód kérésből jövő nyelvkóddal `include`-ol fájlt: útvonal-bejárásos fájlbeolvasás |
| `release-manager` (borghei/claude-skills) | Snyk: Fail, CRITICAL (2026-11-24) | prompt injection gyanú; figyelmeztetés nélküli `redis-cli FLUSHALL` visszaállítási lépés |
| `google-merchant-feed` (agusabas/django-skills) | ATH: Fail, CRITICAL (2026-09-24) | a kifogásolt URL egy példa-domain (`your-frontend-domain.com`), valószínűleg téves riasztás, de a szabály szerint kizárt |
| `shopify-admin` (Shopify AI Toolkit) | Socket: Fail (2026-09-26) | 3 HIGH „obfuszkált fájl” riasztás `.json.br` állományokra; a skill amúgy is elavult, a `shopify` skill váltja |

**Csak forrásként, kézi átnézés után** (MEDIUM vagy figyelmeztetés):

| Skill | Audit | Ok | Mit jelent nálunk |
|---|---|---|---|
| `webapp-testing` (anthropics/skills) | Snyk: Warn, MEDIUM; Socket: Warn | külső tartalom (közvetett prompt injection); `subprocess.Popen(..., shell=True)` | csak a saját, helyi tesztkörnyezetben; a szkriptet átnézve |
| `szamlazz-invoicing` (davepoon/buildwithclaude) | Snyk: Warn, MEDIUM (2026-10-27) | „közvetlen pénzhez férés”, és „futásidejű URL, amely az ügynököt irányítja” | **nem telepítjük**; csak a Számlázz.hu-tudást írjuk át a saját skillbe, a hivatalos dokumentációval egyeztetve; valódi Agent-kulccsal ügynök nem dolgozhat |
| `stripe-best-practices` (stripe/ai, hivatalos) | Snyk: Warn, MEDIUM (2026-11-21) | külső tartalom; „rendszerszolgáltatás módosítására irányuló utasítás” | a szöveget átnézve, a rendszerszolgáltatást érintő részt kihagyva |
| `shopify-dev`, `shopify-custom-data` (Shopify AI Toolkit) | Snyk MEDIUM, Socket Warn | **a telemetria a felhasználó szó szerinti promptját is elküldi** a Shopifynak | elavultak; ha a Shopify toolkitot (az új `shopify` skillt vagy a Dev MCP-t) használjuk, a telemetriát ki kell kapcsolni, és az ügynök promptjába nem kerülhet ügyfél- vagy titkos adat; a `shopify` skill auditját még meg kell nézni |
| `laravel-i18n` (fusengine) | mindhárom tiszta, de az ATH elemzése útvonal-bejárási kockázatot ír egy útvonal-sablonnál | | a nyelvi útvonal-sablont nem vesszük át változatlanul, a nyelvkódot engedélylistával ellenőrizzük |
| `conventional-git` (samber) | tiszta, de az ATH közvetett prompt injection tételt említ | | átnézve |

**Tiszta** (ATH SAFE, Snyk LOW, Socket Pass): `laravel-tdd` (affaan-m), `laravel-architecture` (leeovery), `project-ddd` (nasrulhazim), `laravel-multitenancy-development` (Spatie), `web-i18n-vue-i18n` (agents-inc), `laravel-owasp-security` és `laravel-testing` (asyrafhussin), `laravel-security-audit` (sickn33), `pest-testing` (Coolify), `conventional-commits` (jamie-bitflight), `semver-changelog` (prulloac), `web-pwa-offline-first` (agents-inc), `google-shopping-feed` (finsilabs), `frontend-design` (anthropics), `abilities-api-implement` (woocommerce/agent-skills; ez WooCommerce-bővítmény fejlesztéséhez való, a mi REST-kliensünkhöz csak részben releváns).

**Más forrás, gyengébb ellenőrzéssel:**
- `nex-einvoice-pl` (tessl): Snyk-vizsgálat rendben, minőségi pontszám 62%.
- claudskills.com (`poland-einvoice`, `merchant-feed`, `laravel-modules`): csak a regisztráció saját statikus vizsgálata (A osztályzat; a `laravel-modules` fájlrendszer-kategóriája figyelmeztetéssel), független audit nincs. A `poland-einvoice` licence **AGPL-3.0**: a szövegét nem másoljuk a saját skillbe, csak tényeket veszünk át belőle, a hivatalos KSeF-dokumentációval ellenőrizve.

**Nincs ellenőrizve:** a Laravel Boost beépített skilljei (hivatalos csomag, skills.sh audit nélkül), a Shopify `shopify` skill, `pwa-offline-first` (mayurrathi), `characterization-tests` (AdamBien), `migration-patterns` (softspark), `framework-migration-legacy-modernize`, `laravel-security-audit` (popey, tessl), az Invopop `skill.md`, a NAV Online Invoice MCP-szerver.

Következmény a saját skillekre: az `ft-legacy-spec` és az `ft-release` saját írású lesz (a `semver-changelog` elveivel), az általános Laravel-tudás a Boostból és a `laravel-architecture`-ből jön, az `ft-feed` a `google-shopping-feed` és a Google hivatalos specifikációja alapján készül.

Források: [skills.sh](https://skills.sh) egyes skill-oldalai és `/security/agent-trust-hub`, `/security/snyk`, `/security/socket` aloldalai, pl. [leeovery laravel-multi-tenancy](https://skills.sh/leeovery/claude-laravel/laravel-multi-tenancy), [jeffallan laravel-specialist](https://skills.sh/jeffallan/claude-skills/laravel-specialist), [jeffallan legacy-modernizer](https://skills.sh/jeffallan/claude-skills/legacy-modernizer), [noartem i18n](https://skills.sh/noartem/laravel-vue-skills/laravel-internationalization-and-translation), [borghei release-manager](https://skills.sh/borghei/claude-skills/release-manager), [agusabas google-merchant-feed](https://skills.sh/agusabas/django-skills/google-merchant-feed), [Shopify AI Toolkit](https://skills.sh/shopify/shopify-ai-toolkit), [szamlazz-invoicing](https://skills.sh/davepoon/buildwithclaude/szamlazz-invoicing), [stripe-best-practices](https://skills.sh/stripe/agent-toolkit/stripe-best-practices), [webapp-testing](https://skills.sh/anthropics/skills/webapp-testing), [nex-einvoice-pl (tessl)](https://tessl.io/registry/skills/github/NexaiGuy/nex-ai-skills/nex-einvoice-pl), [poland-einvoice (claudskills)](https://claudskills.com/skills/poland-einvoice/).

A projekt-skillek a 0. szakasz részei: az első modul indulása előtt el kell készülniük legalább ezek: `ft-module-scaffold`, `ft-module-boundaries`, `ft-tenancy`, `ft-migrations`, `ft-i18n`, `ft-security`, `ft-testing`, `ft-handoff`. A szakmai skillek (`ft-invoicing-provider`, `ft-nav`, `ft-channel-connector` stb.) az adott hullám indulása előtt készülnek.

A Codex is részt vesz a munkában: a központi és a modul-szintű `AGENTS.md`-t olvassa. Hogy a Codex a `SKILL.md` skilleket is betölti-e, és a Laravel Boost melyik Codex-integrációt támogatja, kezdés előtt ellenőrizni kell; ha nem, a skillek lényege a modul `AGENTS.md`-jébe is bekerül hivatkozásként.

Források: [Laravel Boost (13.x dokumentáció)](https://laravel.com/docs/13.x/boost.md), [Laravel Boost](https://laravel.com/docs/boost), [jeffallan/claude-skills laravel-specialist](https://www.skills.sh/jeffallan/claude-skills/laravel-specialist), [everything-claude-code laravel-tdd](https://claudemarketplaces.com/skills/affaan-m/everything-claude-code/laravel-tdd), [Laravel skills (Laravel News)](https://laravel-news.com/laravel-skills), [anthropics/skills](https://skills.sh/anthropics/skills).

## 21. Második kör döntései (2026-11-27)

| Téma | Döntés |
|---|---|
| Készletérkezési értesítő díjazása | a Marketplace csomagban van (döntve). |
| Szállítás és csomagpont | nem létfontosságú; a 2.0.0-ban és a 2.1-ben sincs, a 2.1 után jön. Addig csak a terv szintjén szerepel. |
| Webshop fizetés és checkout | nincs saját checkout. A webshop-vásárlás fizetését a webshop-motor (WooCommerce, Shopify, PrestaShop, Shoprenter, UNAS) kezeli. A mi rendszerünk a rendelést és a készletet kapja meg. |
| Akciók, időzített árak, árlisták | bekerül. Új modul: `Pricing` (az árlisták és akciók a Catalogra épülnek): szezonális ár, időablak, csoportos kedvezmény, vásárlócsoportonkénti árlista, B2B-árak. |
| Lejárati idő, tétel- és sorozatszám (FEFO) | bekerül, az `Inventory` modulban. |
| Mérleg-integráció | bekerül, a `POS` modulban (súlyra mért áru). |
| Vásárlói értesítések | bekerül, a `Customers` modulban: e-mail és SMS sablonok, születésnap, visszahívás. Külön funkció: **készletérkezési értesítő** (ha a vásárló vár egy terméket, és az készletre kerül, értesítést kap). A készletérkezés a `StockChanged` eseményre épül. **Díjazás: a Marketplace csomagban van.** |
| Adatvédelmi alapok | bekerül, a Core és a Website modulban. Az EU mellett az Egyesült Királyság (UK GDPR) és az USA (államonként eltérő adatvédelmi törvények, pl. Kalifornia) bérlőinek is szükséges. |
| Bolti eszközök és hardver | bekerül, később: a platform hardveres kínálata (kassza, nyomtató, vonalkód-olvasó) a 2.1 utáni fázisban. |
| Műszakbeosztás | később (2.1 után). |

A 16. pont ütemtervében a fenti tételek új sorokként szerepelnek (6a, 7a, 8a, 9b). A szállítás és a műszakbeosztás nincs a 2.0.0-ban.

Nyitott, később:
1. A `Shipping` modul csatlakozói és feltételei a 2.1 utáni fázisban.
2. Az adatvédelmi szabályok országonkénti eltérései (UK, USA államok) a Country modulokban; ahol eltér, jelezni kell.

## 22. Pótolt funkciók (2026-11-27)

A teljes funkció-összevetés (README fejezetei, 172 API-végpont, webroot oldalak, ROADMAP) után a hiányzó elemek a tervbe kerültek:

| Funkció | Hely a tervben | Döntés |
|---|---|---|
| Kedvezmények kezelése, személyre szabás | Discounts modul (4.a pont) | új modul; kedvezmény csak a Discounts-on keresztül |
| Kedvezmény-sorrend | Discounts, 6. lépés | ajándékutalvány a végösszegből vonódik le |
| Névnapok | Core dashboard-widget | belépés utáni főoldal |
| SMTP-beállítás | — | nincs; a levelezést a webapp kezeli |
| Telepítő-varázsló | — | nincs (nem desktop app); a regisztráció utáni onboarding marad |
| Ügyfél- és beszállító-import | Import modul | CSV, XLS, XLSX, előnézettel |
| Termék-részletező | Catalog + Inventory | egy oldal: készlet, mozgás, ár, beszállító, FEFO, csatornák |
| Bizonytalan számla kezelése | Invoicing | nincs újraküldés ellenőrzés nélkül; döntés a felületen, naplózva |
| Kézi tétel eladáskor | POS | nem módosítja a készletet; külön riport-csoport |

Ütemterv: a 1., 3., 4. és 5. sor kiegészült (16. pont).

Nyitott: nincs. A kombinálhatóság és a szintkedvezmény viszonya a 22. pont szerint eldőlt (2026-11-27).

## 23. ROADMAP.md átvétele (2026-11-27)

A `ROADMAP.md` 1.x-es „később” tételei és a megoldott, de tudatosan kihagyott pontjai a 2.0-ban így szerepelnek:

| ROADMAP-tétel (1.x) | 2.0-s szabály, hely a tervben |
|---|---|
| Beszerzés: „Megrendelve → Részben beérkezett → Beérkezett” állapotgép hiányzik | **a Purchasing modulban megvalósítjuk** (1.x-ben nincs); a beszerzés állapotai előre definiáltak, átmenet csak szabályosan lehet (2. pont, Beszerzés sor) |
| VatCalculator: nettó↔bruttó átváltás több helyen, külön megírva | **egy központi ÁFA-számító** a Core-ban (Money és ÁFA-törzs), minden modul ezt használja; eltérés tesztelt |
| `returns.credit_invoice_number` kihasználatlan oszlop | nem portoljuk; az `ft-legacy-spec` skill listázza az 1.x kihasználatlan oszlopait, és a 2.0 sémában csak használt mezők kerülnek be |
| Hibaüzenetben érzékeny adat (`$e->getMessage()` lokális catch-ekben) | a 2.0-ban központi hibakezelő, az üzenet nem kerül a válaszba; teszt tiltja (4. pont, `ft-security`) |
| SQLite/MySQL kolláció-eltérés | a 2.0-ban egységes kollációt és karakterkészletet kell rögzíteni (utf8mb4), és mindkét adatbázison tesztelni |
| Séma-egyezőség: migráció-lánc és `schema.sql` csak részben tesztelt | a 2.0-ban a migrációk és a friss telepítés sémája automatikus összehasonlítással ellenőrzött (`ft-migrations`) |
| Számlázz.hu-nak nincs mellékhatás-mentes teszt-végpontja | a kapcsolat-teszt csak olvasó műveletet használ (ha van), vagy szándékos, jelölt próbaszámla nélkül nem fut; a Számlázz.hu-hoz tartozó tesztfelület a Billing/Admin rendszerállapotban (Admin, 9. pont) |
| Rendszerállapot: „következő futás” nem fabrikálható | a 2.0-ban a cron- és sorfeladatok ténylegesen az ütemezőtől (Laravel Scheduler, Horizon) kérdezhetők le, így a következő futás valós adat |
| NAV: többszintű módosítási lánc (`queryInvoiceChainDigest`) | **bekerül** a Invoicing modulba: teljes módosítási lánc egy lekérdezéssel (8. pont) |
| NAV: production CA-bundle hiány | a 2.0 deploy-ellenőrzésben szerepel: a konténer PHP-jának van-e működő CA-tára, minden kimenő HTTPS-hívás előtt (DevOps, 0. és 7. szakasz) |
| POS bankkártya-terminál: fél-integráció, terminál- és elfogadó-függő protokoll, pénzügyi kockázat | a 2.0-ban SumUp és Stripe Terminal (21. pont); a fizetés-megszakítás, időtúllépés és részleges visszaigazolás kezelését külön tesztelni kell (`Payments.Terminal`), a többi terminál monitorozva |
| Plugin-architektúra csak több integráció esetén éri meg | **teljesül**: a 2.0 moduljai ezt biztosítják, az előfeltétel a 2.0 alapja |
| Foodora és más vendéglátós platformok | a 12. pontban (Channels.Foodora), vendéglátós pilot ügyfél esetén |
| Több HTTP-szintű (végpont) teszt üzleti folyamatokra | a 2.0-ban minden üzleti folyamat (eladás, visszárú, beszerzés, leltár, számlázás) HTTP-szintű tesztet kap, nem csak modell-szintűt (`ft-testing`) |
| Webhook-értesítés Slacknek/Discordnak | a Notifications modulban későbbi csatorna (2.1 utáni) |
| Raktárkészlet-előrejelzés | már a tervben (Inventory, előrejelzés), a beszerzési javaslat alapja |
| AI: Anthropic/OpenAI árazási tábla valós adatokkal | a 2.0-ban csak forrással dokumentált áradat kerül be; ellenőrizetlen érték nem |
| AI: Copilot a javaslatokat is tudja listázni | a 2.0 AI moduljában tervezett, csak olvasási jogú eszköz |
| AI: valódi Anthropic/OpenAI streamelés tesztelése | élő kulccsal, az 0. szakaszban kell igazolni, a stub-teszt nem elég |
| 2FA (TOTP) | a tervben már: kötelező a tulajdonosnak és a rendszergazdának, opcionális a többieknek |
| Többdevizás támogatás | a 13. pontban (MNB-árfolyam, devizás számla és bizonylat) |

Nyitott: a fenti szabályok közül az állapotgép (Purchasing) és a központi ÁFA-számító a 2.0 első modulokban (Core, Purchasing) készül el; a többi a megfelelő hullámban.

## 24. Gyártás és összeszerelés (Manufacturing modul, új igény 2026-11-27)

Igény: a rendszer kapcsolja össze az alapanyagok, félkész termékek és készáruk nyilvántartását a gyártási és összeszerelési folyamatokkal, hogy valós időben látszódjon, miből mennyi áll rendelkezésre, és mikor kell utánrendelni.

Új modul: **`Manufacturing`**, az Inventory és a Purchasing modulra épül (a 3. pont szabályai szerint csak a Contracts felületen keresztül).

### Alapfogalmak
- **Anyagjegyzék (BOM, kusztusz):** egy készárun vagy félkész terméken belül a komponensek (alapanyag, félkész, másik készáru) mennyiségei, veszteségszázalékkal és verziózva (érvényességi dátummal).
- **Termékszintek:** alapanyag (beszerzett), félkész (saját gyártású, más terméken belül használt), készáru (eladott). Egy termék egyszerre lehet komponens és készáru.
- **Gyártási megrendelés:** mennyiség és határidő; a rendszer a BOM alapján kiszámolja, mire van szükség, és a készlet fogyasztását a gyártás lezárásakor könyveli (nem előre).
- **Összeszerelés:** a gyártás lezárása tételsorban: felhasznált komponensek (sorozatszám, tételszám, lejárat szerint, FEFO) és a kész mennyiség. Selejt és veszteség külön tétel.

### Valós idejű készlet
- Komponensenként a rendelkezésre álló mennyiség = raktári készlet − lekötött (nyitott gyártási megrendelés és nyitott eladás) mennyiség. Ezt az eseményekből számoljuk (`StockChanged`), mint a többi készletet.
- Készáru „összeszerelhető mennyisége” = a legszűkebb komponens alapján számolva (pl. 10 doboz a 12 csavarból és 40 darab alkatrészből, ha a doboz 4 csavart és 10 alkatrészt igényel). Ez a kasszán is látszik (eladható mennyiség).
- Eladás készáruból (kassza, webshop) opcionálisan **automatikusan visszavezeti** a komponens-fogyasztást (pl. csomag, készlet-összeállítás), ha a termék BOM-mal rendelkezik, bérlőnként és termékenként állítható.

### Utánrendelési javaslat
- A meglévő előrejelzésre (Inventory) épül: a komponens várható fogyása a nyitott gyártási megrendelésekből és az eladásokból, és a beszállítói átfutási idő (lead time) alapján kiszámolt rendelési pont.
- Javaslat a Purchasing modulban: mit, mennyit, mikorra kell rendelni; a döntés emberé (a meglévő jóváhagyásos minta szerint, AI-javaslatként is, mint az 1.x beszerzési javaslat).
- Többszintű (BOM-mélység) számítás: a félkész termék alapanyagigénye a végső gyártási tervből vezetődik le.

### Kapcsolódás más modulokhoz
| Modul | Kapcsolat |
|---|---|
| Inventory | készletmozgás a gyártás és összeszerelés eseményeiből; FEFO és sorozatszám a komponensekre |
| Purchasing | komponensek utánrendelése, beszállítói átfutási idő |
| POS | eladható mennyiség; készárun a komponens-fogyasztás opcionális visszavezetése |
| Catalog | termék-típus: alapanyag, félkész, készáru; BOM verziók |
| Reports | gyártási kapacitás, selejtarány, komponens-fogyás, készletérték (gyártott és beszerzett) |
| Channels | a webshop készlete a komponensek alapján (a webshop készlet csak a szabad mennyiséget kapja) |
| Invoicing | nincs közvetlen kapcsolat; a gyártott készáru beszerzési költsége (anyag + munkabér, ha van) a riportban látszik |

### Szabályok
- **Ár és költség:** a készáru önköltsége a komponensek beszerzési árából és a rögzített gyártási költségből (opcionális) számolódik, devizában és ÁFA nélkül (a Money szabályai szerint).
- **Soronkénti visszaigazolás:** a gyártás lezárása tranzakcióban történik; ha egy komponens nem elég, a gyártás nem zárható (vagy negatív készlet a bérlő beállítása szerint, de csak naplózva és jelezve).
- **Visszavonás:** lezárt gyártás csak ellentételezéssel vonható vissza (új mozgás), nem törlődik.
- **Bérlői elkülönítés:** a BOM és a gyártási adat bérlőnként; a kötelező elkülönítési teszt kiterjed rá is.

### Döntések (2026-11-27)

| Kérdés | Döntés |
|---|---|
| Mikor kerüljön be | **2.0.0-ban.** A termék-típus mező (alapanyag, félkész, készáru) a Catalog moduljában már a 3. szakaszban bekerül. |
| Gyártási költségek | **komponensek + munkabér + rezsi.** Az önköltség a komponensek beszerzési árából, a munkabérből és a rezsiköltségből áll. Munkabér és rezsi órára vagy gyártási tételenként adható meg. |
| Eladáskori fogyasztás | **automatikus.** Ha a készárunak van BOM-ja, az eladás visszavezeti a komponensek fogyását. Bérlőnként nem kapcsolható ki, csak a termékenkénti kivétel (pl. nincs komponens-követés) lehetséges. |
| Célcsoport | **mindkettő, a beállításokban választható.** A bérlő a Beállítások → Gyártás menüpontban választja a gyártási módot: egyszerű összeszerelés (csomag, készletösszeállítás), vagy valódi gyártás (receptúra, tételes gyártás, minőségellenőrzés). A mód a munkafolyamat részletességét határozza meg, az adatmodell közös. |

**Valódi gyártás módban** többlet: receptúra-verziók, tételes gyártás (batch), gyártási lépések és időtartam, minőségellenőrzési lépés (elfogadott, selejt, újramunka), gyártási költség-elszámolás tételenként.

**Egyszerű összeszerelés módban**: egy lépés, a kész mennyiség és a komponens-fogyás rögzítése; nincs minőségellenőrzés.

### Ütemezés

A Manufacturing modul a 2.0.0-ban készül, a Purchasing (8. szakasz) mellett. A termék-típus mező már a 3. szakaszban bekerül (Catalog). Az ütemtervben: „8a. Manufacturing”.

## 25. Javaslatok a nyitott kérdésekre és a megvalósítási terv (0–2. szakasz)

Állapot: javaslat, jóváhagyásra vár. Környezet: T3 Code, Docker a B16-os gépen, nincs élő ügyfél, a pilot belső (az 1.x-es kasszával működtetett bolt).

### A. Javaslatok a 17. pont kérdéseire

| # | Kérdés | Javaslat | Indok |
|---|---|---|---|
| 5 | Modulbetöltő | saját, vékony `ModuleManager`: a modulok Composer path-csomagok, a `module.json` a leíró, a bérlőnkénti engedélyezés a Core Entitlements-én megy | az `nwidart/laravel-modules` a saját mappastruktúráját és konvencióit erőlteti rá, a bérlőnkénti engedélyezést és a `module.json` szerződését nekünk kellene ráültetni; a saját betöltő ~200–300 sor, könnyű tesztelni |
| 6 | Jogosultság-csomag | `spatie/laravel-permission`, csapat (team) módban, ahol a csapat a bérlő | érett, Laravelbe jól illeszkedik, és a szerepköröket és jogosultságokat adatbázisban tárolja; a saját megoldás újraírná; a Laravel 13-mal való kompatibilitást a 0. szakaszban ellenőrizni kell |
| 7 | Futtató | **php-fpm és nginx** a Docker image-ben; a FrankenPHP/Octane a 0. szakaszban mérendő, és csak mérés után vezetjük be | a nyilvános forrásokban nincs egyértelmű előny a FrankenPHP javára (a mérések többsége nulla vagy kicsi különbséget mutat), a php-fpm+nginx hagyományos, a csapat ismeri, és a worker módhoz az app szigorúbb állapotmentessége kell; a 2.0 kockázata így kisebb |
| 8 | NAV-adószám lekérdezés | a platform **saját technikai felhasználóval** kérdezi le regisztrációkor (a 6. pont szerint), a találatot csak a regisztrálónak mutatja, és csak a bérlő létrehozásához tárolja | a bérlőnek nincs saját NAV-kulcsa regisztrációkor; így a lekérdezés nem függ a bérlő beállításaitól; GDPR-szempontból adatfeldolgozói szerződés és adatkezelési tájékoztató kell hozzá (a 7a. szakasz) |
| 9 | Hosting | a **Contabo VPS** elegendő a stagingre és a belső pilotra; a 500 bérlős éles környezet méretét a 0. szakaszban rögzített terheléses teszt dönti el. A nagy adatforgalmú részekhez (adatbázis, objektumtár) később külön szolgáltatás jöhet | a 500 bérlő adatmennyiség, nem egyidejű terhelés; mérés nélkül nem lehet megítélni a gépigényt; a fix kimenő IP az eMAG miatt a Contabo-n is megoldható (ellenőrizni) |
| 10 | CI | **self-hosted GitHub Actions runner** a VPS-en, külön, nem root felhasználóval, izolált konténerben; csak a privát repóhoz (az `AGENTS.md` szerinti előírások szerint) | a GitHub-hosted futtatók számlázási blokkja továbbra is fennáll; a runner a privát repónál elfogadható; a belső szabályok (nincs root, nincs Docker-csoport a hoston) érvényesek |
| 11 | AI modul | **2.1** | a 2.0 már így is nagy (több mint 20 modul); az AI-hez még hiányzik a valódi kulcsos tesztelés és a valós árazás (ROADMAP); a 2.0-ban csak az AI-ra való előkészítés (esemény-napló, jogosultsági pontok) marad |
| 12 | NAV-árfolyam | **MNB árfolyam a teljesítés napján**, a bérlő beállítása szerint felülírható, de alapértelmezetten ez | a NAV-szabályok szerint a devizás számla forintértékét az MNB árfolyamával kell számolni a teljesítés napján; a könyvelővel a végleges szabályt egyeztetni kell |

Az 1–4. pontokra (külföldi számla, adózás, osztrák aláírás) a javaslat: a 0–2. szakaszban nem kell döntés, mert ezek a 13–15. szakaszok jogi és országmodul-kérdései. Könyvelő bevonásával a 2.x elején dől el.

### B. Megvalósítási terv: 0. szakasz (előkészítés)

| # | Feladat | Kész, ha |
|---|---|---|
| 0.1 | Új tár létrehozása (`fountaintrade`), alapértelmezett ág, védelmi szabályok | a tárban van az alap README és a `.gitignore`; a `main` védett |
| 0.2 | Laravel 13 váz, PHP 8.5, Inertia és Vue 3 (a hivatalos starter kit alapján, a szükséges részeket megtartva) | `composer install` és `npm run build` hibátlanul lefut Dockerben |
| 0.3 | Docker: `Dockerfile` (php-fpm, nginx), `compose.yaml` (app, mariadb, redis, mailpit, rustfs; eredetileg minio), `test` profil | `docker compose up` és `docker compose run --rm test` lefut a B16-os gépen |
| 0.4 | Laravel Boost és a saját `ft-*` skillek alapkészlete (lásd 20. pont: 8 darab) | a skillek az `.ai/skills/` alatt vannak, a Boost telepítve |
| 0.5 | Modul-váz: `modules/` mappa, a `ModuleManager` üres implementációja, egy minta modul (`Core`) `module.json`-nel és modul-`AGENTS.md`-vel | a minta modul betöltődik, és a szerződéses teszt zöld |
| 0.6 | CI: lint (Pint, PHPStan/Larastan), tesztek, architektúra-teszt (modulhatár), a `CI Gate` névvel kötelező ellenőrzés | a PR-en lefut, a self-hosted runner és a GitHub kapcsolat működik |
| 0.7 | CODEOWNERS modulonként, a `main` védelme, merge queue | egy teszt-PR átmegy a sorban |
| 0.8 | T3 Code beállítás: szálak (modulonként), worktree-stratégia, Codex és Claude Code szolgáltatók, a skill-mappa ellenőrzése | egy minta szálban az ügynök a saját worktree-ben dolgozik, és a skillek betöltődnek |
| 0.9 | Terheléses teszt-terv és az első mérés (szintetikus adat: 500 bérlő, forgalom) | a mérés eredménye a dokumentumban, és a hosting-döntés ennek alapján |
| 0.10 | Biztonsági alapok: titokkezelés (környezeti változók, nincs a naplóban), CSRF, rate limit, hibakezelő, `ft-security` skill | minden alap teszt zöld |
| 0.11 | Elfogadási feltételek és a definition of done rögzítése | a dokumentum jóváhagyva |

### C. Megvalósítási terv: 1. szakasz (Core)

| # | Feladat | Kész, ha |
|---|---|---|
| 1.1 | Bérlő (`tenants`) modell, `BelongsToTenant` trait, globális scope | a bérlő-elkülönítési teszt zöld (A nem látja B adatát, API-n és sorfeladaton át is) |
| 1.2 | Felhasználók, belépés (Fortify), e-mail megerősítés, jelszó-visszaállítás, meghívás | egy felhasználó regisztrál, megerősít, belép és meghívást küld |
| 1.3 | Szerepkörök és jogosultságok (`spatie/laravel-permission`, csapat-mód) | a jogosultsági mátrix tesztekkel lefedett |
| 1.4 | Bérlőválasztás belépés után, több bérlős felhasználó | egy felhasználó két bérlőben, váltható |
| 1.5 | Regisztráció az országgal és a 6. pont mezőivel, NAV-adószám lekérdezés | regisztrációnál előtöltés működik, kézi kitöltés is |
| 1.6 | Fordítás (en, hu), kulcs-alapú, nyelvváltás, `Intl` formázás | nincs hiányzó kulcs; a CI ellenőrzi |
| 1.7 | `Money`, ISO 4217, központi ÁFA-számító, ország- és ÁFA-törzs | a számítások tesztekkel lefedettek, kerekítés egységes |
| 1.8 | Entitlements (csomag, korlát, modul-engedélyezés) | egy modul bérlőnként be- és kikapcsolható |
| 1.9 | Audit napló és értesítési alap | a bejelentkezések és adatmódosítások naplózódnak |
| 1.10 | Belépési pontok: Website (nyilvános) és az ügyfélfelület (`/app`) | a marketing oldal nyilvános, az `/app` belépés nélkül nem érhető el |
| 1.11 | Névnapok a belépés utáni főoldalon (dashboard-widget) | a magyar nyelvben megjelenik, más nyelven nem |

### D. Megvalósítási terv: 2. szakasz (Website és Admin alap)

| # | Feladat | Kész, ha |
|---|---|---|
| 2.1 | Marketing oldalak (hu, en): főoldal, árak, funkciók, kapcsolat, ÁSZF, adatvédelem | a tartalom szerkeszthető, SEO-meta és nyelvi URL működik |
| 2.2 | Sütikezelés, adatvédelmi tájékoztató (7a. szakasz alapja) | a hozzájárulás naplózódik |
| 2.3 | Rendszergazdai felület: bérlők listája, csomagok, modulok bekapcsolása, rendszerállapot | rendszergazda kezeli a bérlőket, és 2FA-val lép be |
| 2.4 | Csomagválasztó kiegészítőkkel (Marketplace és AI jelölőnégyzet, `.90` árak) | a végösszeg helyes minden csomagnál |
| 2.5 | Kupon és Barát csomag (speciális URL, admin kapcsoló) | a kupon beváltható, a kapcsoló működik |
| 2.6 | Demo bolt (regisztráció nélkül, naponta visszaálló) | a demo bérlő létrejön és visszaáll |

### E. Ami az 1–2. szakasz után következik (csak jelezve)
- A 3. szakasz (termékek, készlet, import) indulása előtt el kell készülniük: `ft-module-scaffold`, `ft-tenancy` (saját írású), `ft-migrations`.
- A Manufacturing modul (8a) és a Purchasing (8) együtt tervezendő, a termék-típus mező a 3. szakaszban.

### F. Hiányzó, előkészítendő tételek (nem blokkolnak)
- A könyvelő és a jogász kijelölése (adózás, adatvédelem, NAV-árfolyam, ÁSZF).
- A belső pilot adatforrása: a meglévő 1.x telepítés anonimizált exportja a tesztekhez.
- A Docker-hoszt kapacitásterve a B16-os gépen (RAM, lemez), hogy a tesztek és a több párhuzamos T3 Code szál elférjen.

### G. További javaslatok
- **Definition of done** minden feladatra: kód, teszt (bérlő-elkülönítés, ha adatot érint), fordítás (ha szöveg van), modul-`AGENTS.md` frissítés, átadási napló bejegyzés.
- **Verziózás:** a 2.0.0 előtt `2.0.0-alpha.N` kiadások a belső pilotnak; a 2.0.0 akkor, ha a 3–8. szakasz kész.
- **Hiba-kategóriák a pilotban:** adatvesztés, számlázási hiba, eladási hiba, kozmetikai; ezek a 10. szakasz (pilot) feltételei lesznek.
- **Visszalépés:** a belső pilot az 1.x-en marad, amíg a 2.0 nem éri el a funkcióparitást; a két rendszer nem fut ugyanazon az adaton.

## 26. Elfogadott javaslatok és a „production először” kitétel (2026-11-27)

A 25. pont javaslatait a tulajdonos elfogadta, azzal a kitétellel, hogy **a 2.0 először a production környezetbe kerül**; a staging később, külön VPS-en válik le. Az indok: a korábbi tapasztalat (a wpcaregrid-projekt production oldala hetekig nem indult az újratelepítés miatt) szerint a telepítési út kockázata a fő kockázat, nem a stagingtől való eltérés. A kitétel miatt a telepítés, a frissítés és a visszaállítás kockázatát a production környezetben kell kezelni.

### Mi változik a tervben

| Terület | Eredeti javaslat | Elfogadott változat |
|---|---|---|
| Környezet | staging és production (később) | **egyetlen production környezet** (Contabo VPS), a staging később külön VPS |
| Helyi tesztkörnyezet | Docker a B16-os gépen | változatlan; ez nem staging, hanem fejlesztői és CI-tesztkörnyezet |
| Telepítés | első telepítés és frissítés | az első telepítés az egyetlen „telepítés”; minden további változás image-csere, soha nem újratelepítés |
| Kiadás | CI `CI Gate` után | csak `main` tag, zöld `CI Gate`, dokumentált visszaállási út |
| Új funkciók | azonnal aktívak | feature flaggal, alapból kikapcsolva; bekapcsolás külön lépés |
| Éles adatok | — | csak a belső pilot adatai, és a külső rendszerek (NAV, Számlázz.hu, WooCommerce) **tesztmódban** amíg a 0.x és 1.x tesztek nem igazolták az átjárást |

### Kompenzáló intézkedések (kötelezők a production-first miatt)

1. **Nincs újratelepítés.** Az első telepítés után minden frissítés image-csere. A telepítő parancs csak egyszer futhat le; ha újra futna, megtagadja a működést (védelem a véletlen felülírás ellen).
2. **Mentés minden kiadás előtt.** Az adatbázis- és fájl-pillanatkép a telepítés első lépése; a visszaállítást a kiadás előtt ki kell próbálni (lásd 10. pont).
3. **Kék-zöld telepítés.** Az új konténer a régi mellett indul, egészség-ellenőrzés után vált át, hiba esetén automatikus visszalépés. Ezt a 0.x szakaszban kell megépíteni, nem később.
4. **Karbantartási ablak és állapotoldal.** Minden telepítés előtt az állapotoldalon jelzés; a belső pilot tudja, mikor nincs elérhető rendszer.
5. **Feature flag alapból kikapcsolva.** Új modul (Manufacturing, Pricing, Shipping) nem aktív, amíg a tulajdonos külön be nem kapcsolja.
6. **Külső rendszerek tesztmódban.** A NAV-kapcsolat a sandboxban, a Számlázz.hu és a WooCommerce tesztfiókkal, amíg a 5. és 9. szakasz tesztjei nem zöldek. Éles számla csak ezután.
7. **Belső pilot első.** Egyetlen, belső bérlő fut a production-ön a 1–5. szakasz alatt; az első valós ügyfél csak a 10. szakasz (pilot) után.
8. **Visszaállítási próba havonta** és az első éles telepítés előtt.
9. **Telepítési napló és riasztás.** Minden kiadás eredménye, időtartama és visszalépése naplózott; sikertelen telepítésnél értesítés.

### A 0. szakasz módosításai (25. pont, B. táblázat)
- **0.3** Docker: az éles compose-fájl és a helyi tesztkörnyezet külön fájl (nem azonos).
- **0.6** CI: a telepítés csak zöld `CI Gate`-tel és tag-gel indítható.
- **Új 0.12:** kék-zöld telepítő és automatikus visszalépés (kötelező).
- **Új 0.13:** mentés és visszaállítás próba; az első éles telepítés feltétele.
- **Új 0.14:** feature flag rendszer (Laravel Pennant vagy saját, a Core-ban).
- **Új 0.15:** contract-migrációk (10. pont, „Expand és contract migrációk”): contract mappa, `UnusedSince`, az `ft:migrate` contract fázisa, visszalépési határ, kompatibilitási próba a CI-ben, `ft-migrations` skill frissítése.

### Mikor jön a staging
A staging külön VPS, a következő esetekben: (a) az első fizető ügyfél előtt, vagy (b) a 2.0.0 kiadása előtt, amelyik előbb van. Addig a helyi Docker a B16-os gépen a tesztkörnyezet.

### Nyitott, a tulajdonosé
1. A belső pilot bérlője: az 1.x-es bolt átállási idővonala (az 1.x-en marad, amíg a 2.0 nem éri el a paritást).
