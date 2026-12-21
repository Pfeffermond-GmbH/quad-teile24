# 3.29.2
**Fehlerbehebungen:**

* Versandkosten einer Bestellung mit Unterpositionen behalten ihre Steuer, wenn die Bestellung bearbeitet wird.
* Nach dem Abbrechen eines freien Versandetiketts in der Versandetiketten-Übersicht funktioniert die Navigation in der Administration wieder.
* Beim Versand an eine Postfiliale erkennt Pickware DHL die Postnummer jetzt auch, wenn im Adresszusatz ein anderer Text davor steht, etwa „DHL-Nr.:“ oder „Kundennummer:“. Lässt sie sich nicht eindeutig erkennen, weist eine Warnung darauf hin, dass das Versandetikett ohne Postnummer erstellt wurde.