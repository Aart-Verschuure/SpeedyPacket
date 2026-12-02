# Logboek SpeedyPacket

Wat er per dag aan de code is veranderd, nieuwste dag bovenaan. Per wijziging: wat, waarom en welke bestanden.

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

**Stand aan het eind van de dag:** `composer ci:check` slaagt (opmaak, lint, Pint, PHPStan en 156 tests).
