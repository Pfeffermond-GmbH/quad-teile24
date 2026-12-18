# Benutzerhandbuch quad-teile24.de

Beschreibt die individuellen Funktionen des Shops. Standardfunktionen von Shopware sind in der offiziellen Shopware-Dokumentation beschrieben.

## Angebot und Auftragsbestätigung erstellen
1. Administration → Bestellungen → Bestellung öffnen.
2. Reiter „Dokumente“ → „Dokument erstellen“.
3. Dokumenttyp wählen:
   - **Angebotsbestätigung** – erzeugt ein Angebot („Angebot Nr. …“),
   - **Auftragsbestätigung** – erzeugt eine Auftragsbestätigung.
4. Optional Datum, Nummer oder Kommentar anpassen, dann erstellen.

Beide Dokumente sind wie die Rechnung aufgebaut und haben jeweils einen eigenen Nummernkreis (Einstellungen → Nummernkreise). Firmendaten, Logo usw. werden unter Einstellungen → Dokumente gepflegt.

## Ersatzteilsuche im Shop
Die Suche im Kopfbereich öffnet ein Fenster mit zwei Kacheln:
- **Ersatzteilsuche** – Hersteller wählen und Teilenummer eingeben.
- **Klassische Suche** – normale Shopware-Produktsuche.

Die Herstellerliste stammt aus der Datei `q24manufacturer.json` im Theme; Änderungen erfordern ein Theme-Update.

## ARI-PartStream-Ersatzteilkatalog
Kunden finden Originalteile (Kymco, Can-Am/BRP, Sea-Doo, Yamaha) im eingebundenen ARI-Katalog. Beim Klick auf „In den Warenkorb“:
- existiert ein Artikel mit dieser Teilenummer, wird dessen Preis auf den ARI-Preis gesetzt;
- sonst wird automatisch ein neuer Artikel angelegt (Kategorie, Steuer, Lagerbestand und Lieferzeit aus der Plugin-Konfiguration).

Automatisch angelegte Artikel erscheinen unter Kataloge → Produkte und sind im Shop sichtbar.

## Produktsicherheit (GPSR)
Ist beim Hersteller das Zusatzfeld `custom_gpsr_` gepflegt, wird der Inhalt auf der Produktdetailseite angezeigt. Pflege: Kataloge → Hersteller → Zusatzfelder.
