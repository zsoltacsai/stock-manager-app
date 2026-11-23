# FountainTrade – felhős és moduláris architektúra terve

Állapot: elfogadott irány, 2026-11-23 (az offline szabályokat és az ütközés-kezelést is elfogadta a megrendelő). A nyitott döntések a végén vannak. Az `AGENTS.md` erre hivatkozik.

## Célok

1. A jelenlegi helyi app felhős, több-bérlős szolgáltatássá alakul.
2. Moduláris felépítés, hogy új funkció vagy frissítés a lehető legkevésbé ütközzön a meglévő kóddal, és Claude és Codex párhuzamosan is dolgozhasson.
3. A pénztár offline is működjön (internet-kiesés közben is lehessen eladni).
4. Az átállás lépcsőzetes legyen, és minden lépés után az app használható maradjon.

## Alapelv: moduláris monolit

Egyetlen alkalmazás és egyetlen üzemeltetett környezet, belül szigorúan elválasztott modulokkal. Ez az 500 ügyfeles méretnél egyszerűbb és olcsóbb, mint a mikroszolgáltatás, és a modulhatárok később is szétvághatók.

### Modulok

| Modul | Feladata |
|---|---|
| Core | bérlők, felhasználók, szerepkörök, belépés, beállítások, csomagok és jogosultságok (entitlement) |
| Catalog | termékek, kategóriák, képek (WebP), vonalkódok |
| Inventory | készlet, telephelyek, beszerzés, leltár |
| Sales | kassza, eladás, nyugta, visszárú, napi zárás |
| Customers | ügyféllista, törzsvásárlói rendszer (pont, kupon, szint, ajándékkártya) |
| Invoicing | Számlázz.hu kapcsolat |
| ReceiptData | NAV nyugtaadat-szolgáltatás (összesítő export, M2M) |
| Channels | csatlakozók: WooCommerce, Allegro, eMAG, Pepita, foodora |
| Reports | kimutatások |
| Notifications | értesítések, alacsony készlet |
| Backup | adatmentés, export, visszaállítás |
| Billing | előfizetés, csomagváltás, számlázás az ügyfelek felé |

### Szabályok, amelyek az ütközést csökkentik

- **Modulonként egy mappa**: saját útvonalak, szolgáltatások, migrációk, tesztek, nézetek és JS/CSS. Egy feladat egyetlen modult érint.
- **Nyilvános felület**: egy modul csak a másik modul `Contracts` (interfész) osztályait hívhatja, a másik táblájához és belső osztályaihoz nem nyúl.
- **Események**: a modulok egymást eseményekkel értesítik (`ProductUpdated`, `StockChanged`, `SaleCompleted`, `OrderReceived`). A Channels modul például a `StockChanged` eseményre iratkozik fel, a Sales nem tud a Channels-ről.
- **Modul-leíró** (`module.json`): név, verzió, függőségek, jogosultságok, melyik csomagban érhető el.
- **Táblák előtaggal** (`catalog_products`, `inventory_stock`), így a modul adata egyértelműen elkülönül.
- **Migrációk modulonként és időbélyeggel**. A jelenlegi, egyetlen lineáris `SCHEMA_VERSION` lánc (`Database.php`, jelenleg a 38. verzió) párhuzamos munkánál biztosan ütközik, ezt le kell cserélni.
- **A `Database.php` szétbontása**: ez ma a legnagyobb közös fájl, a modulokba kell szétosztani (repository osztályok).
- **Feature flag**: új funkció kapcsolóval kerül be, így a kiadás és a bekapcsolás szétválik.
- **Szerződéses tesztek** a modulhatárokon: ha egy modul változik, a Contract tesztek jelzik a törést.
- **Frontend**: továbbra is sima HTML, CSS és JS, de modulonként külön ES-modul, közös tervezési tokenekkel (CSS változók).

## Bérlőkezelés (multi-tenancy)

- **Közös adatbázis, `tenant_id` minden táblában.** 500 ügyfélnél ez az egyszerűbb és olcsóbb üzemeltetés.
- A `tenant_id` szűrést központi helyen kell kikényszeríteni (globális lekérdezés-szűrő), nem lekérdezésenként kézzel.
- Összetett indexek: `(tenant_id, ...)`.
- **Bérlő-elkülönítési tesztek**: minden modulnál teszt, hogy az A bérlő nem láthatja a B bérlő adatát.
- Fájlok (képek, exportok) bérlőnként külön előtag alatt.
- Titkok (Számlázz.hu, WooCommerce, marketplace kulcsok) titkosítva, bérlőnként.
- Később, nagy ügyfélnél lehetőség van kiemelni külön adatbázisba.

## Felhasználók és belépés

- A mostani alkalmazás-jelszó és PIN-kódos dolgozói modell helyett (`src/Auth.php`, `staff.php`): bérlőhöz kötött felhasználók, szerepkörök (tulajdonos, vezető, pénztáros), meghívás e-mailben.
- Pénztárosoknak gyors PIN-es belépés a kasszán.
- Opcionális kétlépcsős azonosítás a tulajdonosnak.
- API-tokenek eszközökhöz (nyomtató-segéd, szinkron).
- A mostani biztonsági modell elvei maradnak: minden adat és művelet kizárólag az API-n keresztül érhető el, CSRF, rate limit, XSS-védelem, a nyugta QR titkos tokenje.

## Technológia

| Terület | Javaslat | Megjegyzés |
|---|---|---|
| Nyelv | PHP 8.5 (minimum, döntve) | ez alatti verziót nem támogatunk; a Laravel 13 támogatja (8.3–8.5) |
| Keretrendszer | Laravel (döntve) | sor, ütemező, belépés, migráció, tesztelés |
| Adatbázis | MariaDB/MySQL éles, SQLite fejlesztéshez | a két séma ma is együtt él |
| Sor és ütemező | Redis és worker | marketplace-szinkron, nagy exportok, ismétlődő feladatok |
| Képek | S3-kompatibilis objektumtár, származtatott méretek és formátumok | tárhelykeret bérlőnként, lásd "Képkezelés" |
| Környezet | Docker (PHP 8.5 image), fejlesztésben és üzemben is | minden fejlesztő és a Codex is ugyanazt a konténert használja; a gazdagépen nem kell PHP |
| Hosting | EU régió, fix kimenő IP, pillanatkép (snapshot) funkció | az eMAG IP-címet kér, a snapshot nem helyettesíti az adatbázis-mentést |
| Védelem | HTTPS, WAF (pl. Cloudflare), hibafigyelés, rendelkezésre állás figyelése | |
| Mentés | napi adatbázis-mentés és külső másolat, visszaállítási próba | |
| Frontend | Vue 3 és Vite, Inertia a vezérlőpulthoz, külön PWA a kasszához | lásd "Frontend" |
| Üzembe helyezés | konténer (Docker), CI/CD | |

## Offline működés (kassza)

- A kassza PWA: service worker és IndexedDB.
- Az eladás helyben, **egyedi azonosítóval** (UUID) keletkezik, és sorba kerül a szerver felé. A szerver az azonosító alapján idempotensen fogadja, így az ismételt küldés nem duplikál.
- Nyugtaszám: eszközönként külön számtartomány, hogy az offline eladások ne ütközzenek.
- Készletet a szerver számol, az offline eladás a visszatérés után esemény (`StockChanged`) lesz.
- Offline időben a NAV nyugtaadat és a Számlázz.hu számla késleltetve megy ki, ezt a modulnak kezelnie kell (3 napos határidő a nyugtaadatnál).

## Offline szabályok

### Időkorlát
- Internetkapcsolat nélkül a kassza legfeljebb **12 óráig** enged új eladást (alapérték, a szerver adja a beállítást, bérlőnként módosítható).
- Az idő a **legutóbbi sikeres szinkronizálástól** számít. Ezt a kliens a szinkronizáláskor kapja és tárolja, és a mérés ne csak az eszköz órájára épüljön: ha az óra visszafelé ugrik, vagy a különbség gyanús, az eladás zárolva marad, amíg a szinkron meg nem történik.
- Figyelmeztetések: a kapcsolat megszakadásakor sárga jelzés, a határ előtt 2 órával és 30 perccel pirosra váltó számláló.
- A határ elérésekor az **új eladás letiltódik**, a felület kiírja: "Az eladáshoz internetkapcsolat szükséges a szinkronizáláshoz." A már rögzített eladások nem vesznek el, a sor megtekinthető és nyomtatható, és a kapcsolat visszatértekor azonnal szinkronizál.
- A korlát a nyugtaadat 3 napos határidejét is védi: a szerver az adatot a szinkron után küldi a NAV felé. A pontos jogi értelmezést a könyvelővel kell megerősíteni.

### Ütközések kezelése
Alapelv: **az eladás tény, soha nem utasítjuk el készlethiány miatt.** A készlet mozgások (események) összegéből áll elő, nem felülírt szám, ezért két eszköz egyidejű csökkentése nem írja felül egymást.

| Helyzet | Szabály |
|---|---|
| Készlet kevesebb a kelleténél | Az eladás megtörténik, a készlet negatívba mehet. A termék bekerül a "Készlet-eltérés" listára, és értesítés megy. A rendezés leltári korrekcióval történik (az is mozgás). |
| Ugyanaz az eladás kétszer érkezik | A kliens által adott egyedi azonosító (UUID) alapján a szerver egyszer rögzíti. |
| Nyugtaszám | Eszközönként külön számtartomány (eszközkód előtag), nincs ütközés. |
| Ár változott offline időben | A nyugta a rögzítéskori árat tartja (az eladás ár-pillanatképet tárol), a szerver nem árazza újra. |
| Eszköz órája téves | A kliens- és a szerveridő is tárolódik, nagy eltérésnél jelzés. |
| Termék- és ügyféladat szerkesztése | Offline módban csak olvasható. Szerkesztés csak online. |
| Pontgyűjtés | Offline is jóváíródik, a pontegyenleget a szerver számolja a szinkron után. |
| Pont-, kupon- és ajándékkártya-beváltás | Az első verzióban offline **nem engedélyezett**, mert egyszer használatos érték két eszközön is beváltható lenne. |
| Visszárú | Az első verzióban csak online. |
| Leltár | Csak online. |
| Webshop vagy marketplace rendelés közben fogyott a készlet | Biztonsági tartalék: a csatornákra a készletből levonjuk a tartalékot (fix darabszám vagy százalék), és a küszöb alatt a csatorna felé 0 készlet megy. A beérkezett, nem teljesíthető rendelést megjelöljük, és értesítést küldünk. |

### Szinkron sorrend
- A kliens az eladásokat az eszköz sorrendjében küldi, a szerver tranzakcióban dolgozza fel.
- A hibás vagy elutasított elemet a kliens nem dobja el, hanem "ellenőrzésre vár" állapotban megtartja, és a felületen jelzi.

## Nyomtatás

A felhő nem éri el a bolti nyomtatót. Két lehetőség, a végleges döntés nyitott:
1. Böngészőből induló nyomtatás (kényelmes, kevésbé pontos).
2. Kis helyi segédprogram (ESC/POS), amely tokennel kapcsolódik a felhőhöz.

## API

- Verziózott, JSON alapú: `/api/v1/...`.
- Egységes hibaformátum, lapozás, idempotencia-kulcs az eladásnál.
- OpenAPI leírás, ebből dokumentáció és a tesztek alapja.

## Csatlakozók (Channels modul)

- Közös interfész: `pushProducts`, `pushPriceStock`, `pullOrders`, `ackOrder`, `pullReturns`.
- Két irányú szinkron a WooCommerce-szel: a készlet **eseményként** (növekedés/csökkenés) megy, nem abszolút értékként. Minden mezőnek kijelölt forrása van, ütközésnél időbélyeg és napló.
- Hibakezelés: újrapróbálás exponenciális várakozással, 429 kezelése, hibasor a felületen.
- Csak a Marketplace csomagban aktív, a bérlő csomagja alapján.

## Képkezelés

- Minden feltöltött képből egy **mester** példány marad (eredeti, vagy jó minőségű JPEG), a csatornák és a megjelenítés **származtatott** méreteket és formátumokat kapnak.
- Alapértelmezett származtatott forma: WebP (a legtöbb marketplace elfogadja).
- Csatornánként állítható formátum: a **Pepita JPG-t kér**, ezért a Channels modul a Pepita feedhez JPG változatot állít elő és tölt fel.
- A származtatott változatok igény szerint, a sorban készülnek, és tárhelykeretbe számítanak. A mester példányt ezért a tárhelykeret számításánál külön kell kezelni.
- Új csatorna felvételekor a képkövetelményeket (formátum, méret, súly, darabszám) a csatlakozó írja le, nem a Catalog modul.

## Frontend

Két réteg, egy közös tervezési rendszerrel:

1. **Vezérlőpult** (katalógus, készlet, ügyfelek, jelentések, beállítások, csatornák): **Inertia és Vue 3** (Vite). Laravelhez kész, a modulok a saját oldalaikat hozzák, és nincs külön API-réteg minden képernyőhöz.
2. **Kassza**: külön **Vue 3 PWA** (saját Vite belépési pont), offline-first. Service worker (Workbox) az alkalmazás betöltéséhez, IndexedDB (Dexie) a termékekhez, árakhoz és az eladási sorhoz. Az offline szinkron réteget érdemes TypeScriptben írni, mert itt a hibák a legdrágábbak.

Miért Vue, és miért nem a mostani sima JS:
- A kassza offline működése valódi kliensoldali alkalmazást igényel, a szerveren renderelt oldalak nem elégségesek.
- A Vue sablonja HTML-szerű, és a stílus a komponens mellett marad, ami HTML/CSS háttérrel kényelmes. A React is megfelelne, a döntés ízlés kérdése.
- Egy keretrendszer a vezérlőpulton és a kasszán is, így a komponensek (gomb, tábla, modal) közösek.

Stílus:
- Marad a saját CSS, CSS változókkal (sötét és világos téma, a mostani zöld színek). Nem javaslok Tailwindet, mert a mostani stílusrendszer már kész, és jól kézben tartható.
- Modulonként külön stíluslap, a közös tokenek egy alapfájlban.
- A kód megjegyzés nélkül íródik.

## Hosting szempontok

- EU régió, fix (nem változó) kimenő IPv4 az eMAG miatt.
- Pillanatkép (snapshot) funkció: gyors visszaállításhoz és frissítés előtti biztonsághoz. **A snapshot nem adatbázis-mentés**: az adatbázisról külön, rendszeres mentés kell, külső helyre másolva, és a visszaállítást ki kell próbálni.
- Külön kezelhető objektumtár a képeknek, bővíthető háttértár, kiszámítható költség.
- A kasszának az offline mód miatt a szolgáltatás kiesése nem állítja meg az eladást, de a szinkron és a csatornák igen, ezért legyen figyelés és riasztás.

## Átállási terv

| Szakasz | Tartalom | Kimenet |
|---|---|---|
| 0. Alapok | a helyi, javított kód lesz az alap, a chat másolat egyeztetése, Git a projektre | egy hiteles kódbázis |
| 1. Rendbe tétel | Composer és automatikus osztálybetöltés, `Database.php` szétbontása modulokba, tesztek az eladás, visszárú és kedvezmények folyamatára | ugyanaz a működés, tiszta szerkezet |
| 2. Bérlő és belépés | `tenant_id`, felhasználók, szerepkörök, regisztráció, elkülönítési tesztek | több ügyfél egy rendszerben |
| 3. Üzemeltetés | konténerek, CI/CD, MariaDB, Redis, objektumtár, mentés, hibafigyelés, fix IP | pilot indulhat (5–20 ügyfél) |
| 4. Kassza | offline mód, nyomtatás, nyugtaadat (összesítő export, M2M) | éles bolti használat |
| 5. Channels | WooCommerce kétirányú szinkron, majd Allegro, eMAG, Pepita | Marketplace csomag |
| 6. Billing | csomagok, tárhelykeret, előfizetés, számlázás | fizető ügyfelek |

Minden szakasz végén működő, kipróbálható állapot kell, és az `AGENTS.md` átadási naplóját frissíteni kell.

## Csapatmunka: Claude és Codex

- Egy feladat egy modul, egy ág (branch).
- A modul `Contracts` változtatása külön, előre jelzett feladat.
- Migrációt ne két ágon egyszerre ugyanabban a modulban kezdjen valaki.
- Minden munkamenet végén bejegyzés az `AGENTS.md` naplójába: mit érintett, mi van kipróbálva, mi a következő lépés.

## Döntések

| Téma | Döntés |
|---|---|
| Keretrendszer | Laravel |
| Bérlő-modell | közös adatbázis, `tenant_id` |
| Offline kassza | az első verzióban benne van (az eladás nem eshet ki szolgáltatói kimaradás esetén) |
| Nyomtatás | böngészőből |
| Frontend | Inertia és Vue 3 a vezérlőpulton, külön Vue PWA a kasszán, saját CSS |
| Képek | WebP alapértelmezetten, Pepitához JPG |
| PHP verzió | 8.5 minimum |
| Hosting | kiválasztás folyamatban, szempont a snapshot funkció és a PHP 8.5 elérhetősége |

## Nyitott pontok

1. **Hosting szolgáltató** kiválasztása (EU régió, fix IP, snapshot, objektumtár).
2. **Offline nyugta jogi háttere**: a 12 órás korlát és a helyi számozás megfelelősége, a könyvelővel megerősítendő.
3. **Biztonsági tartalék mértéke** a csatornákon (fix darab vagy százalék), a pilot tapasztalataiból.
4. **Ár és ÁFA**: későbbre halasztva.
