# Betriebshandbuch quad-teile24.de

Technische Details: `docs/setup.md` (Englisch).

## Systemumgebung (Stand 18.12.2026)
Shopware 6.7.4.0, PHP 8.4, MariaDB 10.11, Memory-Limit 1G, OPcache aktiv, Shop-Modus „prod“.

## Plugins
Plugin-Typen:
- **Eigen** – für diesen Shop entwickelt; darf angepasst werden; Deployment per SFTP.
- **Drittanbieter** – Plugins anderer Hersteller (gekauft oder kostenlos); nie verändern, nur komplett per Hersteller-Update ersetzen.
- **Shopware** – Plugins von Shopware selbst (`Swag…`); nie verändern, Update über Store/Composer.

| Plugin | Typ | Zweck |
|---|---|---|
| Partstream Integration (`LeadPartstream`) | Eigen | ARI-PartStream-Ersatzteilkatalog |
| Auftragsbestätigung (`PfOrderConfirmation`) | Eigen | Dokumenttyp Auftragsbestätigung |
| Angebotsdokument (`PfQuoteDocument`) | Eigen | Dokumenttyp Angebot |
| Theme HORIZON Pro – Set 1 (`zenitPlatformHorizonSet1`) | Eigen | Kind-Theme mit allen Shop-Anpassungen – **keine Hersteller-Updates darüber installieren** |
| Theme HORIZON Pro (`zenitPlatformHorizon`) | Drittanbieter | Eltern-Theme |
| Child Theme Generator (`zenitPlatformChildThemeGenerator`) | Drittanbieter | Werkzeug für Kind-Themes |
| Partial Documents (`IwvPartialDocuments`) | Drittanbieter | Dokumente für Teilmengen |
| Custom tax for customer groups (`MelomCustomerGroupTax`) | Drittanbieter | Steuer je Kundengruppe |
| Multi Tracker (`OvrMultiTracker`) | Drittanbieter | Tracking-Integrationen |
| DHL Shipping (`PickwareDhl`) | Drittanbieter | DHL-Versandetiketten |
| Anfrageformular mit Zeitraum (`TmmsCmsElementPeriodRequestForm`) | Drittanbieter | Erlebniswelten-Element |
| Dokumente als ZIP (`WeloPlatformExportDocumentZip`) | Drittanbieter | Bestelldokumente als ZIP herunterladen |
| Tools (`FroshTools`) | Drittanbieter | Systemprüfung, Queues, Logs |
| PayPal (`SwagPayPal`) | Shopware | Zahlungsart PayPal |
| Security Plugin (`SwagPlatformSecurity`) | Shopware | Sicherheitskorrekturen |
| Shopware Store (`SwagExtensionStore`) | Shopware | Store in der Administration |
| Migrationsassistent (`SwagMigrationAssistant`) | Shopware | Datenübernahme aus dem Altshop |
| Shopware Analytics (App `SwagAnalytics`) | Shopware | Shop-Kennzahlen |

Versionen: `docs/architecture.md` (Plugin inventory).

**Wichtig bei Updates von DHL Shipping (`PickwareDhl`):** vorher `SwagPlatformSecurity` deaktivieren, PickwareDhl aktualisieren, danach `SwagPlatformSecurity` wieder aktivieren – sonst bricht das Update mit einem Fehler ab.

## Konfiguration Partstream Integration
Erweiterungen → Meine Erweiterungen → Partstream Integration → Konfigurieren:
- **Partstream API Key** – App-Key von ARI (Pflicht)
- **Initial Stock** – Lagerbestand neuer Artikel (Standard 10)
- **Tax for new products** – Steuersatz; Preise von ARI gelten als Bruttopreise
- **Category for new products** – Kategorie neuer Artikel
- **Delivery time for new products** – Lieferzeit neuer Artikel

Achtung: Der Shop schreibt bei jedem neuen PartStream-Artikel in `custom/plugins/LeadPartstream/src/Storefront/Controller/tasklog.txt`. Die Datei wächst unbegrenzt und kann gefahrlos geleert werden.

## Deployment eigener Plugins
1. Plugin-Ordner auf Live sichern.
2. Plugin-Ordner per SFTP hochladen.
3. Per SSH: `bin/console plugin:refresh`, bei neuer Version `bin/console plugin:update <Plugin>`, dann `bin/console cache:clear`; bei Theme-Änderungen zusätzlich `bin/console theme:compile`.
4. Shop prüfen (Checkliste in `docs/setup.md`).

## Design-Anpassungen im Admin
Ein Teil des Shop-Designs liegt nicht im Repository, sondern wird im Admin gepflegt:
- **Eigenes CSS**: Erweiterungen → Horizon → Konfiguration → Custom CSS. Enthält u. a. Header-Layout, PartStream-Darstellung und Aktions-Styles (z. B. Weihnachten). Vor jeder Änderung den aktuellen Inhalt als Datei sichern. Aktueller Stand: `docs/custom-css/horizon-custom-css.css` (Einführung der Änderungen vom 22.12.2026: `docs/de/deployment-2026-12-22-checkout-header.md`).
- **Theme-Einstellungen**: Inhalte → Themes → Horizon Set 1 (Farben, Schriften, Header-Höhe, Logo-Größe, Abstände der Navigation). Nach dem Speichern wird das Theme neu kompiliert.
- **„Home“ in der Hauptnavigation**: Verkaufskanal → „Startseite konfigurieren“ → Anzeige in der Hauptnavigation.

Nach Änderungen Shop auf Desktop und Smartphone prüfen (Header, Menü).

## Shopware-Updates
Updates werden zuerst lokal getestet. Vor dem Update auf Live Datenbank und Dateien sichern; Update per SSH oder Update-Panel durchführen; danach Cache leeren, Theme kompilieren und den Shop prüfen.

Nach jedem Update die Rollen der Benutzer ohne Administratorrechte prüfen (Einstellungen → Benutzer & Berechtigungen → Rollen). Neue Shopware-Versionen bringen manchmal neue Berechtigungen mit, die bestehenden Rollen fehlen; die Benutzer sehen dann „Fehlende Berechtigungen: …“. Abhilfe: in der Rolle unter „Detaillierte Berechtigungen“ die genannte Berechtigung anhaken, speichern, Benutzer ab- und wieder anmelden lassen. Beispiel nach dem Update auf 6.7.17.1: Rolle „Quad-Teile24“ braucht `document_file` (alle vier) und `document` Löschen, damit Dokumente in Bestellungen geöffnet und gelöscht werden können.

## Hintergrundprozesse
Der Admin-Worker ist deaktiviert. Message-Queue und geplante Aufgaben laufen per Cronjob (`bin/console messenger:consume async low_priority` und `bin/console scheduled-task:run`). Ohne diese Cronjobs werden z. B. keine Mails versendet und keine Dokumente/Indizes erzeugt.

## Offene Prüfpunkte
- Systeminfo zeigt „Open Queues: unknown“: prüfen, ob die Cronjobs eingerichtet sind und laufen.
