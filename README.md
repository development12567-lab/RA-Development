# RA Development

Een monochrome PHP-webshop voor digitale FiveM-scripts. De website gebruikt JSON-bestanden in plaats van een database.

## Inbegrepen
- Responsive zwart-wit webshop
- Winkelwagen met aantallen en server-side prijscontrole
- Beheerdersaccount met gehashte wachtwoorden
- Producten toevoegen, bewerken en verwijderen
- GoFile/download-URL per product
- Bestellingen opslaan en bekijken in het dashboard
- E-mailbevestiging via de PHP \`mail()\` functie

## Installatie
1. Upload alle bestanden naar een PHP-hostingaccount met PHP 8.1 of hoger.
2. Zorg dat PHP schrijfrechten heeft op de map \`storage/\`.
3. Open \`https://jouwdomein.nl/setup.php\` en maak een beheeraccount met een sterk wachtwoord aan.
4. Open het beheerdersgedeelte via de link onderaan de webshop of \`/index.php?admin=1\`.
5. Vul in \`config.php\` bij \`SITE_EMAIL\` een bestaand e-mailadres op je domein in.
6. Test de mailfunctie met een kleine testbestelling. Sommige hosts vereisen SMTP in plaats van PHP mail.

## Belangrijk over e-mail en GoFile
- De klant krijgt een ontvangstbevestiging; de beheerder krijgt een nieuwe-order e-mail als mail correct is ingesteld.
- Controleer de betaling zelf. Klik daarna bij de betreffende order in het dashboard op **Verstuur download**. De opgeslagen GoFile-links van de bestelde producten worden dan per e-mail aan de klant verstuurd en de order wordt als geleverd gemarkeerd.
- Er is geen betaalprovider gekoppeld. De webshop kan dus niet zelfstandig vaststellen of een betaling is voldaan.
- Er zit nog geen betaalprovider in. De checkout is een bestelverzoek en geen online betaling.
- Voor betrouwbare bezorging configureer je SMTP via een betrouwbare mailprovider of laat je hosting SMTP aanbieden.

## GitHub Pages
GitHub Pages voert geen PHP uit. Deze repository bevat PHP-bestanden en moet op PHP-hosting draaien. GitHub kan de broncode bewaren; het is geen PHP-webserver.

## Veiligheid
- Maak regelmatig back-ups van de map \`storage/\`.
- Verwijder \`setup.php\` na de eerste installatie of blokkeer de toegang zodra het beheeraccount is aangemaakt.
- Gebruik HTTPS en een uniek wachtwoord.
- De JSON-opslag is geschikt voor een kleine startwinkel; bij veel gelijktijdige bestellingen is een database aan te raden.
