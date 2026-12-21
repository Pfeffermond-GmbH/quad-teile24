## 3.29.2

### de

**Fehlerbehebungen:**

* Versandkosten einer Bestellung mit Unterpositionen behalten ihre Steuer, wenn die Bestellung bearbeitet wird.
* Nach dem Abbrechen eines freien Versandetiketts in der Versandetiketten-Übersicht funktioniert die Navigation in der Administration wieder.
* Beim Versand an eine Postfiliale erkennt Pickware DHL die Postnummer jetzt auch, wenn im Adresszusatz ein anderer Text davor steht, etwa „DHL-Nr.:“ oder „Kundennummer:“. Lässt sie sich nicht eindeutig erkennen, weist eine Warnung darauf hin, dass das Versandetikett ohne Postnummer erstellt wurde.

### en

**Bug fixes:**

* Shipping costs of an order with sub-items keep their tax when the order is edited.
* After cancelling a free shipping label in the shipping label overview, navigation in the Administration works again.
* When shipping to a post office, Pickware DHL now also recognises the post number if other text precedes it in the address addition, such as "DHL-Nr.:" or "Kundennummer:". If it cannot be recognised unambiguously, a warning points out that the shipping label was created without a post number.


## 3.29.1

### de

**Fehlerbehebungen:**

* Verbessert die Stabilität des Plugins.

### en

**Bug fixes:**

* Improves the stability of the plugin.


## 3.29.0

### de

**Neue Funktionen und Verbesserungen:**

* Das Hilfe-Menü oben rechts in der Administration enthält einen Link zum Pickware Help Center.

**Fehlerbehebungen:**

* Texte mit Emoji oder fett dargestellten Sonderbuchstaben werden in Dokumenten nicht mehr als Kästchen gedruckt, die Emoji entfallen dabei.
* Die Liste der Versandetiketten ohne Bestellung lädt in Shops mit vielen Versandetiketten schneller.
* Mehrere Versanddokumente lassen sich jetzt auch gemeinsam drucken, wenn eine Handelsrechnung von FedEx darunter ist.
* Die Meldung zu DHL-Retourenetiketten aus nicht unterstützten Ländern nennt den Landesnamen statt des Ländercodes.
* Lassen sich Versanddokumente nicht gemeinsam anzeigen oder drucken, nennt eine Fehlermeldung das betroffene Dokument.

### en

**New features and improvements:**

* The help menu in the top right of the Administration contains a link to the Pickware Help Center.

**Bug fixes:**

* Texts with emoji or special bold letters are no longer printed as boxes in documents; the emoji are omitted.
* The list of shipping labels without an order loads faster in shops with many shipping labels.
* Several shipping documents can now also be printed together when one of them is a FedEx commercial invoice.
* The message about DHL return labels from unsupported countries names the country instead of its country code.
* If shipping documents cannot be shown or printed together, an error message names the affected document.


## 3.28.1

### de

**Fehlerbehebungen:**

* Bestellabschlüsse sind in Shops mit vielen Sendungen wieder so schnell wie gewohnt.

### en

**Bug fixes:**

* In shops with many shipments, orders are completed as quickly as usual again.


## 3.28.0

### de

**Neue Funktionen und Verbesserungen:**

* In der Flow-Aktion „E-Mail verschicken“ lassen sich unter „Anhänge“ auch die Retourenetiketten und Retouren-QR-Codes der Bestellung auswählen und mit den E-Mail-Templates für Retourenetiketten versenden. Auf Wunsch wird die E-Mail nur versendet, wenn die Bestellung ein Retourenetikett oder einen Retouren-QR-Code hat.

**Fehlerbehebungen:**

* Nach dem Löschen eines inaktiven Plugins in der Shopware Administration lädt der Shop wieder fehlerfrei.
* Kassenbons aus Pickware POS erscheinen im Kundenkonto der Storefront, wenn die Anzeige im Kundenkonto in den Dokumenteinstellungen aktiviert ist.
* „Vertragsdaten abrufen“ in den DHL-Einstellungen übernimmt Kundennummer und Abrechnungsnummern auch dann, wenn DHL keine Retourenempfänger liefert. Die Retourenempfänger werden mit „Retourenempfänger abrufen“ im Bereich „Retourenempfänger“ übernommen.
* Fehlermeldungen beim Erstellen eines Dokuments in der Bestellung erscheinen in der Sprache der Administration.
* Versandetiketten für Lieferadressen auf den Kanarischen Inseln (Ländercode IC) können jetzt erstellt werden.
* Bei der Installation per Composer in Shopware 6.7.15.1 wird die aktuelle Version des Plugins installiert statt einer veralteten.

### en

**New features and improvements:**

* In the "Send email" flow action, the return labels and return QR codes of the order can also be selected under "Attachments" and sent with the return label email templates. Optionally, the email is only sent if the order has a return label or return QR code.

**Bug fixes:**

* After deleting an inactive plugin in the Shopware Administration, the shop loads without errors again.
* Receipts from Pickware POS appear in the storefront customer account when display in the customer account is enabled in the document settings.
* "Retrieve contract data" in the DHL settings imports the customer number and billing numbers even if DHL provides no return recipients. The return recipients are imported with "Retrieve return recipients" in the "Return recipients" section.
* Error messages when creating a document on an order appear in the language of the Administration.
* Shipping labels can now be created for delivery addresses on the Canary Islands (country code IC).
* Installing via Composer in Shopware 6.7.15.1 installs the current version of the plugin instead of an outdated one.


## 3.27.1

### de

**Fehlerbehebungen:**

* Mit papierloser Verzollung wird für DHL Paket International ohne Zolldokument oder Handelsrechnung kein Etikett mehr erstellt. Bisher erzeugte DHL stattdessen unbemerkt eine Zollinhaltserklärung (CN23) zum Ausdrucken.

### en

**Bug fixes:**

* With paperless customs, a DHL Paket International label is no longer created without a customs document or commercial invoice. Previously, DHL silently generated a customs declaration (CN23) to print instead.


## 3.27.0

### de

**Neue Funktionen und Verbesserungen:**

* DHL wird jetzt unter „Einstellungen > Erweiterungen > Versanddienstleister“ eingerichtet.
* Die Nummern der Genehmigungen und Bescheinigungen befinden sich nicht mehr unter „Versandetiketten allgemein“, sondern in den DHL-Einstellungen.
* Das Etikettenformat von DHL lässt sich je Versandart und beim Erstellen von Versandetiketten abweichend von den Einstellungen des Versanddienstleisters wählen.

**Fehlerbehebungen:**

* Fehlen beim Erstellen eines DHL-Tagesabschlusses die Zugangsdaten, weist eine verständliche Fehlermeldung auf die Einstellungen des Versanddienstleisters hin.
* Tagesabschlüsse lassen sich nur noch für Versanddienstleister erstellen, die vollständig eingerichtet sind.

### en

**New features and improvements:**

* DHL is now set up in "Settings > Extensions > Carriers".
* The numbers of permits and certificates are no longer part of "Shipping labels common", but of the DHL settings.
* The DHL label format can be chosen per shipping method and when creating shipping labels, overriding the carrier settings.

**Bug fixes:**

* When the credentials are missing while creating a DHL end-of-day report, a clear error message points to the carrier settings.
* End-of-day reports can only be created for carriers that are completely configured.


## 3.26.0

### de

**Neue Funktionen und Verbesserungen:**

* Mit der Flow-Builder-Aktion „Datei als Dokument an Bestellung anhängen“ lässt sich eine Datei aus der Medienverwaltung, zum Beispiel eine Zollerklärung, automatisch als Dokument an Bestellungen anhängen.
* In der Versandart lassen sich Dokumenttypen hinterlegen, deren Bestelldokumente mit dem Versandetikett an den Versanddienstleister übertragen werden. Im Reiter „Dokumente“ beim Erstellen eines Versandetiketts lässt sich die Auswahl anpassen.
* Mit der neuen Einstellung „Papierlose Verzollung“ bei den Exportdokumenten überträgt DHL Paket International das Zolldokument oder die Handelsrechnung der Bestellung digital an DHL, in die Schweiz für die papierlose Verzollung und in die USA für die Verzollung.
* Der neue Dokumenttyp „Handelsrechnung“ lässt sich mit der Flow-Builder-Aktion „Datei als Dokument an Bestellung anhängen“ an Bestellungen anhängen und mit dem Versandetikett an den Versanddienstleister übertragen.

**Fehlerbehebungen:**

* Auf Exportdokumenten werden die Zollwerte der Bestandteile einer Stückliste jetzt aus dem Preis der Stückliste berechnet, auch wenn die Stückliste mehrfach bestellt wurde.
* Bei aktivierter Einstellung „Konfigurierter Zollwert statt Preis der Bestellposition priorisieren“ werden hinterlegte Zollwerte von Stücklistenbestandteilen auf Exportdokumenten nicht mehr durch anteilige Stücklistenpreise ersetzt.
* Ohne ausgewähltes Etikettenformat werden DHL-Etiketten wieder mit dem Drucker für DHL-A5-Etiketten gedruckt, auch die seit dem letzten Update erstellten.

### en

**New features and improvements:**

* The Flow Builder action "Attach file to order as document" automatically attaches a file from the media library, for example a customs declaration, to orders as a document.
* Shipping methods can specify document types whose order documents are transmitted to the carrier with the shipping label. The selection can be adjusted in the "Documents" tab when creating a shipping label.
* With the new setting "Paperless customs" under export documents, DHL Paket International transmits the order's customs document or commercial invoice to DHL digitally, for paperless customs clearance to Switzerland and for customs clearance in the USA.
* The new document type "Commercial invoice" can be attached to orders with the Flow Builder action "Attach file to order as document" and transmitted to the carrier with the shipping label.

**Bug fixes:**

* On export documents, the customs values of a product set's components are now calculated from the price of the product set, also when the product set is ordered more than once.
* With "Use customs value instead of item price" enabled, configured customs values of product set components are no longer replaced by allocated set prices on export documents.
* Without a selected label format, DHL labels are printed with the printer for DHL A5 labels again, including those created since the last update.


## 3.25.0

### de

**Neue Funktionen und Verbesserungen:**

* In der Übersicht „Versandetiketten“ lassen sich auch Versand- und Retourenetiketten für eine Bestellung erstellen.
* Die Übersicht „Versandetiketten“ verlinkt die Einstellungen der Versanddienstleister und die Tagesabschlüsse, die sich dort auch für mehrere Versanddienstleister gleichzeitig erstellen lassen.
* Pro DHL-Versandart lässt sich eine Kostenstelle hinterlegen, die auf das Versandetikett gedruckt wird.
* DHL-Exportdokumente enthalten die zum Zielland passende Zollnummer, etwa die VOEC-Nummer für Sendungen an Privatkunden in Norwegen.
* DHL-Tagesabschlüsse lassen sich in der Administration erstellen. Sie übergeben die heutigen Sendungen sofort an DHL und enthalten das Tagesmanifest von DHL.
* Beim Erstellen von DHL-Versandetiketten lässt sich das Einlieferungsdatum angeben, an dem das Paket an DHL übergeben wird.
* Für DHL Europaket lassen sich nur noch die von DHL unterstützten Incoterms DAP und DDP auswählen.
* DHL-Retourenetiketten lassen sich zusätzlich als QR-Code erstellen, den Kunden ohne Drucker in einer Filiale oder an einer Packstation vorzeigen. Die Retouren-E-Mail zeigt den QR-Code mit der Retouren-ID.
* Freie Retourenetiketten werden mit der Rücksendeetikett-E-Mail-Vorlage des jeweiligen Versanddienstleisters an den Kunden versendet.

### en

**New features and improvements:**

* The "Shipping labels" overview can also create shipping and return labels for an order.
* The "Shipping labels" overview links to the carrier settings and the end-of-day reports, which can also be created there for several carriers at once.
* A cost centre that is printed on the shipping label can be set per DHL shipping method.
* DHL export documents contain the customs number that matches the destination country, such as the VOEC number for shipments to private customers in Norway.
* DHL end-of-day reports can be created in the administration. They hand today's shipments over to DHL right away and contain the daily manifest from DHL.
* When creating DHL shipping labels, the handover date on which the parcel is handed over to DHL can be specified.
* For DHL Europaket, only the Incoterms DAP and DDP supported by DHL can be selected.
* DHL return labels can additionally be created as a QR code that customers without a printer show at a retail outlet or Packstation. The return label email shows the QR code with the return ID.
* Standalone return labels are sent to the customer with the return label email template of the respective carrier.


## 3.24.0

### de

**Neue Funktionen und Verbesserungen:**

* Beim Erstellen eines Versandetiketts lässt sich die Art der Sendung für die Exportdokumente pro Sendung festlegen.
* Versand- und Retourenetiketten lassen sich ohne Bestellung erstellen. Die neue Übersicht „Versandetiketten“ unter „Bestellungen“ listet sie auf.

**Fehlerbehebungen:**

* Beim Erstellen eines Versandetiketts wird eine Lieferadresse „Deutsche Post Filiale“ mit Postnummer wieder automatisch in das DHL-Format für Postfilialen umgewandelt.
* Beim Erstellen von Rücksendeetiketten über Pickware AI oder die API wird beim Versanddienstleister nicht mehr in seltenen Fällen ein zusätzliches Etikett erstellt.

### en

**New features and improvements:**

* When creating a shipping label, the type of shipment for the export documents can be set per shipment.
* Shipping and return labels can be created without an order. The new "Shipping labels" overview under "Orders" lists them.

**Bug fixes:**

* When creating a shipping label, a delivery address "Deutsche Post Filiale" with a Postnummer is again converted automatically to the DHL format for post offices.
* Creating return labels via Pickware AI or the API no longer occasionally creates an additional label with the carrier.


## 3.23.0

### de

**Neue Funktionen und Verbesserungen:**

* Beim Erstellen von Versandetiketten für mehrere Bestellungen zeigt das Modal die hinterlegten Versanddienstleister und Versandarten. Mit „Versandeinstellungen für alle Bestellungen überschreiben“ lassen sich Versanddienstleister, Produkt und Versandoptionen einmal für alle ausgewählten Bestellungen festlegen.

### en

**New features and improvements:**

* When creating shipping labels for multiple orders, the modal shows the stored carriers and shipping methods. "Override shipping settings for all orders" sets the carrier, product and shipping options once for all selected orders.


## 3.22.0

### de

**Neue Funktionen und Verbesserungen:**

* Nicht abwärtskompatibel: In der Version 2026-06-unstable der Pickware API benötigt ein Feld, das auf einen anderen Typ verweist, den Lese-Scope dieses Typs. Beispielsweise liefert GoodsReceiptLineItem.product nur noch mit products:read Daten. Prüfe die Scopes Deiner API-Tokens anhand der Pickware-API-Dokumentation.
* Neue Funktion: In der Bestellübersicht kannst du eine Spalte einblenden, die die Anzahl der Versandetiketten je Bestellung anzeigt. Stornierte Etiketten und Retourenetiketten zählen nicht mit. Über die Seitenleiste oder einen Klick auf das Icon filterst du nach Bestellungen mit oder ohne Versandetikett.

**Fehlerbehebungen:**

* Mails mit Rücksendeetiketten verwenden den Namen des Verkaufskanals als Absendernamen, wie die Mails von Shopware. Ein in der Administration angepasster Absendername bleibt unverändert.

### en

**New features and improvements:**

* Breaking change: In version 2026-06-unstable of the Pickware API, a field that references another type requires the read scope of that type. For example, GoodsReceiptLineItem.product only returns data with products:read. Check the scopes of your API tokens against the Pickware API documentation.
* New feature: In the order list, you can show a column that displays the number of shipping labels per order. Cancelled labels and return labels are not counted. Use the sidebar or click the icon to filter by orders with or without a shipping label.

**Bug fixes:**

* Return label mails use the sales channel name as the sender name, like the Shopware mails. A sender name customised in the administration remains unchanged.


## 3.21.0

### de

**Neue Funktionen und Verbesserungen:**

* In der Bestellübersicht kannst du für ausgewählte Bestellungen direkt über „Versandetiketten erstellen" in der Auswahlleiste Versandetiketten erstellen.

**Fehlerbehebungen:**

* Ab Shopware 6.7.14 wird das veraltete Zusatzfeld "Zolltarifnummer (nach HS)" auf der Produktdetailseite wieder ausgeblendet. Zolltarifnummern werden ausschließlich in der Karte "Zollinformationen" gepflegt, die beim Erstellen von Sendungen verwendet wird. Zolltarifnummern, die zwischenzeitlich im veralteten Zusatzfeld eingetragen wurden, werden beim Update als Standard-Zolltarifnummer übernommen, sofern für das Produkt noch keine Standard-Zolltarifnummer hinterlegt ist.

### en

**New features and improvements:**

* In the order overview, you can create shipping labels for selected orders directly via "Create shipping labels" in the selection bar.

**Bug fixes:**

* From Shopware 6.7.14, the outdated "HS customs tariff number" custom field is hidden again on the product detail page. Customs tariff numbers are maintained exclusively in the "Customs information" card, which is used when creating shipments. Customs tariff numbers entered in the outdated custom field in the meantime are adopted as the default customs tariff number during the update, provided the product does not have a default customs tariff number yet.


## 3.20.1

### de

**Fehlerbehebungen:**

* Verbessert die Stabilität des Plugins.

### en

**Bug fixes:**

* Improves the stability of the plugin.


## 3.20.0

### de

**Neue Funktionen und Verbesserungen:**

* Für Zollzwecke können mehrere Zoll-Identifikationsnummern mit Typ (z. B. EORI, USt-IdNr.) und Ausstellerland hinterlegt werden, anstatt einer einzelnen Zollreferenz. Sie werden in den allgemeinen Versandeinstellungen je Verkaufskanal konfiguriert. Die Zoll-Identifikationsnummern von Absender, Empfänger und Importeur werden bei internationalen Sendungen an den Versanddienstleister übermittelt.

**Fehlerbehebungen:**

* Das Erstellen eines Versandetiketts schlägt nicht mehr fehl, wenn das Rechnungsdokument einer Bestellung kein Dokumentdatum enthält.
* Die Kundenreferenz auf Versandetiketten zeigt bei der Ausgabe von Produktnummern Mengen größer als eins vor der jeweiligen Produktnummer an.

### en

**New features and improvements:**

* Multiple customs identification numbers with a type (e.g. EORI, VAT ID) and issuing country can be stored for customs purposes instead of a single customs reference. They are configured per sales channel in the common shipping settings. The customs identification numbers of the sender, receiver and importer are transmitted to the shipping carrier for international shipments.

**Bug fixes:**

* Creating a shipping label no longer fails when an order's invoice document has no document date.
* When displaying product numbers, the customer reference on shipping labels includes quantities greater than one before each product number.


## 3.19.0

### de

**Neue Funktionen und Verbesserungen:**

* Es ist jetzt möglich, pro Versandart festzulegen, welche Bestellinformation als Kundenreferenz auf dem Versandlabel verwendet wird: die Bestellnummer, ein Zusatzfeld der Bestellung oder die Produktnummern der Sendung.

### en

**New features and improvements:**

* It is now possible to configure per shipping method which order information is used as the customer reference on the shipping label: the order number, a custom field of the order, or the product numbers of the shipment.


## 3.18.1

### de

**Fehlerbehebungen:**

* Wenn die DHL API vorübergehend nicht erreichbar ist, wird beim Erstellen von Versandetiketten jetzt eine verständliche Fehlermeldung mit dem Hinweis angezeigt, es erneut zu versuchen.

### en

**Bug fixes:**

* When the DHL API is temporarily unavailable, creating shipping labels now shows a comprehensible error message with a hint to try again.


## 3.18.0

### de

**Neue Funktionen und Verbesserungen:**

* Im Upsell-Hinweis kann jetzt mit einem Klick eine kostenlose Testphase für die jeweilige Funktion angefragt werden.
* Code-Blöcke im Pickware AI Chat können jetzt kopiert und als Datei heruntergeladen werden. Lange Blöcke werden auf 10 Zeilen begrenzt und lassen sich vollständig aufklappen.
* Ein Doppelklick auf die linke Kante der Pickware AI Sidebar setzt die Breite wieder auf den Standardwert zurück.
* Es ist jetzt möglich, per MCP mehrere Retouren-Etiketten für eine Bestellung zu erstellen.
* Im Pickware AI Chat können jetzt Bilder und PDF-Dateien an eine Nachricht angehängt werden.
* Der Zugriff auf schreibende MCP-Tools kann jetzt einzeln über die Berechtigungen einer Rolle vergeben werden.
* Es ist jetzt möglich, Standard- und länderspezifische Zolltarifnummern über den Import/Export von Produkten zu pflegen. Bestehende Importprofile für die Zolltarifnummer funktionieren dabei weiterhin.

**Fehlerbehebungen:**

* Verbessert die Stabilität beim Verbinden von KI-Assistenten.
* Die Installation und Aktualisierung der Pickware Plugins funktioniert jetzt auf mehr Serverkonfigurationen zuverlässig.

### en

**New features and improvements:**

* The upsell hint can now request a free trial for the respective feature with a single click.
* Code blocks in the Pickware AI chat can now be copied and downloaded as a file. Long blocks are limited to 10 lines and can be expanded to their full length.
* Double-clicking the left edge of the Pickware AI sidebar resets the width back to its default value.
* It is now possible to create several return labels for an order via MCP.
* Images and PDF files can now be attached to a message in the Pickware AI chat.
* Access to MCP tools that write data can now be granted individually via the permissions of a role.
* It is now possible to maintain default and country-specific customs tariff numbers through the product import/export. Existing import profiles for the customs tariff number keep working.

**Bug fixes:**

* Improves the stability of connecting AI assistants.
* Installing and updating the Pickware plugins now works reliably on more server configurations.


## 3.17.0

### de

**Neue Funktionen und Verbesserungen:**

* Zolltarifnummern können jetzt pro Zielland hinterlegt werden, einzeln am Produkt oder per Mehrfachänderung. Beim Erstellen von Sendungen wird die Zolltarifnummer passend zum Zielland der Sendung ermittelt, mit der Standard-Zolltarifnummer als Rückfallwert.
* Der Pickware AI Chat kann jetzt den Filter einer geöffneten Administrations-Liste lesen und schreiben.

**Fehlerbehebungen:**

* Fehlermeldungen der DHL Parcel API werden jetzt auch angezeigt, wenn DHL die Fehlerbeschreibung verschachtelt in einem `status`-Objekt zurückgibt (z. B. bei ungültigen Druckeinstellungen), statt nur eine allgemeine Fehlermeldung anzuzeigen.

### en

**New features and improvements:**

* Customs tariff numbers can now be maintained per destination country, either on the individual product or via bulk edit. When creating shipments, the customs tariff number matching the destination country of the shipment is used, with the default customs tariff number as fallback.
* The Pickware AI chat can now read and write the filter of an open administration list.

**Bug fixes:**

* Error messages from the DHL Parcel API are now shown even when DHL nests the error detail inside a `status` object (e.g. for invalid print settings errors), instead of only showing a generic error message.


## 3.16.2

### de

**Fehlerbehebungen:**

* Die Einstellungsseite zeigt jetzt zuverlässig alle Konfigurationsfelder beim ersten Öffnen an.
* Zollwerte für Stücklistenartikel auf Exportdokumenten werden jetzt korrekt berechnet, wenn der Fremdwährungspreis des Artikels an die Standardwährung gekoppelt ist.
* Die Vorschau der verfügbaren Variablen in der E-Mail-Template-Konfiguration lädt jetzt zuverlässig.

### en

**Bug fixes:**

* The settings page now reliably displays all configuration fields on first open.
* Customs values for product set items on export documents are now calculated correctly when the item's foreign currency price is coupled to the default currency.
* The preview of available variables in the email template configuration now loads reliably.


## 3.16.1

### de

**Fehlerbehebungen:**

* Versand-Tagesabschlüsse können nun auch von Benutzern ohne Administrator-Rolle erstellt werden, sofern sie das Bestellungen-Recht „Erstellen“ besitzen.

### en

**Bug fixes:**

* Shipping end-of-day reports can now be created by non-admin users that have the "create orders" permission.


## 3.16.0

### de

**Neue Funktionen und Verbesserungen:**

* Neue Funktion: Eine neue Schaltfläche „Zum Helpcenter" in der Konfiguration öffnet direkt den passenden Hilfe-Artikel.

**Fehlerbehebungen:**

* DHL-Authentifizierungsfehler werden in der Administration jetzt mit einer verständlichen, handlungsorientierten Meldung angezeigt.

### en

**New features and improvements:**

* New feature: A new "Go to Help Center" button in the configuration opens the matching help article directly.

**Bug fixes:**

* DHL authentication errors are now shown with a clear, actionable message in the administration.


## 3.15.0

### de

**Neue Funktionen und Verbesserungen:**

* Funktionen können jetzt schrittweise über Rollout-Feature-Flags ausgerollt und bei Bedarf wieder zurückgenommen werden.

### en

**New features and improvements:**

* Features can now be rolled out gradually via rollout feature flags and rolled back again when needed.


## 3.14.0

### de

**Neue Funktionen und Verbesserungen:**

* Pro Versandart kann jetzt eingestellt werden, dass immer das Fallback-Paketgewicht anstatt des berechneten Paketgewichts verwendet wird.

**Fehlerbehebungen:**

* Verbessert die Kompatibilität zu Shopware 6.7 Versionen unter Version 6.7.5.0.

### en

**New features and improvements:**

* It is now possible to configure per shipping method that the fallback parcel weight is always used instead of the calculated parcel weight.

**Bug fixes:**

* Improves the compatibility with Shopware 6.7 versions below version 6.7.5.0.


## 3.13.4

### de

**Fehlerbehebungen:**

* Verbessert die Stabilität des Plugins.

### en

**Bug fixes:**

* Improves the stability of the plugin.


## 3.13.3

### de

**Fehlerbehebungen:**

* DHL Wunschzustellung und Paketshop-Suche funktionieren jetzt zuverlässiger in mehrsprachigen Shops.
* Die Eingabegruppen Wunschtag, Wunschort, Wunschnachbar und Keine Nachbarschaftszustellung im DHL-Wunschpaket-Formular folgen jetzt der Shopware-Formularstruktur. Bestehende Theme-Anpassungen oder Styles für dieses Formular können dadurch anders greifen.

### en

**Bug fixes:**

* DHL preferred delivery and location finder now work more reliably in multilingual shops.
* The preferred day, preferred location, preferred neighbour, and no neighbour delivery input groups in the DHL preferred delivery form now follow the Shopware form structure. Existing theme customizations or styles for this form may therefore apply differently.


## 3.13.2

### de

**Fehlerbehebungen:**

* Das Pluginupdate funktioniert nun wieder.

### en

**Bug fixes:**

* The plugin update works again.


## 3.13.1

### de

**Neue Funktionen und Verbesserungen:**

* Bestellnummern im Fehlerdialog der Mehrfach-Versandetikettenerstellung können jetzt angeklickt werden, um die betroffene Bestellung direkt in einem neuen Tab zu öffnen.
* Im Flow Builder steht jetzt die neue Aktion „Retourenetikett erstellen“ zur Verfügung.
* Im Flow Builder steht jetzt die neue Aktion „Versandlabel erstellen“ zur Verfügung.
* Pickware E-Mail-Vorlagen können jetzt in der Shopware-Administration auf ihren Standardinhalt zurückgesetzt werden.

**Fehlerbehebungen:**

* Überschreibungen des Einzelzollwerts einer Position werden jetzt korrekt übernommen, wenn ein Versandetikett in der Administration für eine Bestellung erstellt wird.
* Das Modal zur Versandetikettenerstellung öffnet sich jetzt zuverlässig, wenn die Aktion mehrfach nacheinander aus der Bestellübersicht gestartet wird.
* Die Anzahl der Versandetiketten im Bestellungs-Tab aktualisiert sich jetzt zuverlässig beim Wechsel zwischen Bestellungen (z. B. über die Omnisearch).
* Das Storefront-Plugin für DHL-Adressformulare ist jetzt mit Shopware 6.5+ (Bootstrap 5 ohne jQuery) kompatibel.
* Verbessert die Stabilität des Plugins.

### en

**New features and improvements:**

* Order numbers in the bulk shipping label creation error modal can now be clicked to open the affected order directly in a new tab.
* The new action "Create return label" is now available in the Flow Builder.
* The new action "Create shipping label" is now available in the Flow Builder.
* Pickware email templates can now be restored to their default content in the Shopware administration.

**Bug fixes:**

* Overrides of the individual customs value of a line item are now correctly applied when creating a shipping label for an order in the administration.
* The shipping label creation modal now opens reliably when the action is triggered multiple times in a row from the order overview.
* The shipping label count in the order tab now updates reliably when switching between orders (e.g. via omnisearch).
* The storefront plugin for DHL address forms is now compatible with Shopware 6.5+ (Bootstrap 5 without jQuery).
* Improves the stability of the plugin.


## 3.13.0

### de

**Neue Funktionen und Verbesserungen:**

* Bestellnummern im Fehlerdialog der Mehrfach-Versandetikettenerstellung können jetzt angeklickt werden, um die betroffene Bestellung direkt in einem neuen Tab zu öffnen.
* Im Flow Builder steht jetzt die neue Aktion „Retourenetikett erstellen“ zur Verfügung.
* Im Flow Builder steht jetzt die neue Aktion „Versandlabel erstellen“ zur Verfügung.
* Pickware E-Mail-Vorlagen können jetzt in der Shopware-Administration auf ihren Standardinhalt zurückgesetzt werden.

**Fehlerbehebungen:**

* Überschreibungen des Einzelzollwerts einer Position werden jetzt korrekt übernommen, wenn ein Versandetikett in der Administration für eine Bestellung erstellt wird.
* Das Modal zur Versandetikettenerstellung öffnet sich jetzt zuverlässig, wenn die Aktion mehrfach nacheinander aus der Bestellübersicht gestartet wird.
* Die Anzahl der Versandetiketten im Bestellungs-Tab aktualisiert sich jetzt zuverlässig beim Wechsel zwischen Bestellungen (z. B. über die Omnisearch).
* Das Storefront-Plugin für DHL-Adressformulare ist jetzt mit Shopware 6.5+ (Bootstrap 5 ohne jQuery) kompatibel.

### en

**New features and improvements:**

* Order numbers in the bulk shipping label creation error modal can now be clicked to open the affected order directly in a new tab.
* The new action "Create return label" is now available in the Flow Builder.
* The new action "Create shipping label" is now available in the Flow Builder.
* Pickware email templates can now be restored to their default content in the Shopware administration.

**Bug fixes:**

* Overrides of the individual customs value of a line item are now correctly applied when creating a shipping label for an order in the administration.
* The shipping label creation modal now opens reliably when the action is triggered multiple times in a row from the order overview.
* The shipping label count in the order tab now updates reliably when switching between orders (e.g. via omnisearch).
* The storefront plugin for DHL address forms is now compatible with Shopware 6.5+ (Bootstrap 5 without jQuery).


## 3.12.0

### de

**Fehlerbehebungen:**

* Verbessert die Stabilität des Plugins.

### en

**Bug fixes:**

* Improves the stability of the plugin.


## 3.11.4

### de

**Fehlerbehebungen:**

* Verbessert die Stabilität des Plugins.

### en

**Bug fixes:**

* Improves the stability of the plugin.


## 3.11.3

### de

**Fehlerbehebungen:**

* Die Versandkonfiguration funktioniert jetzt zuverlässiger beim Wechsel zwischen verschiedenen Versandprodukten.

### en

**Bug fixes:**

* The shipping configuration now works more reliably when switching between different shipping products.


## 3.11.2

### de

**Fehlerbehebungen:**

* Verbessert die Stabilität des Plugins.

### en

**Bug fixes:**

* Improves the stability of the plugin.


## 3.11.1

### de

**Fehlerbehebungen:**

* Das Herunterladen von Versandetiketten funktioniert jetzt auch zuverlässig, wenn die Paketreferenz Sonderzeichen enthält.
* Der Fallback-Zollwert wird beim Erstellen von Zolldokumenten für Bestellungen in Fremdwährung nun mit dem konfigurierten Umrechnungskurs in die Bestellwährung umgerechnet.
* Bei Packstationen wird keine Postnummer mehr automatisch als Fallback ergänzt, wenn sie nicht angegeben wurde.

### en

**Bug fixes:**

* Downloading shipping labels now works reliably even when the parcel reference contains special characters.
* When creating customs documents for orders in foreign currencies, the fallback customs value in the default currency is now converted into the order currency using the configured exchange rate.
* For Packstations, no post number is automatically added as a fallback when it is missing.


## 3.11.0

### de

**Neue Funktionen und Verbesserungen:**

* Beim DHL Ident-Check werden Name und Geburtsdatum jetzt automatisch aus den Kundendaten vorausgefüllt.

**Fehlerbehebungen:**

* Die Berechnung des Gesamtgewichtes eines Pakets funktioniert jetzt wieder, wenn Produkte mit einem Gewicht von 0,00 kg enthalten sind.
* In Shopware 6.7 kann die Karte zum Wählen von Packstationen, Postfilialen und Paketshops nun auch beim Ändern der Lieferadresse angezeigt werden.

### en

**New features and improvements:**

* For the DHL Ident-Check, name and date of birth are now automatically pre-filled from the customer data.

**Bug fixes:**

* The calculation of a package's total weight now works correctly again when products with a weight of 0.00 kg are included.
* In Shopware 6.7, the map for selecting Packstations, post offices, and parcel shops can now also be displayed when changing the delivery address.


## 3.10.2

### de

**Fehlerbehebungen:**

* Die Option Nachnahme wird für Versandetiketten jetzt immer automatisch vorausgewählt, sobald eine Nachnahme-Zahlungsart für die Bestellung verwendet wird.
* Verbessert die Kompatibilität der DHL Integration in der Storefront zu anderen Plugins.

### en

**Bug fixes:**

* The cash on delivery option is now always automatically preselected for shipping labels when a cash on delivery payment method is used for the order.
* Improves the compatibility of the DHL shipping integration in the storefront with other plugins.


## 3.10.1

### de

**Fehlerbehebungen:**

* Es können wieder Versandetiketten in die USA erstellt werden.

### en

**Bug fixes:**

* It is possible to create shipping labels for the USA again.


## 3.10.0

### de

**Neue Funktionen und Verbesserungen:**

* Es ist jetzt möglich, in den Versandeinstellungen festzulegen, dass bei Exportdokumenten der Zollwert des Produkts anstelle des Bestellpositionspreises verwendet wird.
* Für Bestellungen, die auf mehrere Pakete aufgeteilt werden, können jetzt einzelne Pakete entfernt und somit nur die benötigte Anzahl an Versand- oder Rücksendeetiketten erstellt werden.

**Fehlerbehebungen:**

* Beim Erstellen von Exportdokumenten wir jetzt korrekterweise der am Produkt spezifizierte Fallback-Zollwert verwendet, wenn der Positionspreis durch Rabatte auf 0 reduziert wurde.

### en

**New features and improvements:**

* It is now possible to configure in the shipping settings that the customs value of the product is used instead of the order item price for export documents.
* For orders that are split into multiple packages, individual packages can now be removed to create only the required number of shipping or return labels.

**Bug fixes:**

* When creating export documents, the fallback customs value specified on the product is now correctly used when the line item price has been reduced to 0 due to discounts.


## 3.9.1

### de

**Fehlerbehebungen:**

* Verbessert die Stabilität des Plugins.

### en

**Bug fixes:**

* Improves the stability of the plugin.


## 3.9.0

### de

**Neue Funktionen und Verbesserungen:**

* Ab sofort kann der Service "GoGreen Plus" bei der Erzeugung von Versand- und Retourenetiketten verwendet werden.

**Fehlerbehebungen:**

* Die Auswahl von Packstationen, Postfilialen oder Paketshops in der Storefront wurde verbessert.

### en

**New features and improvements:**

* The “GoGreen Plus” service can now be used to create shipping and returns labels.

**Bug fixes:**

* The selection of packing stations, post offices or parcel shops in the storefront has been improved.


## 3.8.1

### de

**Neue Funktionen und Verbesserungen:**

* Diese Pluginversion ist kompatibel mit Shopware Version 6.7.0.0 und neuer.

### en

**New features and improvements:**

* This plugin version is compatible with Shopware version 6.7.0.0 and above.


## 3.8.0

### de

**Neue Funktionen und Verbesserungen:**

* Diese Pluginversion ist nun auch kompatibel mit Shopware Version 6.7.0.0 und neuer. Diese Pluginversion ist weiterhin kompatibel mit Shopware Version 6.6.10.5 und neuer.

### en

**New features and improvements:**

* This plugin version is now also compatible with Shopware version 6.7.0.0 and newer. This plugin version is still compatible with Shopware version 6.6.10.5 and newer.


## 3.7.2

### de

**Fehlerbehebungen:**

* Verbessert die Stabilität des Plugins.

### en

**Bug fixes:**

* Improves the stability of the plugin.


## 3.7.1

### de

**Fehlerbehebungen:**

* Verbessert die Stabilität des Plugins.

### en

**Bug fixes:**

* Improves the stability of the plugin.


## 3.7.0

### de

**Neue Funktionen und Verbesserungen:**

* Sendungsnummern von Retourenetiketten werden jetzt in einem separaten Zusatzfeld gespeichert.

### en

**New features and improvements:**

* Tracking code of return labels are now saved in a separate custom field.


## 3.6.2

### de

**Fehlerbehebungen:**

* Die alternative Absenderadresse kann nun wieder korrekt in den Versandeinstellungen hinterlegt werden.
* Das Feld Postleitzahl kann jetzt leer übergeben werden.

### en

**Bug fixes:**

* The alternative sender address can now be stored correctly in the shipping settings again.
* The zip code field can now be left blank.


## 3.6.1

### de

**Fehlerbehebungen:**

* Verbessert die Stabilität des Plugins.

### en

**Bug fixes:**

* Improves the stability of the plugin.


## 3.6.0

### de

**Neue Funktionen und Verbesserungen:**

* In einer Versandart ist es jetzt möglich einen prozentualen und absoluten Gewichtsaufschlag pro Paket festzulegen.

### en

**New features and improvements:**

* In a shipping method it is now possible to set a relative and absolute weight surcharge per package.

## 3.5.0

### de

**Neue Funktionen und Verbesserungen:**

* Verbessert die Kompatibilität zur DHL Schnittstelle.
* Ab sofort können Etiketten mit dem DHL-Produkt "Kleinpaket" erzeugt werden.
* Es ist jetzt möglich eine Absenderreferenz als Absenderadresse zu verwenden.

**Fehlerbehebungen:**

* Die Paketgröße wird nun millimetergenau an DHL übermittelt.

### en

**New features and improvements:**

* Improves compatibility with the DHL API.
* Labels can now be created with the DHL product “Kleinpaket”.
* It is now possible to use a shipper reference as the sender address.

**Bug fixes:**

* The parcel size is now transmitted to DHL in millimeter precision.


## 3.4.2

### de

**Fehlerbehebungen:**

* Verbessert die Kompatibilität zu einigen DHL-Services.

### en

**Bug fixes:**

* Improves compatibility with some DHL services.


## 3.4.1

### de

**Fehlerbehebungen:**

* Internes cloud release.

### en

**Bug fixes:**

* Internal cloud release.


## 3.4.0

### de

**Neue Funktionen und Verbesserungen:**

* Entfernt das Produkt "DHL Paket Connect"

### en

**New features and improvements:**

* Removes the product "DHL parcel connect"


## 3.3.2

### de

**Fehlerbehebungen:**

* Beim Erstellen von Versandetiketten werden überflüssige Leerzeichen nun aus dem Feld „Postleitzahl“ entfernt.

### en

**Bug fixes:**

* Superfluous spaces are now removed from the postcode field when creating shipping labels.


## 3.3.1

### de

**Fehlerbehebungen:**

*  Die Karte zur Auswahl einer Packstation schließt sich nach der Auswahl nun wieder automatisch.

### en

**Bug fixes:**

* The card for selecting a Packstation closes automatically after the selection.


## 3.3.0

### de

**Neue Funktionen und Verbesserungen:**

* Es kann nun pro Versandart eine individuelle Absenderadresse hinterlegt werden.

**Fehlerbehebungen:**

* Das Erstellen von Etiketten über den Testing-Webservice funktioniert nun wieder.

### en

**New features and improvements:**

* An individual sender address can now be stored for each shipping method.

**Bug fixes:**

* Creating labels via the testing web service now works again.


## 3.2.5

### de

**Fehlerbehebungen:**

* Die Einstellungen für den Versanddienstleister laden nun beim Erstellen einer neuen Versandart wieder korrekt.

### en

**Bug fixes:**

* The settings for the shipping service provider now load correctly when creating a new shipping method.


## 3.2.4

### de

**Fehlerbehebungen:**

* Der Shopware Storefront build funktioniert nun wieder.

### en

**Bug fixes:**

* The Shopware storefront build now works again.


## 3.2.3

### de

**Fehlerbehebungen:**

* Die Radiobuttons zur Auswahl von Packstation, Postfiliale oder Paketshop in der Storefront sind nun wieder korrekt ausgerichtet.
* In der Storefront können Kunden jetzt optional per Checkbox festlegen, ob ihre E-Mail-Adresse an den Versanddienstleister übermittelt werden soll.

### en

**Bug fixes:**

* The radio buttons for selecting a packing station, post office or parcel shop in the storefront are now correctly aligned.
* Customers can now optionally use a checkbox in the storefront to specify whether their email address should be forwarded to the shipping service provider.


## 3.2.2

### de

**Fehlerbehebungen:**

* Der Firmenname wird nun an erster Stelle auf dem Versandlabel platziert.
* Die Felder "Firma" und "Abteilung" werden im Bearbeitungsformular für Adressen bei Privatkunden nun ausgeblendet.

### en

**Bug fixes:**

* The company name is now placed first on the shipping label.
* The "Company" and "Department" fields are now hidden in the address editing form for private customers.


## 3.2.1

### de

**Fehlerbehebungen:**

* Der Versandetikettendialog einer Bestellung zeigt nun korrekte Daten an, wenn mit der Suche zwischen verschiedenen Bestellungen gewechselt wird.

### en

**Bug fixes:**

* The shipping label dialog of an order now displays correct data when switching between different orders using the search.


## 3.2.0

### de

**Neue Funktionen und Verbesserungen:**

* Es wurde eine Einstellung hinzugefügt, um Kunden während des Checkout-Prozesses nach ihrem Einverständnis zu fragen, die E-Mail-Adresse an den Versanddienstleister weiterleiten zu dürfen.

**Fehlerbehebungen:**

* Die Suche nach Packstationen und Postfilialen funktioniert jetzt zuverlässiger.

### en

**New features and improvements:**

* An option has been added to ask customers for their consent during the checkout process to forward their email address to the carrier.

**Bug fixes:**

* The search for Packstations and post offices now works more reliably.


## 3.1.1

### de

**Fehlerbehebungen:**

* In der Storefront wird nun keine Karte mehr angezeigt, wenn der API-Key für Google Maps nicht hinterlegt ist.
* Verbessert die Anzeige von Fehlermeldungen.
* Die Anzeige der Anzahl der Versandetiketten in der Tab-Leiste der Detailansicht einer Bestellungen zeigt nun wieder die korrekte Anzahl an.

### en

**Bug fixes:**

* No map is displayed in the storefront if the API key for Google Maps is not configured.
* Improves the display of error messages.
* The display of the number of shipping labels in the tab bar of the order detail view now shows the correct number again.


## 3.1.0

### de

**Neue Funktionen und Verbesserungen:**

* Das Plugin ist kompatibel mit Shopware Version 6.6.3.0 und neuer.


**Fehlerbehebungen:**

* Bei Inlandssendungen erscheint nun kein Hinweis mehr beim Erstellen eines Versandetiketts, wenn an einem Produkt kein Herkunftsland gepflegt wurde.
* Beim Wechsel des Versanddienstleisters werden die Konfigurationsfelder jetzt wieder korrekt angezeigt.
* Retouren können jetzt wieder in Fremdwährungen erstellt werden
* Fehlermeldungen erhlaten jetzt wieder einen Link zum Helpcenter
* Für steuerfreie Bestellungen wird jetzt wieder der Bruttopreis auf die Exportdokumente gedruckt

### en

**New features and improvements:**

* The plugin is compatible to Shopware version 6.6.3.0 and newer.

**Bug fixes:**

* For domestic shipments, a message no longer appears when creating a shipping label if no country of origin has been maintained for a product.
* When changing the shipping service provider, the configuration fields are now displayed correctly again.
* Returns can now be created in foreign currencies again
* Error messages now contain a link to the help center again
* For tax-free orders, the gross price is now printed on the export documents again


## 3.0.1

### de

**Neue Funktionen und Verbesserungen:**

* Das Plugin ist kompatibel mit Shopware Version 6.6.2.0 und neuer.

**Anforderungen:**

* Das Plugin benötigt nun mindestens Shopware Version 6.6.2.0.

### en

**New features and improvements:**

* The plugin is compatible to Shopware version 6.6.2.0 and newer.

**Requirements:**

* The plugin now requires at least Shopware version 6.6.2.0.


## 3.0.0

### de

**Neue Funktionen und Verbesserungen:**

* Das Plugin ist kompatibel mit Shopware Version 6.6.2.0 und neuer.

**Fehlerbehebungen:**

* Die Erstellung von Retourenlabels ist nun für alle von DHL unterstützten Währungen möglich.

**Anforderungen:**

* Das Plugin benötigt nun mindestens Shopware Version 6.6.2.0.

### en

**New features and improvements:**

* The plugin is compatible to Shopware version 6.6.2.0 and newer.

**Bug fixes:**

* Creating return labels is now possible for all currencies supported by DHL.

**Requirements:**

* The plugin now requires at least Shopware version 6.6.2.0.


## 2.6.1

### de

**Fehlerbehebungen:**

* Beim Speichern einer neuen Versandart werden keine widersprüchlichen Fehlermeldungen mehr angezeigt.
* Die Option `Unterschrift durch Empfänger` funktioniert nun beim Erstellen von Versandetiketten wieder.
* Der Button `Auf Karte auswählen` wird nun auch angezeigt, wenn der Kunde noch nicht in die Verbindung mit der Google API eingewilligt hat.

### en

**Bug fixes:**

* No more conflicting error messages are displayed when saving a new shipping method.
* The `signed for by recipient` option now works again when creating shipping labels.
* The `select on map` button is now also displayed if the customer has not consented to a connection with the Google API yet.


## 2.6.0

### de

**Neue Funktionen und Verbesserungen:**

* Bei der Erstellung von Versandetiketten, kann der Zollwert von Paketpositionen nun direkt im Reiter "Pakete" editiert werden.

**Fehlerbehebungen:**

* Bei der Erstellung von Versandetiketten kann das Füllgewicht eines Pakets im Reiter "Pakete" nun wieder auf ein Gewicht < 1 kg gesetzt werden.
* Bei der Erstellung von Retourenetiketten werden die Konfigurationsmöglichkeiten im Reiter "Pakete" wieder korrekt angezeigt.

### en

**New features and improvements:**

* The customs value of parcel items is now editable directly in the shipping label creation modal.

**Bug fixes:**

* The filling weight of a parcel can now be set to a weight < 1 kg again in the "Packages" tab when creating shipping labels.
* The configuration options in the "Packages" tab are displayed correctly again when creating return labels.


## 2.5.1

### de

**Fehlerbehebungen:**

* Die Konfigurationsfelder für Standardmaße von Paketen können nun komplett gelöscht werden.
* Für Bestellungen, die Produkte mit Maßen von 0x0x0cm enthalten, können jetzt wieder Versandetiketten erzeugt werden.

### en

**Bug fixes:**

* The configuration fields for default package dimensions can now be deleted completely.
* Shipping labels can now be generated again for orders containing products with dimensions of 0x0x0cm.

## 2.5.0

### de

**Neue Funktionen und Verbesserungen:**

* Die Ladegeschwindigkeit einiger Seiten in der Storefront wurde verbessert.
* Einige häufige Eingabefehler bei Packstations- und Postfilial-Adressen werden nun automatisch korrigiert.
* Der Produktpreis wird jetzt beim Erstellen eines Versandetiketts als Zollwert verwendet, wenn für das Produkt kein Zollwert hinterlegt wurde und es sich um eine Bestellposition ohne Preis handelt.
* Retourentenetiketten können nun auch für Kunden aus Malta erzeugt werden.

**Fehlerbehebungen:**

* Das Plugin kann nun aktiviert und aktualisiert werden, wenn das Dateisystem bei AWS S3 gehostet wird.
* Die Vorauswahl von Werten im Dialog zum Erstellen von Versandetiketten funktioniert jetzt zuverlässiger.

### en

**New features and improvements:**

* The loading speed of some pages in the storefront was improved.
* Some common input errors in Packstation and post office addresses are now automatically corrected.
* The product price is now used as the customs value when creating a shipping label if no customs value for the product has been set and it is an order item without a price.
* Return labels can now also be generated for customers from Malta.

**Bug fixes:**

* The Plugin can now be activated and updated when the file system is hosted at AWS S3.
* The preselection of values in the dialog for creating shipping labels now works more reliably.

## 2.4.0

### de

**Fehlerbehebungen:**

* Die hinterlegten Retourenempfänger werden nun nicht mehr überschrieben.
* Es wird keine Benachrichtigung mehr angezeigt, wenn ein Versandetikett für eine bezahlte Bestellung erstellt wird, bei der die Nachnahme nicht aktiviert ist.
* Der API Endpunkt zum Laden von verfügbaren Rückgabeorten benutzt nun standardmäßig die Produktions-API von DHL.

### en

**Bug fixes:**

* The configured return receivers will no longer be overridden.
* Does not emit a notification anymore when creating a shipping label for a paid order which does not have cash on delivery enabled.
* The API endpoint for loading available return locations is now using the DHL production API by default.


## 2.3.0

### de

**Neue Funktionen und Verbesserungen:**

* Beim Erstellen von Versandetiketten über die Administration können jetzt einzelne Bestellpositionen entfernt werden, wenn diese z.B. keine Berücksichtigung auf Exportdokumenten finden sollen.
* Im Reiter _Spezifikationen_ eines Produkts kann jetzt unter _Zusatzfelder -> Zollinformationen -> Zollwert in Standardwährung_ ein abweichender Zollwert für ein Produkt hinterlegt werden, falls das Produkt ansonsten einen Verkaufspreis von 0 € / CHF / ... hat.

### en

**New features and improvements:**

* When creating shipping labels via the administration, individual order items can now be removed if, for example, they are not to be included on export documents.
* In the _Specifications_ tab of a product, a different customs value can now be stored for a product under _Custom fields -> Customs information -> Customs value in default currency_ if the product otherwise has a price of 0 € / CHF / ... .


## 2.2.0

### de

**Neue Funktionen und Verbesserungen:**

* Der Nachnahmebetrag von Versandetiketten wird nun wenn möglich auf den Bestellbetrag gesetzt.

**Fehlerbehebungen:**

* Behebt einen Fehler, der in manchen Fällen eine Division mit Null hervorgerufen hat.

### en

**New features and improvements:**

* The cash on delivery amount of shipping labels will now automatically be set to the order amount for eligible orders.

**Bug fixes:**

* Fixes a bug that caused a division by zero error in some cases.


## 2.1.1

### de

**Neue Funktionen und Verbesserungen:**

* Es kann nun für DHL-Etiketten eine eigene Druckerkonfiguration in der _Pickware WMS_ App hinterlegt werden. (Benötigt evtl. ein Plugin- und App-Update.)

**Fehlerbehebungen:**

* Manche Felder der Absenderadresse können jetzt in den allgemeinen Einstellungen für Versandetiketten auch auf leere Werte gesetzt werden.
* Gewichts- und Größenkonfigurationsfelder können wieder geändert werden, nachdem man einen Wert eingetragen hat.

### en

**New features and improvements:**

* A separate printer configuration can now be stored in the _Pickware WMS_ app for DHL labels. (May require a plugin and app update).

**Bug fixes:**

* Some fields of the sender address can now also be set to empty values in the general settings for shipping labels.
* Weight and size configuration fields can again be changed after inputting a value.


## 2.1.0

### de

**Neue Funktionen und Verbesserungen:**

* Retourenempfänger können nun in der Pluginkonfiguration explizit eingestellt werden.

**Fehlerbehebungen:**

* Das Plugin ist kompatibel mit Shopware Version 6.5.8.0 und neuer.
* Versandetiketten einer Bestellung werden nun korrekt geladen, wenn mittels der Suche zwischen verschiedenen Bestellungen gewechselt wird.

### en

**New features and improvements:**

* Return recipients can now be explicitly set in the plugin configuration.

**Bug fixes:**

* The plugin is compatible to Shopware version 6.5.8.0 and newer.
* Order shipping labels are now loaded correctly when the search is used to switch between orders.


## 2.0.6

### de

**Fehlerbehebungen:**

* Das Plugin kann nun wieder installiert werden, auch wenn `symfony/dom-crawler` in Version 6.4 oder 7.0 installiert ist.

### en

**Bug fixes:**

* The plugin can now be installed again, even if `symfony/dom-crawler` is installed in version 6.4 or 7.0.


## 2.0.5

### de

**Fehlerbehebungen:**

* Fehlermeldungen bei Anfragen an die DHL-Schnittstelle sind nun präziser und beinhalten mehr Informationen zum Art des Fehlers.
* Die Zugangsdaten zum Geschäftskundenportal werden nicht mehr als fehlerhaft erkannt, obwohl diese korrekt sind.

### en

**Bug fixes:**

* Error messages for requests to the DHL API are now more precise and include more information about the type of error.
* The credentials for the business customer portal are no longer recognized as incorrect, although they are correct.


## 2.0.4

### de

**Neue Funktionen und Verbesserungen:**

* Der Endkunde muss nun seine Zustimmung erteilen, bevor eine Verbindung zur Google-API hergestellt wird.

**Fehlerbehebungen:**

* Der Dialog zum Erstellen von Versandetiketten lässt sich nun auch für Bestellungen ohne Lieferung öffnen.
* Nicht-vorausgesetzte Felder in der Konfiguration können nun leer gespeichert werden.

### en

**New features and improvements:**

* The customer now has to consent before a connection to the Google API is established.

**Bug fixes:**

* The dialog for creating shipping labels can now be opened for orders without delivery.
* Fields in the configuration which are not required can now be submitted empty.

## 2.0.3

### de

**Fehlerbehebungen:**

* Das Plugin ist nun mit `doctrine/dbal` in Version 3.7 und neuer kompatibel.

### en

**Bug fixes:**

* The plugin is now compatible with `doctrine/dbal` in version 3.7 and newer.


## 2.0.2

### de

**Fehlerbehebungen:**

* Das Erstellen von Retourenetiketten in die Schweiz und ins Vereinigte Königreich sind wieder möglich.
* Das Auswählen vom Wunschtag ist im Checkout nun wieder möglich.
* Das Plugin kann wieder korrekt deinstalliert werden.
* Die Option zum Mail-Versand der Versandbestätigung wurde entfernt, da DHL diese nicht mehr separat konfigurierbar macht.

### en

**Bug fixes:**

* The creation of return labels to Switzerland and the United Kingdom are possible again.
* The selection of the preferred delivery day is now possible again in the checkout.
* The plugin can be uninstalled again.
* The dispatch notification option for shipments was removed because DHL no longer offers separate configuration of this option.


## 2.0.1

### de

**Fehlerbehebungen:**

* Der Reiter "Versandetiketten" in der Detailansicht von Bestellungen wird nun auch angezeigt, wenn `SwagCommercial` installiert ist.
* Der Dialog zum Erstellen von Versandetiketten kann wieder direkt über die Aktion "Versandetikett erstellen" in der Liste der Bestellungen geöffnet werden.

### en

**Bug fixes:**

* The tab "Shipping labels" in the order detail view will be shown even when `SwagCommercial` is installed.
* The dialog for creating shipping labels can be opened once again directly via the "Create shipping label" action in the list of orders.


## 2.0.0

### de

**Neue Funktionen und Verbesserungen:**

* Das Plugin ist kompatibel mit Shopware Version 6.5.2.0 und neuer.
* Es gibt jetzt einen eigenen Reiter “Versandetiketten” in der Detailansicht einer Bestellung, um Versand- und Retourenetiketten zu erstellen.

**Anforderungen:**

* Das Plugin benötigt nun mindestens Shopware Version 6.5.2.0.

### en

**New features and improvements:**

* The plugin is compatible to Shopware version 6.5.2.0 and newer.
* There now is a separate tab "Shipping labels" in the detail view of an order to create shipping and return labels.

**Requirements:**

* The plugin now requires at least Shopware version 6.5.2.0.


## 1.24.1

### de

**Fehlerbehebungen:**

* Digitale Produkte werden bei der Gewichtsberechnung von Paketen nicht mehr berücksichtigt.
* Neue Versandarten können wieder gespeichert werden.

### en

**Bug fixes:**

* Digital products are no longer considered in the parcel calculation.
* New shipping methods with shipping configurations can be saved again.


## 1.24.0

### de

**Neue Funktionen und Verbesserungen:**

* Ermöglicht die Option "Unterschrift durch Empfänger" für Versandetiketten.

### en

**New features and improvements:**

* Provides the option "signed for by recipient" for shipping labels.


## 1.23.2

### de

**Fehlerbehebungen:**

* Das Erstellen von einzelnen Retourenetiketten ohne Retourenempfänger für das jeweilige Land zeigt jetzt eine bessere Fehlermeldung an.
* Die Auswahl von Wunschservices in der Storefront ist wieder möglich.

### en

**Bug fixes:**

* Creating individual return labels without a return recipient for the respective country now displays a better error message.
* The selection of preferred delivery options in the storefront is possible again.


## 1.23.1

### de

**Fehlerbehebungen:**

* Stellt die Kompatibilität mit Pickware GLS in Version 1.5.0 und kleiner wieder her.

### en

**Bug fixes:**

* Restores compatibility with Pickware GLS in versions 1.5.0 and before.


## 1.23.0

### de

**Neue Funktionen und Verbesserungen:**

* Rabatte und Aktionspreise werden auf die Preise der Positionen auf Exportdokumenten nach gewichtetem Anteil verteilt.

**Fehlerbehebungen:**

* Fehlermeldungen werden jetzt wieder komplett angezeigt.
* Die Auswahl von Packstationen, Postfilialen oder Paketshops in der Storefront ist wieder möglich.

### en

**New features and improvements:**

* Discounts and promotions will get proportionally distributed on the prices of line items on export documents by their weighted share.

**Bug fixes:**

* Error messages will now get displayed completely again.
* The selection of packing stations, post offices or parcel stores in the storefront is possible again.


## 1.22.0

### de

**Neue Funktionen und Verbesserungen:**

* Es ist jetzt möglich, neben Beilegeretouren auch einzelne Retourenetiketten zu erzeugen.

### en

**New features and improvements:**

* It is now possible to create individual return labels in addition to labels with included return label.


## 1.21.0

### de

**Neue Funktionen und Verbesserungen:**

* Versandetiketten in der Mehrfachänderung von Bestellungen werden nun nach Bestellnummer sortiert.
* Das Erstellen von Beilegeretouren für das Produkt DHL Warenpost ist jetzt möglich.
* Das Produkt DHL Warenpost unterstützt jetzt die Services Filial-Routing, Wunschort und Wunschnachbar.

**Fehlerbehebungen:**

* Die Felder Straße, Hausnummer, Postleitzahl und Stadt dürfen nun leer sein.
* Die Rundung von Artikelgewichten beim Erzeugen von Exportdokumenten wurde verbessert, sodass nun das Gesamtgewicht eines Paketes nicht mehr die Summe der einzelnen Positionen überschreiten kann.

### en

**New features and improvements:**

* Shipping labels from the Shopware bulk edit order view are now sorted by ordernumber.
* It is now possible to create enclosed return labels for the DHL Warenpost product.
* The DHL Warenpost product now supports the Retail outlet routing, Preferred location and Preferred neighbour services.

**Bug fixes:**

* The fields street, house number, zipcode and city may now be empty.
* The rounding of item weights when creating export documents has been improved so that now the total weight of a package cannot exceed the sum of the individual items.


## 1.20.0

### de

**Neue Funktionen und Verbesserungen:**

* Fügt die Möglichkeit hinzu, über die Shopware Mehrfachänderung von Bestellungen Versandetiketten zu erstellen.

### en

**New features and improvements:**

* Adds the ability to create shipping labels via Shopware bulk edit order.


## 1.19.0

### de

**Neue Funktionen und Verbesserungen:**

* Die Services "Übernahme der Einfuhrabgaben" und "Zustellung zur nächsten Annahmestelle" stehen bei der Versandettikettenerstellung zur Verfügung.

**Fehlerbehebungen:**

* Behebt einen Fehler beim Abruf der Vertragsdaten aus dem Geschäftskundenportal unter PHP 8.0 und neuer.
* Behebt einen Fehler bei der Versandettikettenerstellung.

### en

**New features and improvements:**

* The services "Postal Delivery Duty Paid" and "Closest Droppoint Delivery" can be selected during shipment label creation.

**Bug fixes:**

* Fixes an error during the retrieval of contract data from the business customer portal in PHP 8.0 and above.
* Fixes an error during shipment label creation.


## 1.18.3

### de

**Neue Funktionen und Verbesserungen:**

* Die Aufteilung von Straße in Straßenname und Hausnummer wurde verbessert.

**Fehlerbehebungen:**

* Behebt einen Fehler in der Storefront in Shopware Version 6.4.13.0 und neuer.
* Behebt einen Fehler bei der Deinstallation in Shopware Version 6.4.15.0 und neuer.

### en

**New features and improvements:**

* The splitting of street into street name and house number has been improved.

**Bug fixes:**

* Fixes an error in the storefront in shopware version 6.4.13.0 and above.
* Fixes an error during the deinstallation in Shopware version 6.4.15.0 and above.


## 1.18.2

### de

**Fehlerbehebungen:**

* Das DHL Wunschpaket Feature im Checkout funktioniert nun wieder.
* Behebt einen Fehler bei der Installation in Shopware Version 6.4.12.0 und neuer.

### en

**Bug fixes:**

* The DHL Wunschpaket feature in the checkout is now working again.
* Fixes an error during the installation in Shopware version 6.4.12.0 and above.


## 1.18.1

### de

**Fehlerbehebungen:**

* Diese Version ist wieder kompatibel mit Shopware version 6.4.15.0.

### en

**Bug fixes:**

* Fixes compatibility to Shopware version 6.4.15.0.


## 1.18.0

### de

**Neue Funktionen und Verbesserungen:**

* Fehlermeldungen bei der Erzeugung von Versandetiketten werden übersetzt.

**Fehlerbehebungen:**

* Behebt einen Fehler beim Importieren von Bestellungen.

### en

**New features and improvements:**

* Errors during creation of shipping labels will be translated.

**Bug fixes:**

* Fixes an error when importing orders.


## 1.17.3

### de

**Fehlerbehebungen:**

* Behebt einen Fehler bei der Erzeugung von Versandetiketten.

### en

**Bug fixes:**

* Fixes an error in the creation of shipping labels.


## 1.17.2

### de

**Fehlerbehebungen:**

* Behebt einen Fehler bei der Erzeugung von Versandetiketten.

### en

**Bug fixes:**

* Fixes an error in the creation of shipping labels.


## 1.17.1

### de

**Fehlerbehebungen:**

* Behebt einen Fehler bei der Erzeugung von Versandetiketten.

### en

**Bug fixes:**

* Fixes an error in the creation of shipping labels.


## 1.17.0

### de

**Neue Funktionen und Verbesserungen:**

* Unter _Einstellungen -> Versandetiketten DHL_ kann jetzt direkt die Registrierung für einen DHL Geschäftskundenvertrag gestartet werden.

**Anforderungen:**

* Das Plugin erfordert nun mindestens Shopware Version 6.4.5.0.

### en

**New features and improvements:**

* Under _Settings -> Shipping labels DHL_ the registration for a DHL business customer contract can now be started directly.

**Requirements:**

* The plugin now requires at least Shopware version 6.4.5.0.


## 1.16.1

### de

* Internes Release

### en

* Internal release

## 1.16.0

### de

**Neue Funktionen und Verbesserungen:**

* Verbessert die Fehlermeldung in der Administration beim Erstellen eines Versandetikettes wenn der Nachnahmebetrag fehlt obwohl Nachnahme in den Optionen aktiviert ist.
* Bei vollständiger Deinstallation werden nun auch E-Mail-Templates entfernt.

**Anforderungen:**

* Das Plugin erfordert nun mindestens Shopware Version 6.4.4.1.

### en

**New features and improvements:**

* Improves the error notification in the administration when creating a shipping label and the "Cash on delivery amount" value is missing even though "Cash on delivery" is activated in the options.
* Mail templates will be removed when uninstalling the plugin completely.

**Requirements:**

* The plugin now requires at least Shopware version 6.4.4.1.


## 1.15.1

### de

**Fehlerbehebungen:**

* Die Zugangsdaten zum Geschäftskundenportal werden nicht mehr als fehlerhaft erkannt, wenn diese zu einem
  Systembenutzer gehören.
* Behebt ein Problem bei der Verwendung des Extension-Frameworks von Shopware unter Composer 2.2.x.

### en

**Bug fixes:**

* The credentials for the business customer portal are no longer recognized as incorrect if they belong to a system
  user.
* Fixes an issue when using Shopware's extension framework with Composer 2.2.x.


## 1.15.0

### de

**Neue Funktionen und Verbesserungen:**

* Einige Fehlermeldungen, die angeben, warum ein Etikett nicht erstellt werden konnte, wurden verbessert.

### en

**New features and improvements:**

* Some error messages indicating why a label could not be created have been improved.


## 1.14.2

### de

**Fehlerbehebungen:**

* Gespeicherte Adressen innerhalb eines Kundenkontos können kundenseitig wieder über die Storefront bearbeitet werden.
* Die Vorauswahl eines Versanddienstleisters für eine Versandart funktioniert jetzt auch ab Shopware Version 6.4.9.0 wieder korrekt.

### en

**Bug fixes:**

* Saved addresses within a customer account can again be edited by the customer in the storefront.
* The preselection of a shipping service provider for a shipping method now also works correctly for Shopware version 6.4.9.0 and above.


## 1.14.1

### de

**Fehlerbehebungen:**

* Korrigiert einen Fehler, sodass die Dateiendung (".pdf") wieder korrekt an Versandetiketten angefügt wird.

### en

**Bug fixes:**

* Fixes a bug so that the file suffix (".pdf") is correctly added to shipping label files.


## 1.14.0

### de

**Fehlerbehebungen:**

* PDF-Dateien von Versandlabels sind nun sinnvoll benannt.
* Das Logo des Versanddienstleister wird nun neben dem Namen im Dropdown-Menü angezeigt.

### en

**Bug fixes:**

* PDF files of shipping labels are now named in a meaningful way.
* The logo of the shipping provider is now displayed next to the name in the drop-down menu.

## 1.13.0

### de

**Neue Funktionen und Verbesserungen:**

* Die DHL Standortsuche ist nun sowohl im Checkout als auch im Kundenaccount verfügbar.
* DHL Warenpost International ist nun als DHL Produkt verfügbar.

**Fehlerbehebungen:**

* Zusätzliche Pflichtfelder wie die Telefonnummer werden nun bei Nutzung der Eingabefelder für Packstationen, Postfilialen und Paketshops angezeigt.

### en

**New features and improvements:**

* The DHL Location Finder is now available in the checkout as well as in the customer account.
* DHL Warenpost International is now available as a DHL product.

**Bug fixes:**

* Additional required fields like the phone number will now be shown during usage of the input fields for packing stations, post offices and parcel shops.


## 1.12.2

### de

**Fehlerbehebungen:**

* Behebt einen Fehler, der das Aufgeben einer Bestellung verhinderte.

### en

**Bug fixes:**

* Fixes an error which prevented checkout.


## 1.12.1

### de

**Fehlerbehebungen:**

* Behebt einen Fehler bei der Erzeugung von Versandetiketten.

### en

**Bug fixes:**

* Fixes an error in the creation of shipping labels.


## 1.12.0

### de

**Neue Funktionen und Verbesserungen:**

* Der Service Filial-Routing ist nun bei der Labelerstellung verfügbar.
* Die DHL Wunschzustellung ist nun im Plugin verfügbar und kann im Checkout angezeigt werden.

### en

**New features and improvements:**

* The service for parcel outlet routing is now available during the label creation.
* The DHL preferred delivery options can now be used in the plugin and can be displayed during checkout.


## 1.11.0

### de

**Fehlerbehebungen:**

* Behebt einen Fehler beim automatischen Abgleich der Vertragsdaten.
* Aktivierte Optionen, die für ein bestimmtes Produkt nicht zur Verfügung stehen, werden bei der Labelerzeugung nun nicht mehr berücksichtigt.

### en

**Bug fixes:**

* Fixes an error in the automatic synchronisation of contract data.
* Activated options that are not available for a specific product are now no longer taken into account when generating labels.

## 1.10.2

### de

**Fehlerbehebungen:**

* Behebt einen Fehler beim automatischen Abgleich der Vertragsdaten.

### en

**Bug fixes:**

* Fixes an error in the automatic synchronisation of contract data.


## 1.10.1

### de

**Fehlerbehebungen:**

* Das Plugin lässt sich jetzt wieder ohne Fehler installieren.

### en

**Bug fixes:**

* The plugin can now be installed again without errors.


## 1.10.0

### de

**Fehlerbehebungen:**

* Reaktiviert den automatischen Abgleich der Vertragsdaten.

**Neue Funktionen und Verbesserungen:**

* Die Sichtbarkeit der Eingabefelder für Packstationen, Postfilialen und Paketshops in der Storefront kann nun konfiguriert werden.
* Die Konfiguration des Versanddienstleisters in der Versandart wurde überarbeitet.


### en

**Bug fixes:**

* Reactivates the automatic synchronisation of contract data.

**New features and improvements:**

* The visibility of the input fields for packing stations, post offices and parcel shops in the storefront can now be configured.
* The configuration of the shipping service provider in the shipping method has been reworked.

## 1.9.0

### de

**Fehlerbehebungen:**

* Die zur Verfügung stehenden Incoterms wurden aktualisiert. Bitte prüfe deine ausgewählten Incoterms, weil manche Incoterms nicht mehr zur Verfügung stehen.
* Tracking-Codes stornierter Versandetiketten werden in der Detailansicht einer Bestellung nun nicht mehr im Bereich "Sendungsnummern" angezeigt.


### en

**Bug fixes:**

* The list of available incoterms has been updated. Please check your selected Incoterms, because some Incoterms are no longer available.
* Tracking codes of cancelled shipping labels are now no longer displayed in the "Track and trace codes" section in the details section of an order.

## 1.8.6

### de

**Fehlerbehebungen:**

* Das Plugin unterstützt nun Versionen 1 und 2 von Monolog.
* Deaktiviert den automatischen Abgleich der Vertragsdaten aufgrund von Änderungen am DHL-Geschäftskundenportal.


### en

**Bug fixes:**

* The plugin now supports versions 1 and 2 of monolog.
* Disables automatic reconciliation of contract data due to changes on the DHL Business Customer Portal.


## 1.8.5

### de

**Neue Funktionen und Verbesserungen:**

* Das Plugin unterstützt nun Shopware Version 6.4.3.0.

### en

**New features and improvements:**

* The plugin now supports Shopware version 6.4.3.0.


## 1.8.4

### de

**Fehlerbehebungen:**

* Das Plugin lässt sich jetzt wieder ohne Fehler installieren.

### en

**Bug fixes:**

* The plugin can now be installed again without errors.


## 1.8.3

### de

**Fehlerbehebungen:**

Das Plugin lässt sich nun wieder deinstallieren.

### en

**Bug fixes:**

The plugin can now be uninstalled again.


## 1.8.2

### de

**Fehlerbehebungen:**

* Das Plugin lässt sich nun wieder ohne Fehler aktualisieren.

### en

**Bug fixes:**

* The plugin can now be updated again without errors.


## 1.8.1

### de

**Fehlerbehebungen:**

* Der Link zur Versandverfolgung führt jetzt wieder auf die korrekte Seite bei DHL.

### en

**Bug fixes:**

* The tracking link now routes to the correct dhl page again.


## 1.8.0

### de

**Neue Funktionen und Verbesserungen:**

* Das Plugin unterstützt nun Shopware Version 6.4.0.
* Die Einstellungen für die automatische Gewichtsberechnung können nun pro Versandart festgelegt werden.

**Fehlerbehebungen:**

* Die Größe der angelegten Log-Dateien auf dem Server wurde reduziert.

**Anforderungen:**

* Das Plugin erfordert nun mindestens Shopware Version 6.4.0.

### en

**New features and improvements:**

* The plugin now supports Shopware version 6.4.0.
* The settings for automatic weight calculation can now be defined per shipping method.

**Bug fixes:**

* The size of the created log files on the server has been reduced.

**Requirements:**

* The plugin now requires at least Shopware version 6.4.0.


## 1.7.4

### de

**Fehlerbehebungen:**

* Beim automatischen Abruf der Vertragsdaten aus dem Geschäftskundenportal werden nun auch die Vertragsdaten für ein Warenpost-Produkt übernommen.
* Versandetiketten können nun auch für Bestellungen, die leere Positionen beinhalten, erstellt werden.
* Das Plugin lässt sich nun wieder unter Shopware 6.3.2.* installieren und aktualisieren.

### en

**Bug fixes:**

* When automatically retrieving contract data from the business customer portal, the contract data for a "Warenpost" product will now also be retrieved.
* Shipping labels can now be created for orders that contain custom order line items.
* The plugin can now be installed and updated again under Shopware 6.3.2.*.

## 1.7.3

### de

**Fehlerbehebungen:**

* Die Produkte für Österreich wurden entfernt, da DHL den Versand von Paketen aus Österreich nicht mehr anbietet.
* Manuelle Änderungen an Paketen beim Erstellen von Versandetiketten werden wieder korrekt übernommen.
* Die Auswahl im Feld "Wunschtag" wird wieder korrekt übernommen.

### en

**Bug fixes:**

* The products for Austria have been removed because DHL no longer offers shipping of packages from Austria.
* Manual changes to parcel items are correctly persisted when creating shipping labels.
* The selection in the "Preferred Day" input field is applied correctly again.


## 1.7.2

### de

**Fehlerbehebungen:**

* Für die Erzeugung eines Labels wird nun wieder das ausgewählte Produkt verwendet.
* Die Gewichte für die Positionen eines Paketes werden nun nicht mehr fälschlicherweise durchgestrichen.

### en

**Bug fixes:**

* The selected product will now be used again to create the label.
* The weights for the positions of a parcel are now no longer striked through incorrectly.


## 1.7.1

### de

**Fehlerbehebungen:**

* Das Plugin lässt sich nun wieder installieren, wenn das Plugin _Pickware ERP Starter_ bereits installiert ist.

### en

**Bug fixes:**

* The plugin can now be installed again if the plugin _Pickware ERP Starter_ is already installed.


## 1.7.0

### de

**Neue Funktionen und Verbesserungen:**

* Für internationale Sendungen lässt sich nun eine "Vorausverfügung" angeben, mit der konfiguriert werden kann, was mit
 der Sendung in dem Fall passiert, dass sie nicht zugestellt werden kann.

### en

**New features and improvements:**

* For international shipments, an "endorsement" can now be specified to configure what happens to the shipment in the
event that it cannot be delivered.


## 1.6.3

### de

**Fehlerbehebungen:**

* Es ist jetzt möglich, Versandetiketten bei Verwendung unterschiedlicher Zeitzonen zu erstellen.

### en

**Bug fixes:**

* It is now possible to create shipping labels when using different timezones.


## 1.6.2

### de

**Fehlerbehebungen:**

* Es ist jetzt möglich Versandetiketten für Bestellungen zu erzeugen, die "Custom Products" enthalten.

### en

**Bug fixes:**

* It is now possible to create shipping labels for orders that contain "Custom Products".

## 1.6.1

### de

**Fehlerbehebungen:**

* Die Liste der Versandetiketten wird korrekt in der Bestelldetailseite angezeigt, auch wenn für ein Versandetikett kein Dokument erzeugt werden konnte.

### en

**Bug fixes:**

* The list of shipping labels in the order detail page is correctly displayed even if there are shipping labels without documents.


## 1.6.0

### de

**Neue Funktionen und Verbesserungen:**

* **Beilegeretouren**: Es lässt sich jetzt zusammen mit einem Versandetiketten ein Retourenetikett erstellen, welches dem Paket beigelegt werden kann.
* Für Exportdokumente kann nun "Handelswaren" als Sendungstyp eingestellt werden.
* In der Storefront lässt sich nun eine Packstations-Adresse (mit Packstationsnummer und Postnummer) eingeben.
* In der Storefront lässt sich nun eine Postfilialen-Adresse (mit Filialnummer und Postnummer) eingeben.
* Es lässt sich nun eine Zollkennnummer in den Einstellungen hinterlegen, die in das entsprechende Feld auf einem CN23-Exportdokument abgedruckt wird.
  * Eine solche Zollkennnummer kann auch für den Empfänger angegeben werden.

**Fehlerbehebungen:**

* Die Zugangsdaten zum Geschäftskundenportal werden nicht mehr als fehlerhaft erkannt, wenn diese zu einem Systembenutzer gehören.

### en

**New features and improvements:**

* **Enclosed return labels**: It is now possible to create a return label together with a shipping label, which can be enclosed to the package.
* For export documents, "Sale of goods" can now be set as the shipment type.
* Supports easier submission of DHL Packstation information (Packstation Number and PostNumber) in the Storefront.
* Supports easier submission of Deutsche Post post office information (Post office number and PostNumber) in the Storefront.
* It is now possible to define a customs reference number in the settings, which will be printed in the corresponding field on a CN23 export document.
  * Such a customs reference number can also be specified for the recipient.

**Bug fixes:**

* The credentials for the business customer portal are no longer recognized as incorrect if they belong to a system user.


## 1.5.0

### de

**Neue Funktionen und Verbesserungen:**

* Das Plugin unterstützt nun Shopware Version 6.3.2.0.

### en

**New features and improvements:**

* The plugin now supports shopware version 6.3.2.0.


## 1.4.0

### de

**Neue Funktionen und Verbesserungen:**

* Das Plugin unterstützt nun Shopware Version 6.3.1.

**Fehlerbehebungen:**

* Beim Erstellen eines Versandetikettes kann das Land für Absender- und Empfängeradresse nun wieder geändert werden.
* Die Bestellung kann nun wieder gespeichert werden, nachdem ein Versandetikett erzeugt wurde.

**Anforderungen:**

* Das Plugin benötigt nun mindestens Shopware Version 6.3.1.0.

### en

**New features and improvements:**

* The plugin now supports shopware version 6.3.1.

**Bug fixes:**

* When creating a shipping label the country for sender and recipient address can now be changed again.
* The order can now be saved again after a shipping label has been created.

**Requirements:**

* The plugin now requires at least Shopware version 6.3.1.0.


## 1.3.0

### de

**Neue Funktionen und Verbesserungen:**

* Das Plugin kann jetzt optional unter Beibehaltung aller Daten deinstalliert werden.
* Das Plugin unterstützt nun Shopware Version 6.3.0 (ab Version 6.3.0.2).

**Fehlerbehebungen:**

* Der Adresszusatz wird nun auf das Versandetikett gedruckt.
* Die Versanddienstleisterkonfiguration zu einer neu angelegten Versandart wird jetzt gespeichert.
* Der Wert für das Feld "Telefonnummer" im Versandetiketten-Dialog wird nun wieder angezeigt.

**Anforderungen:**

* Das Plugin benötigt nun mindestens Shopware Version 6.3.0.2.

### en

**New features and improvements:**

* The plugin can now optionally be uninstalled while retaining all data.
* The plugin now supports shopware version 6.3.0 (from version 6.3.0.2).

**Bug fixes:**

* The additional address line is now printed on the shipping label.
* The shipping provider config for a newly created shipping method is now saved.
* The value for the "phone number" field in the shipping label dialog is now displayed again.

**Requirements:**

* The plugin now requires at least Shopware version 6.3.0.2.


## 1.2.0

### de

**Neue Funktionen und Verbesserungen:**

* Das Plugin unterstützt nun Shopware Version 6.2.3.

### en

**New features and improvements:**

* The plugin now supports Shopware version 6.2.3.


## 1.1.0

### de

**Neue Funktionen und Verbesserungen:**

* Es lassen sich nun Versandetiketten für das Produkt **DHL Warenpost** erstellen.

**Fehlerbehebungen:**

* Die Aktualisierung des Plugins ist nun wieder möglich, auch wenn das Plugin deaktiviert ist.

**Sonstiges: **

* Die Produkte **DHL Paket Taggleich** und **DHL Paket Wunschzeit** wurden entfernt, das sie nicht mehr von DHL angeboten werden.

### en

**New features and improvements:**

* It is now possible to create shipping labels for the product **DHL Warenpost**.

**Bug fixes:**

* It is now possible to update the plugin again, even if the plugin is deactivated.

**Other:**

* The products **DHL Paket Taggleich** and **DHL Paket Wunschzeit** have been removed as they are no longer offered by DHL.


## 1.0.0

### de

**Neue Funktionen und Verbesserungen:**

* __Highlight:__ Es ist nun möglich für internationale Sendung automatisch Exportdokumente zu erstellen.
  * Die für den Export benötigten Zollinformationen lassen sich in den Produkten sowie unter _Einstellungen -> Plugins -> Versandetiketten allgemein_ hinterlegen.
* Falls eine Adresse unvollständig ist, wird im Dialog "Versandetikett erstellen" nun eine entsprechende Fehlermeldung angezeigt.
* Falls das Geburtsdatum für den Ident-Check nicht richtig eingegeben wurde, wird im Dialog "Versandetikett erstellen" nun eine entsprechende Fehlermeldung angezeigt.
* Das Plugin unterstützt nun Shopware Version 6.2.0.

**Fehlerbehebungen:**

* Vererbte Produktattribute, wie Gewicht und Beschreibung, werden bei der Versandetikettenerstellung jetzt korrekt aus Varianten übernommen.
* Mit den für den Test-Webservice hinterlegten Teilnahmenummern können ab sofort alle zur Verfügung stehenden Service-Optionen verwendet werden.
* Wenn ein in einer vorliegenden Kundenbestellung enthaltenes Produkt zwischenzeitlich gelöscht wurde, wird dieses bei der Versandetikettenerstellung weiterhin korrekt angezeigt und berücksichtigt.
* Das Fenster zur Versandetikettenerstellung öffnet sich nicht mehr ungewollt, nachdem ein Bestelldokument erstellt wurde.

**Anforderungen:**

* Im Anschluss an das Update, muss unter _Einstellungen -> System -> Caches & Indizes -> Löschen und Aufwärmen_ manuell der Cache geleert werden.
* Das Plugin benötigt nun mindestens Shopware Version 6.2.0.

### en

**New features and enhancements:**

* __Highlight:__ It is now possible to automatically create export documents for international shipments.
  * The required customs information can be stored in the products and under _Settings -> Plugins -> Shipping labels common_.
* If an address is incomplete, a corresponding error message is now displayed in the "Create shipping label" dialog.
* If the date of birth for the Ident-Check was not entered correctly, a corresponding error message is now displayed in the "Create shipping label" dialog.
* The plugin now supports Shopware version 6.2.0.

**Bug fixes:**

* Inherited product attributes, such as weight and description, are now considered correctly for variants when shipping labels are created.
* All available services can now be used with the participation numbers stored for the test web service.
* Even if a product contained in an existing customer order is deleted in the meantime, it is still displayed and taken into account correctly when creating shipping labels.
* The shipping label creation window no longer opens unintentionally after an order document has been created.

**Requirements:**

* After the update, the cache has to be cleared manually in _Settings -> System -> Caches & Indexes -> Clear and warm up caches_.
* The plugin now requires at least Shopware version 6.2.0.


## 0.3.3

### de

* Behebt einen Fehler, der dazu führte, dass sich das Plugin auf System, die keine Datenbank-Trigger unterstützen, nicht installieren ließ.

### en

* Fixes a bug that caused the plugin to not install on systems that do not support database triggers.


## 0.3.2

### de

* Behebt eine Inkompatibilität zu MariaDB, welche dazu führte, dass sich das Plugin nicht installieren ließ.

### en

* Fixes an incompatibility to MariaDB which caused the plugin not to install.


## 0.3.1

### de

* Behebt einen Fehler, der nach einem Update auf Version 0.3.0 dazu führen konnte, dass keine Versandetiketten mehr erstellt werden konnten.

### en

* Fixes a bug that could cause shipping labels not to be created after an update to version 0.3.0.


## 0.3.0

### de

* Diese Version ist kompatibel mit Shopware 6.1.

### en

* This version is compatible with Shopware 6.1.


## 0.2.1

### de

* Behebt eine Inkompatibilität zu MariaDB, welche dazu führte, dass sich das Plugin nicht installieren ließ.
* Behebt einen Fehler, der verhinderte, dass sich Versandetiketten erzeugen ließen, wenn für einen Artikel Länge, Breite und Höhe hinterlegt waren.

### en

* Fixes an incompatibility to MariaDB which caused the plugin not to install.
* Fixes a bug that prevented shipping labels from being created when length, width and height were defined for a product.


## 0.2.0

### de

* Diese Version ist kompatibel mit Shopware 6.0.0 EA2.

### en

* This version is compatible with Shopware 6.0.0 EA2.


## 0.1.0

### en

**Initial release including these features:**
* Support for creating DHL shipping labels for all DHL products,
* Assignment of shipping costs to shipping products,
* Automatic fetching of contract data from the DHL BCP,
* Automatic splitting of shipments into multiple packages,
* Automatic calculation of package weight,
* Support for the services cash on delivery, bulky goods, IdentCheck, visual check of age, Courier, personal handover and additional insurance,
* Check for address codability, and
* Support for GDPR-conformant processing and transfer of customer data.

### de

**Initiales Release mit den folgenden Features:**
* Erzeugen von Versandetiketten für alle DHL-Produkte,
* Zuordnung von Versandkosten zu Versandprodukten,
* Automatischer Abruf der Vertragsdaten aus dem DHL-Geschäftskundenportal,
* Automatische Aufteilung in mehrere Pakete,
* Automatische Versandgewichtsberechnung,
* Unterstützung der Services Nachnahme, Sperrgut, IdentCheck, Alterssichtprüfung, Kurier, persönliche Übergabe und zusätzliche Versicherung,
* Prüfung der Leitcodierbarkeit,
* Unterstützung für die DSGVO-konforme Verarbeitung und Übertragung von Kundendaten.
