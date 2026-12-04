# Logboek SpeedyPacket

Wat er per dag aan de code is veranderd, nieuwste dag bovenaan. Per wijziging: wat, waarom en welke bestanden.

---

## 4 december 2026

### 1. Code ingeleverd op GitHub (opdracht 3.2)

- Alle wijzigingen gecommit en naar `main` gepusht op https://github.com/Aart-Verschuure/SpeedyPacket.
- `~$*` (tijdelijke Word-lockbestanden) toegevoegd aan `.gitignore`.
- Nieuw document `docs/opdracht-3.2-code-archivering.docx`: hoe de code gearchiveerd is en waar die te vinden is.

### 2. CI weer groen na het inleveren

- **Probleem:** de GitHub Actions-check faalde op opmaak (`resources/css/app.css` en drie modules in `resources/js/modules/`) en op lint-waarschuwingen over promises zonder afhandeling.
- **Oplossing:** opmaak hersteld met `npm run check:fix`; `void` gezet voor de dynamische imports in `resources/js/app.js` en voor `scanFrame()` in `resources/js/modules/scanner.js`. Geen verandering in gedrag.
- Bestanden: `resources/css/app.css`, `resources/js/app.js`, `resources/js/modules/appearance.js`, `resources/js/modules/price-calculator.js`, `resources/js/modules/ui.js`, `resources/js/modules/scanner.js`, `.gitignore`.

### 3. Voorkant omgezet van React naar Blade

- **Waarom:** de pagina's waren geschreven in React (TypeScript) en via Inertia aan Laravel gekoppeld. Dat is lastig uit te leggen. Nu is elke pagina een gewone Blade-view (`.blade.php`) die de controller met `view()` teruggeeft. Wat de controller meegeeft, is in de view direct een PHP-variabele.
- **Pagina's:** alle pagina's staan nu in `resources/views/` met dezelfde mapindeling als de routes (`packages/index.blade.php`, `dc/show.blade.php`, `auth/login.blade.php`, `settings/security.blade.php`, enzovoort). De homepagina is `welcome.blade.php`.
- **Layouts en onderdelen:** Blade-componenten in `resources/views/components/`: `layouts/base` (de `<head>`), `layouts/site` (menu per rol, gebruikersmenu, kruimelpad), `layouts/auth`, `layouts/settings`, plus kleine onderdelen zoals `<x-icon>`, `<x-status-badge>`, `<x-delivery-fields>` en `<x-toast>`. De Lucide-iconen staan als losse SVG-bestanden in `resources/icons/`.
- **Formulieren:** gewone HTML-formulieren met `@csrf` en `@method`. Fouten komen uit `$errors` (`<x-input-error>`) en oude invoer uit `old()`. Meldingen gaan via `session()->flash('toast', ...)` in plaats van `Inertia::flash`.
- **JavaScript:** alleen nog voor wat in de browser moet gebeuren, als kleine modules in `resources/js/modules/`: prijs berekenen, QR-scanner, verkeerskaart, passkeys, de chatbot, weergave (licht/donker) en `ui.js` (menu's, bevestigen voor verwijderen, kopiëren, velden tonen/verbergen). `app.js` laadt een module alleen als de pagina erom vraagt (via een `data-`attribuut).
- **Tweestapsverificatie:** de instelpagina laat na het aanzetten de QR-code en sleutel direct zien (de server maakt ze). Na een foute code blijft de QR-code staan. Herstelcodes staan in een uitklapblok.
- **Opgeruimd:** React, Inertia, Wayfinder, TypeScript en de Radix-onderdelen zijn uit `package.json` en `composer.json` gehaald. `HandleInertiaRequests`, `config/inertia.php`, `tsconfig.json`, `resources/views/app.blade.php` en alle `.tsx`/`.ts`-bestanden zijn weg. De controle `npm run types:check` is uit `composer ci:check` gehaald, want er is geen TypeScript meer.
- **Tests:** `assertInertia` bestaat niet meer. Een kleine hulpklasse `tests/Support/AssertableView.php` doet dezelfde controles op de gegevens van de Blade-view (`component`, `has`, `where`, `missing`), zodat de tests bijna niet hoefden te veranderen. Eén test controleert nu dat `twoFactorEnabled` `false` is als 2FA uitstaat, in plaats van dat de waarde ontbreekt.
- Bestanden o.a.: alle controllers in `app/Http/Controllers/` (Inertia → `view()`), `app/Providers/FortifyServiceProvider.php`, `app/Http/Controllers/Settings/SecurityController.php`, `app/Http/Middleware/EnsureTwoFactorIsEnabled.php`, `bootstrap/app.php`, `routes/web.php`, `routes/settings.php`, `vite.config.ts`, `package.json`, `composer.json`, `resources/views/**` (nieuw), `resources/js/app.js`, `resources/js/modules/chatbot.js` (nieuw), `resources/js/modules/passkeys.js` (nieuw), `resources/css/app.css`, `app/Support/Format.php`, `config/contact.php`, `tests/Support/AssertableView.php` (nieuw), `tests/TestCase.php` en de feature-tests.

### 4. Beheerder: gebruikers sorteren op gedeactiveerd

- Op de gebruikerspagina van de beheerder staat naast het zoekveld en de rol een keuzelijst "Sorteren": op naam (standaard), **Gedeactiveerd eerst** of **Actief eerst**. Binnen elke groep blijft de volgorde op naam.
- De keuze staat in de URL (`?sorteer=gedeactiveerd`) en blijft staan bij het bladeren en samen met zoeken en het rolfilter.
- In de query: `orderByRaw('deactivated_at is null')`. Dat is 0 voor gedeactiveerde en 1 voor actieve accounts, dus gedeactiveerde komen eerst.
- Nieuwe test die alle drie de volgordes controleert.
- Bestanden: `app/Http/Controllers/UserController.php`, `resources/views/admin/users/index.blade.php`, `tests/Feature/UserAccessTest.php`.

**Stand aan het eind van de dag:** opmaak, lint, Pint, PHPStan en alle 164 tests slagen.

---

## 3 december 2026

### 1. Bug: "This action is unauthorized" na uitschrijven aan een koerier

- **Probleem:** een magazijnmedewerker scande een pakket, zette het klaar en schreef het uit aan een koerier. Daarna kreeg hij de melding "This action is unauthorized".
- **Oorzaak:** het uitschrijven zelf lukte wel. Daarna stuurde de app de medewerker terug naar de pakketpagina, en die controleert of het pakket bij zijn centrum hoort. Dat was zo als het pakket in het rek lag, het bezorgadres in een provincie van het centrum lag of de koerier bij het centrum hoorde. Na het uitschrijven ligt het pakket niet meer in het rek. Ging het naar een andere provincie en hoorde de koerier bij een ander centrum, dan klopte geen van de drie regels meer en kreeg de medewerker een 403.
- **Oplossing:** er is een vierde regel bijgekomen: een pakket hoort ook bij een centrum als een medewerker van dat centrum het heeft verwerkt (volgens de statusgeschiedenis). Die regel staat in `hasPackage()` en ook in de query `inDistributionCenter()`, zodat het pakket ook onder het filter "Bij koerier" blijft staan.
- Nieuwe test voor precies dit geval: een pakket voor Zeeland, in Utrecht uitgeschreven aan een koerier van DC Middelburg.
- Bestanden: `app/Models/distribution_center.php`, `app/Models/package.php`, `tests/Feature/DistributionCenterTest.php`.

### 2. Verzender: zendingen filteren op bezorgdatum en status

- **Wens van de klant:** in de tabel "Mijn zendingen" kon je alleen zoeken op trackingcode, naam en plaats. De klant wilde ook kunnen filteren op datum en op status.
- **Bezorgdatum:** een datumveld met kalender (`datum`). Je ziet dan alleen de zendingen met die bezorgdatum. Een ongeldige datum in de URL wordt genegeerd.
- **Status:** een keuzelijst met alle 15 statussen, in de volgorde van de fases (van "Besteld" tot "Bezorgd").
- De filters werken samen met het zoekveld en blijven staan bij het bladeren door de pagina's. Er is een knop "Wissen" om alle filters weg te halen.
- Nieuwe test: filteren op datum, op status, op beide samen en met een ongeldige datum.
- Bestanden: `app/Http/Controllers/PackageController.php`, `resources/js/pages/packages/index.tsx`, `tests/Feature/PackageTest.php`.

### 3. Retourlabel: datum van de retouraanmelding

- **Wens:** op het retourlabel (het deel dat op de doos geplakt wordt) moet de datum van de retouraanmelding staan.
- Onder de retourcode staat nu "Retour aangemeld op: …". Is er nog geen retour aangemeld, bijvoorbeeld bij de bon die de verzender in het pakket stopt, dan komt er een lege regel om de datum zelf in te vullen.
- Gecontroleerd dat de retourbon nog op één A4-pagina past.
- Nieuwe test: de datum staat op het label (en niet alleen bovenaan de bon), en zonder aanmelding staat er een lege regel.
- Bestanden: `resources/views/labels/retour-slip.blade.php`, `tests/Feature/ReceiverTest.php`.

### 4. Testdata: 2 distributiecentra, 2 koeriers, 2 magazijnmedewerkers en extra pakketten

- **Wens:** minder centra en medewerkers in de testdata, en meer pakketten om mee te testen.
- **Centra:** van 6 naar 2. DC Utrecht verwerkt het noorden en oosten (Utrecht, Noord-Holland, Flevoland, Gelderland, Overijssel, Drenthe, Groningen, Friesland), DC Middelburg het zuiden en westen (Zeeland, Zuid-Holland, Noord-Brabant, Limburg).
- **Medewerkers:** koeriers Kees (`koerier`, Utrecht) en Gerrit (`gerrit`, Middelburg), magazijnmedewerkers Mehmet (`magazijn`, Utrecht) en Mila (`magazijn2`, Middelburg). De andere 4 koeriers en 4 magazijnmedewerkers zijn verwijderd.
- **Pakketten:** 13 nieuwe voorbeeldpakketten, verdeeld over beide centra en over alle fases (besteld, onderweg naar het DC, in het rek, klaargezet, bij de koerier, bezorgd).
- **Daarna nog 12 pakketten:** elke koerier een volle rit (2 pakketten naar de klant en 1 naar het verzamelpunt, nu 5 open pakketten per koerier) en elk centrum 3 extra pakketten in het rek. In de seeder krijgt een pakket op "naar verzamelpunt" nu ook een rit van de koerier; voorheen gebeurde dat alleen bij "onderweg naar de klant". Elke set voorbeeldpakketten heeft een eigen controle, zodat een nieuwe set ook in een bestaande database komt en opnieuw draaien niets dubbel aanmaakt.
- **Lokale database:** eerst een back-up gemaakt. Ritten en statusgeschiedenis van de verwijderde koeriers en medewerkers zijn overgezet op de blijvers, want anders zouden ze door de database (cascade) mee verwijderd worden.
- De seeders zijn aangepast, zodat een nieuwe database dezelfde opzet krijgt. De demo-gebruikers worden nu op gebruikersnaam of e-mail gezocht, zodat een bestaand account niet dubbel wordt aangemaakt.
- Tests aangepast: twee centra die samen alle provincies bedienen, en het verkeer voor de koerier van Middelburg (nu 4 provincies).
- Bestanden: `database/seeders/DistributionCenterSeeder.php`, `database/seeders/DistributionCenterStaffSeeder.php`, `database/seeders/DemoUserSeeder.php`, `database/seeders/DemoPackageSeeder.php`, `tests/Feature/DistributionCenterTest.php`, `tests/Feature/CourierTest.php`.

### 5. Koerier: verkeersinformatie op een eigen pagina

- **Wens:** de verkeersinformatie niet meer onder de rit, maar op een aparte pagina.
- Nieuwe pagina **Verkeersinformatie** (`/koerier/verkeer`) met de kaart en de meldingen per provincie. In het menu van de koerier staat nu "Mijn rit", "Scannen" en "Verkeersinformatie".
- "Mijn rit" toont alleen nog de pakketten (te bezorgen en naar het verzamelpunt). De verkeersgegevens worden daar ook niet meer opgehaald, dus de pagina laadt sneller.
- In de controller halen beide pagina's de open pakketten van de koerier via dezelfde hulpfunctie op (`openPackages()`).
- De verkeerstests gebruiken nu de nieuwe pagina. Een nieuwe test controleert dat het verkeer niet meer op "Mijn rit" staat en dat alleen koeriers de pagina kunnen openen.
- Bestanden: `app/Http/Controllers/CourierController.php`, `routes/web.php`, `resources/js/pages/courier/traffic.tsx` (nieuw), `resources/js/pages/courier/index.tsx`, `resources/js/layouts/site-layout.tsx`, `tests/Feature/CourierTest.php`.

**Stand:** `composer ci:check` gaat goed op opmaak, lint en typecheck; PHPStan liep daarin tegen de standaard geheugenlimiet van 128 MB aan en is los gedraaid met 1 GB (0 fouten). Alle 163 tests slagen.

---

## 2 december 2026

### 1. Comments ingekort

- 42 lange comments in 31 bestanden korter gemaakt, zonder dat de uitleg verloren ging (174 regels eruit, 92 erin).
- De `@property`- en `@return`-regels zijn blijven staan, want die heeft PHPStan nodig.
- Bestanden o.a.: `app/Models/package.php`, `app/Services/PickupPointService.php`, `app/Services/TrafficService.php`, `app/Http/Controllers/DistributionCenterController.php`, de seeders en migraties, `resources/js/pages/scan.tsx`.

### 2. Koeriers: elk centrum kan elke koerier kiezen

- Bij het uitschrijven van een pakket staan nu **alle** koeriers in de keuzelijst, niet alleen die van het eigen centrum. Achter de naam staat bij welk centrum de koerier hoort.
- Een centrum hoeft geen eigen koerier meer te hebben, alleen een magazijnmedewerker (`REQUIRED_STAFF`).
- 6 van de 12 koeriers uit de database gehaald (Almere, Amsterdam, Arnhem, Assen, Leeuwarden, Venlo). Die hadden geen ritten, logs of taken.
- De seeder maakt geen koerier per centrum meer aan, alleen voor Groningen, Zwolle, Utrecht en Eindhoven.
- Bestanden: `app/Http/Controllers/DistributionCenterController.php`, `app/Models/distribution_center.php`, `database/seeders/DistributionCenterStaffSeeder.php`, `resources/js/pages/dc/show.tsx`, `tests/Feature/DistributionCenterTest.php`, `tests/Feature/AdminTest.php`.

### 3. CI weer groen

- Opmaakfouten opgelost in `resources/js/pages/pickup-points/index.tsx` en `resources/js/pages/welcome.tsx` (daar faalde `composer ci:check` op).
- Bug in `DemoPackageSeeder` opgelost: die maakte maar 3 van de 13 voorbeeldpakketten. Hij keek of de webwinkel al pakketten had, maar de pakketten van Sanne telden daar ook bij.
- Bestand: `database/seeders/DemoPackageSeeder.php`.

### 4. Verkeerskaart voor de koerier

- Op "Mijn rit" staat een kaart (Leaflet + OpenStreetMap) met de verkeersmeldingen van het NDW als gekleurde stippen: rood = file/ongeval, oranje = obstakel, geel/oranje = afsluiting/werkzaamheden. Tik op een stip voor de details.
- De kaart zoomt in op het rayon van de koerier. De backend stuurt daarvoor per provincie de grenzen mee.
- Leaflet wordt alleen geladen op deze pagina, zodat andere pagina's niet trager worden.
- Nieuwe npm-pakketten: `leaflet`, `react-leaflet`, `@types/leaflet`.
- Bestanden: `resources/js/components/traffic-map.tsx` (nieuw), `resources/js/lib/traffic.ts` (nieuw), `resources/js/pages/courier/index.tsx`, `app/Http/Controllers/CourierController.php`, `tests/Feature/CourierTest.php`.

### 5. Distributiecentra: van 12 naar 6, elk 2 provincies

- 6 centra verwijderd: Leeuwarden, Assen, Almere, Amsterdam, Gouda en Venlo.
- Elk overgebleven centrum bedient 2 provincies:

    | Centrum       | Provincies             |
    | ------------- | ---------------------- |
    | DC Groningen  | Groningen, Friesland   |
    | DC Zwolle     | Overijssel, Drenthe    |
    | DC Arnhem     | Gelderland, Flevoland  |
    | DC Utrecht    | Utrecht, Noord-Holland |
    | DC Middelburg | Zeeland, Zuid-Holland  |
    | DC Eindhoven  | Noord-Brabant, Limburg |

- Nieuwe kolom `provinces.distribution_center_id`: welk centrum de pakketten voor die provincie verwerkt.
- Welke pakketten bij een centrum horen, de retourbon en het rayon van de koerier gebruiken nu die kolom.
- De helft van de magazijnmedewerkers verwijderd (de 6 van de weggehaalde centra). Koerier Gerrit is van Gouda naar Middelburg verplaatst.
- Bestanden: `database/migrations/2026_12_02_100001_add_distribution_center_to_provinces_table.php` (nieuw), `app/Models/distribution_center.php`, `app/Models/province.php`, `app/Models/package.php`, `app/Http/Controllers/CourierController.php`, `app/Http/Controllers/RetourController.php`, `app/Http/Controllers/DistributionCenterStaffController.php`, `database/seeders/DistributionCenterSeeder.php`, `tests/Feature/DistributionCenterTest.php`, `tests/Feature/CourierTest.php`.

### 6. Beheerder: accounts (de)activeren en 2FA resetten

- **Deactiveren:** de gebruiker kan niet meer inloggen en wordt bij zijn volgende klik uitgelogd. Er wordt niets verwijderd. Je kunt jezelf niet deactiveren, en ook niet de laatste actieve magazijnmedewerker van een centrum.
- De melding "account gedeactiveerd" komt pas na een goed wachtwoord, zodat niet te raden is welke accounts bestaan.
- Gedeactiveerde koeriers staan niet meer in de keuzelijst; gedeactiveerde magazijnmedewerkers krijgen geen taken.
- **2FA resetten:** sleutel en herstelcodes worden gewist, de gebruiker stelt 2FA opnieuw in bij de volgende login.
- Op de bewerkpagina een blok "Toegang" met knoppen en een bevestigingsvenster. In de lijst staat het label "Gedeactiveerd".
- Bestanden: `database/migrations/2026_12_02_100002_add_deactivated_at_to_users_table.php` (nieuw), `app/Http/Middleware/EnsureUserIsActive.php` (nieuw), `app/Providers/FortifyServiceProvider.php`, `bootstrap/app.php`, `app/Models/User.php`, `app/Http/Controllers/UserController.php`, `app/Http/Controllers/TaskController.php`, `routes/web.php`, `resources/js/pages/admin/users/edit.tsx`, `resources/js/pages/admin/users/index.tsx`, `tests/Feature/UserAccessTest.php` (nieuw).

### 7. Bug: QR-code crashte op bepaalde tekens

- Een verzendlabel gaf een fout als de naam of het adres een teken als "Ł" of "ő" bevatte. De QR-code gebruikt nu UTF-8.
- Bestanden: `app/Support/QrCode.php`, `tests/Unit/QrCodeTest.php` (nieuw).

### 8. Snelle links naar de klantenservice

- Onderaan elke pagina voor ontvangers en verzenders een blok "Hulp nodig?" met links om te mailen, te bellen, een pakket te volgen en naar de veelgestelde vragen.
- E-mail, telefoonnummer en openingstijden staan nu op één plek (`resources/js/lib/contact.ts`). Menubalk, homepagina, chatbot en het nieuwe blok halen ze daar vandaan, zodat ze overal hetzelfde zijn.
- De homepagina heeft een "Mail ons"- en een "Bel ons"-knop; de chatbot noemt ook het telefoonnummer.
- Bestanden: `resources/js/components/contact-strip.tsx` (nieuw), `resources/js/lib/contact.ts` (nieuw), `resources/js/layouts/site-layout.tsx`, `resources/js/pages/welcome.tsx`, `resources/js/components/chatbot.tsx`.

### 9. Retourbon vernieuwd en pakbon toegevoegd

- De retourbon (PDF) is opnieuw opgebouwd naar een voorbeeld van een echte retourbon: kop met retourcode, klant- en bestelgegevens, een blok met retourinstructies, een tabel waarin de klant de reden van retour invult (met een lijst van 8 redenen) en onderaan een retourlabel om af te knippen en op de doos te plakken.
- Nieuw: de **pakbon** (PDF) die de verzender in het pakket stopt. Erop staan afzender, bezorgadres, bestelgegevens, de inhoud (omschrijving, gewicht, afmetingen), vakjes voor inpakken en controle, en informatie voor de ontvanger over volgen en retourneren. Knop "Pakbon voor in het pakket" op de zendingpagina van de verzender.
- Het tijdvak staat nu ook in het Nederlands in de backend (`order::TIME_SLOT_LABELS`).
- Bestanden: `resources/views/labels/retour-slip.blade.php`, `resources/views/labels/packing-slip.blade.php` (nieuw), `app/Http/Controllers/PackageController.php`, `app/Models/order.php`, `routes/web.php`, `resources/js/pages/packages/show.tsx`, `tests/Feature/SenderTest.php`, `tests/Feature/ReceiverTest.php`.

**Stand aan het eind van de dag:** `composer ci:check` slaagt (opmaak, lint, Pint, PHPStan en 159 tests).
