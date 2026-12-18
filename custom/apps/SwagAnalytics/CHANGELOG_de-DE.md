# 2.17.3
- Die Storefront meldet die Spracheinstellung des Browsers in einem einheitlichen Format. Ist die Sprache unbekannt, wird das Ereignis trotzdem erfasst.

# 2.17.2
- Bestellungen, Suchen und Abmeldungen von Besuchern mit verbreiteten Werbeblockern wie uBlock Origin oder Brave gehen nicht mehr verloren.

# 2.17.1
- Das Storefront-Tracking funktioniert wieder in Shops, die die Berechtigungen eines früheren Updates noch nicht bestätigt haben: Das Tracking-Skript wird wieder ins Theme kompiliert. Das Tracking läuft wieder, sobald das Theme das nächste Mal kompiliert wird, z. B. wenn du das ausstehende App-Update bestätigst oder dein Theme speicherst.

# 2.17.0
- Das Tracking-Skript der Storefront wird nicht mehr ins Theme kompiliert. Sobald ein Besucher zustimmt, wird es von storefront.swag-analytics.apps.shopware.io geladen. Falls dein Shop eine eigene Content-Security-Policy sendet, füge https://storefront.swag-analytics.apps.shopware.io zu script-src hinzu, sonst trackt die Storefront nicht mehr.

# 2.16.0
- Leseberechtigung für installierte Apps zur Vorbereitung der Copilot-Erkennung hinzugefügt.

# 2.15.0
- UTM-Kampagnenparameter zu Seitenaufruf-Events der Storefront hinzugefügt.

# 2.14.0
- Das Analytics-Modul in der Administration wird jetzt von app.swag-analytics.apps.shopware.io geladen, dadurch unterbrechen Updates einen geöffneten Analytics-Tab nicht mehr. Falls du ausgehende Verbindungen aus der Administration einschränkst, gib diesen Host frei.

# 2.13.0
- Es wurden einige Leserechte hinzugefügt, damit benutzerdefinierte Diagramme weitere Entitäten abfragen können.

# 2.12.0
- Property `origin` zum Context von Analyticsevents hinzugefügt

# 2.11.0
- Datenschutz und Datenverarbeitung im Storefront-Tracking verbessert

# 2.10.0
- Neue Track-Events `product:search-performed` und `product:search-suggestion-product-viewed` für die Kennzahl "Top-Suchbegriffe" hinzugefügt (erfordert Shopware 6.7.11.0 oder höher)

# 2.9.0
- Neues Track-Event `order:placed` hinzugefügt
- Fehler behoben, bei dem die Funktion randomUUID in älteren Browsern nicht verfügbar war

# 2.8.0
- Fehler behoben, bei dem Logout-Events bei jedem Seitenaufruf gesendet wurden

# 2.7.0
- Berechtigung "system_config:update" hinzugefügt

# 2.6.0
- Geändertes Abmeldeverhalten. Abgemeldete Kunden werden nicht mehr als neue Besucher behandelt.

# 2.5.6
- Fehler behoben, der es unmöglich machte die App in Shop mit Versionen unter 6.6.1.0 neu zu kompilieren

# 2.5.5
- Übersetzung für en-US hinzugefügt, sodass es nun möglich ist, die App zu installieren, wenn die Systemsprache auf Englisch, en-US, eingestellt ist

# 2.5.4
- Fehler in JavaScript behoben, bei dem das Tracking gestartet wurde, obwohl die trackingId fehlte
- Fallback-Übersetzungen in en-GB für zahlreiche Sprachen hinzugefügt

# 2.5.3
- Fehler in JavaScript behoben, der aufgrund eines zwischengespeicherten Twig-Templates versucht hat, auf eine Eigenschaft eines undefinierten Objekts zuzugreifen

# 2.5.2
- Storefront-Übersetzungen für en-US hinzugefügt

# 2.5.1
- Fehler in JavaScript behoben, der aufgrund eines zwischengespeicherten Twig-Templates zu einem Fehler in der Storefront geführt hat

# 2.5.0
- Webhook für "app.installed" hinzugefügt
- Webhook für "app.deleted" hinzugefügt

# 2.4.0
- Neue KPI "Seitenaufrufe" hinzugefügt
- Neue KPI "Eindeutige Besucher" hinzugefügt
- Allgemeine UI/UX-Verbesserungen
- Natives Event-Tracking für Standard-Storefronts

# 1.9.0
- Neues Track-Event `order:placed` hinzugefügt
- Fehler behoben, bei dem die Funktion randomUUID in älteren Browsern nicht verfügbar war

# 1.8.0
- Fehler behoben, bei dem Logout-Events bei jedem Seitenaufruf gesendet wurden

# 1.7.0
- Berechtigung "system_config:update" hinzugefügt

# 1.6.0
- Geändertes Abmeldeverhalten. Abgemeldete Kunden werden nicht mehr als neue Besucher behandelt.

# 1.5.6
- Fehler behoben, der es unmöglich machte die App in Shop mit Versionen unter 6.6.1.0 neu zu kompilieren

# 1.5.5
- Übersetzung für en-US hinzugefügt, sodass es nun möglich ist, die App zu installieren, wenn die Systemsprache auf Englisch, en-US, eingestellt ist

# 1.5.4
- Fehler in JavaScript behoben, bei dem das Tracking gestartet wurde, obwohl die trackingId fehlte
- Fallback-Übersetzungen in en-GB für zahlreiche Sprachen hinzugefügt

# 1.5.3
- Fehler in JavaScript behoben, der aufgrund eines zwischengespeicherten Twig-Templates versucht hat, auf eine Eigenschaft eines undefinierten Objekts zuzugreifen

# 1.5.2
- Storefront-Übersetzungen für en-US hinzugefügt

# 1.5.1
- Fehler in JavaScript behoben, der aufgrund eines zwischengespeicherten Twig-Templates zu einem Fehler in der Storefront geführt hat

# 1.5.0
- Webhook für "app.installed" hinzugefügt
- Webhook für "app.deleted" hinzugefügt

# 1.4.0
- Neue KPI "Seitenaufrufe" hinzugefügt
- Neue KPI "Eindeutige Besucher" hinzugefügt
- Allgemeine UI/UX-Verbesserungen
- Natives Event-Tracking für Standard-Storefronts

# 1.3.0

- Neue KPI “Verkäufe je Versandmethode”
- Neue Filtermöglichkeiten für das Filtern nach Bestellungen/Transaktionen/Lieferstatus
- Neue Filtermöglichkeit nach Gast und registrierten Kunden
- OAuth-Authentifizierung hinzugefügt
- Fehler behoben das beim öffnen der Filterleiste der Inhalt springt
- Einige UI/UX Verbesserungen

# 1.2.0

- Neue KPI “Verkäufe je Land” hinzugefügt
- Neue KPI “Am meisten Verkaufte Produkte” hinzugefügt
- Allgemeine UI-Verbesserungen

# 1.1.0

- Möglichkeit hinzugefügt, ein Logo in Tabellen anzuzeigen
- Neue KPI “Promotionscodes” hinzugefügt
- Neue KPI “Verkäufe nach Hersteller” hinzugefügt
- Technische Verbesserungen

# 1.0.2

- Multi-Kalender: Mit einer verbesserten Benutzeroberfläche ist es jetzt zugänglicher, Start- und Endzeitraum der Abfrage auszuwählen.
- Filterkonfiguration wird jetzt beibehalten, wenn ein neuer Zeitraum ausgewählt wird.
- Verbesserung des Diagrammexports
- Allgemeine UI-Verbesserungen
- Technische Verbesserungen

# 1.0.1
- Es wurde ein Fehler behoben, bei dem Nullwerte in den Diagrammen nicht korrekt angezeigt wurden.
- Der durchschnittliche Bestellwert schließt jetzt Rabatte, Sonderangebote, Gutschriften und Versandkosten aus
- Die Datumsauswahl erfordert jetzt immer ein Start- und Enddatum

# 1.0.0
- Erste Veröffentlichung von `SwagAnalytics`
