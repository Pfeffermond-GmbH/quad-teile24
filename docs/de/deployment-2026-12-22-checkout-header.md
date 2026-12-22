# Live-Einführung: Checkout, Header, Footer, QUADDRIVER (Stand 22.12.2026)

Anleitung, um die Änderungen vom Branch `change/checkout-layout` auf quad-teile24.de zu bringen. Alles außer Schritt 2 sind Einstellungen im Admin. Lokal getestet bei 1440, 1200, 1024 und 390 px.

## Was sich ändert

| Bereich | Änderung | Wo |
|---|---|---|
| Checkout-Header | Logo in normaler Größe und mittig, kompakter Kontakttext | Custom CSS |
| Gewährleistungshinweis | steht im Checkout nach der Produktliste statt zwischen AGB und Bestell-Button (D12) | Child-Theme-Template (SFTP) |
| Header | schmale dunkle Leiste nur mit dem QUADDRIVER-Link rechts (auf dem Handy ausgeblendet); Logo, Navigation und Icons auf einer Linie | Custom CSS + Marketing-Text |
| Footer | Logo größer, linksbündig und auf Höhe der Überschriften; alle Überschriften mit weißer Linie; Link „Fahrzeuge neu & gebraucht“ an erster Stelle unter „Information“, dauerhaft grün unterstrichen, mit Symbol für neuen Tab | Custom CSS + Footer-Kategorie |
| Startseite | Teaser „Fahrzeuge neu & gebraucht“ mit Foto; QUADDRIVER-Logo als Link oben rechts im Textbereich | Erlebniswelt, Element „Code“ |

Die Dateien liegen im Repository (Branch `change/checkout-layout`):
- `docs/custom-css/horizon-custom-css.css`: kompletter neuer Inhalt des Custom CSS
- `docs/cms/quaddriver-topbar-marketing-text.html`: Marketing-Text
- `docs/cms/quaddriver-home-teaser.html` und `.css`: Startseiten-Teaser
- `custom/plugins/zenitPlatformHorizonSet1/src/Resources/views/storefront/page/checkout/confirm/index.html.twig`: Template

## 1. Sichern
1. Erweiterungen → Horizon → Konfiguration: den aktuellen Inhalt von **Custom CSS** und **Marketing Text** in je eine Textdatei kopieren und ablegen.
2. Per SFTP prüfen, ob es auf Live `custom/plugins/zenitPlatformHorizonSet1/src/Resources/views/storefront/page/checkout/` schon gibt. Erwartet: nein. Falls doch, Ordner sichern.

## 2. Template hochladen (SFTP)
1. Die Datei `index.html.twig` nach `custom/plugins/zenitPlatformHorizonSet1/src/Resources/views/storefront/page/checkout/confirm/` hochladen; fehlende Ordner anlegen.
2. Per SSH im Shop-Verzeichnis: `bin/console cache:clear`

Ein Theme-Kompilieren ist dafür nicht nötig (nur ein Template, kein CSS/JS).

## 3. Custom CSS ersetzen
Erweiterungen → Horizon → Konfiguration → **Custom CSS**: den gesamten Inhalt löschen, den Inhalt von `docs/custom-css/horizon-custom-css.css` einfügen, speichern.

## 4. Marketing-Text (Header-Leiste)
Gleiche Seite, Bereich **Marketing Text Slider**:
- Aktiv: an
- Marketing Text: den Inhalt von `docs/cms/quaddriver-topbar-marketing-text.html` einfügen (eine Zeile)
- Button-Text: leer
- Button-Link: leer

Speichern.

Achtung: Im Marketing-Text darf **kein Semikolon** stehen, auch nicht als `&amp;`. Horizon teilt den Text an jedem `;` in wechselnde Slides.

## 5. Footer-Link
Kataloge → Kategorien → Footer-Navigation → **Information** → neue Unterkategorie:
- Name: `Fahrzeuge neu & gebraucht`
- Kategorietyp: Link, Linktyp: extern
- Link: `https://www.quaddriver.de/?utm_source=quad-teile24&utm_medium=referral&utm_campaign=shop-crosslink&utm_content=footer`
- „In neuem Tab öffnen“: an
- Aktiv: an

Speichern und in der Baumansicht per Drag & Drop an die **erste Stelle** unter „Information“ ziehen (vor „Über Uns“). Grüne Unterstreichung und Symbol für den neuen Tab kommen automatisch aus dem Custom CSS (für alle Footer-Links mit „In neuem Tab öffnen“).

## 6. Startseiten-Teaser
Inhalte → Erlebniswelten → Startseite:
1. Unter den Kategorie-Kacheln einen neuen Block mit dem Horizon-Element **Code** einfügen.
2. Ins Feld **HTML** den Inhalt von `docs/cms/quaddriver-home-teaser.html`, ins Feld **CSS** den Inhalt von `docs/cms/quaddriver-home-teaser.css` einfügen.
3. Speichern.

Foto und Logo werden aus den Shop-Medien geladen (bereits hochgeladen).

## 7. Cache leeren
Per SSH: `bin/console cache:clear` (oder Einstellungen → System → Caches & Indizes → Caches leeren).

## 8. Prüfen (Desktop und Smartphone)
- Startseite: Header-Leiste nur rechts „Fahrzeuge neu & gebraucht bei QUADDRIVER Dresden“; auf dem Handy keine Leiste. Logo, Navigation und Icons auf einer Linie. Kein „Anmelden oder Registrieren“ über dem Logo.
- QUADDRIVER-Link in Header, Footer und Teaser öffnet quaddriver.de in einem neuen Tab.
- Teaser: Foto links, Text rechts, weiße Logo-Fläche oben rechts im Textbereich (klickbar); auf dem Handy Foto oben, darunter das Logo linksbündig über der Überschrift.
- Footer: Logo groß, linksbündig, Oberkante auf Höhe der Überschriften; alle Überschriften-Linien weiß; „Fahrzeuge neu & gebraucht“ als erster Link, grün unterstrichen, mit Symbol.
- Checkout bis „Bestellung abschließen“ (ohne zu bestellen): Logo im Checkout-Header in normaler Größe; „Zahlungspflichtig bestellen“ direkt unter der AGB-Checkbox; der Gewährleistungshinweis steht nach der Produktliste.
- Gast-Checkout (Registrierungsseite): Header wie im Checkout.

## Zurück auf den alten Stand
1. Custom CSS und Marketing Text aus der Sicherung (Schritt 1) wieder einfügen.
2. Footer-Kategorie „Fahrzeuge neu & gebraucht“ deaktivieren, Teaser-Block in der Erlebniswelt löschen.
3. Per SFTP den Ordner `custom/plugins/zenitPlatformHorizonSet1/src/Resources/views/storefront/page/checkout/` löschen.
4. `bin/console cache:clear`
