# 3.29.2
**Bug fixes:**

* Shipping costs of an order with sub-items keep their tax when the order is edited.
* After cancelling a free shipping label in the shipping label overview, navigation in the Administration works again.
* When shipping to a post office, Pickware DHL now also recognises the post number if other text precedes it in the address addition, such as "DHL-Nr.:" or "Kundennummer:". If it cannot be recognised unambiguously, a warning points out that the shipping label was created without a post number.