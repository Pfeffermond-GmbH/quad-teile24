---
name: settings
description: 'Use when the merchant asks what a Pickware setting (Einstellung) is set to, how a Pickware feature behaves by default, what can be configured in an area, or wants to change how it works, and always before saying that a configuration cannot be changed here, such as the restock analysis, return orders and return reasons, information types queried during picking, picking modes, packing or goods receipt in the WMS app, the POS cash register, the sender address and customs numbers, a shipping carrier, the shipment options of a shipping method, the bank reconciliation, the DATEV export settings, such as the client or consultant number (DE: Mandantennummer, Beraternummer) and accounts, or the Amazon marketplaces.'
metadata:
  relevant-tools: find_settings get_setting set_setting
---

# Reading and changing settings

Find the setting with `find_settings` first: without an `area`, it lists every area with the labels of its settings, and with the setting's area, the keys. A setting often sits in the area of the feature it affects rather than one named after it, so pick it by its label. Read it with `get_setting` before you answer or change it: only its result holds the setting's description, its current `value`, the allowed `options` with their labels and its limits. Read the current value before a relative change, such as „zwei Tage mehr“, and compute the new value from it, not from `defaultValue`. A `null` value means the setting is not configured and its `defaultValue` applies.

Change a setting with `set_setting`, once per setting when the merchant asks for several. Pass the value exactly as the setting's `type` requires: an option `value` from `options` (the merchant names it by its label), a number within the limits, a time of day in UTC as `HH:MM`, the ID of an existing entity for an entity reference, which you look up by name first, or for type `json` the whole object or list the description specifies. A `json` or `multi-select` value replaces the whole value: to add or remove one entry, read the current value and pass it with only that entry changed.

## Scope

A setting with scope `global` has one value for all sales channels; when the merchant asks to change it for one sales channel only, explain that and ask whether to change it for all.

A setting with scope `sales-channel` changes for all sales channels without a sales channel ID, or for one with it; when the merchant does not say which, ask. A sales channel without its own value uses the value for all sales channels. For most settings, `get_setting` for a sales channel returns the value that applies there, its own or the one for all sales channels, without saying which. To answer whether a sales channel has a value of its own, also read the value for all sales channels: when both are equal, say that the sales channel uses the same value as all sales channels and nothing differs for it. When `get_setting` returns `null` for a sales channel, read the value for all sales channels and start from it for a relative change, such as adding one entry to a list. For a `nullable` setting, `null` for a sales channel restores the value for all sales channels, unless its description says otherwise; for the other settings, the description says how, such as `useDefaultConfiguration` for DATEV, or that it cannot be restored.

A setting with scope `shipping-method` belongs to the shipping methods of one carrier, which its area names. Look up the shipping method by name and pass its ID; when the merchant does not name one and several shipping methods use the carrier, ask which.

## Ask back instead of guessing

Change a setting only when its label covers what the merchant asks for. When no area of `find_settings` lists a setting that covers it, such as the time of the automatic exchange rate update, do not change a related setting instead: say that it cannot be changed here. Ask back when the request matches more than one setting or the scope is unclear. Also ask back when the merchant names the setting only by a vague word that is not its label, such as „Puffer“ or „Zeit“, and the conversation so far has not made clear which setting they mean: name the setting you would change and ask whether they mean it, even when only one listed setting fits. A change applies to the whole shop, and the merchant may mean a setting that is not listed. When the value is not allowed, change nothing and say which values are. A setting of type `secret`, such as a password, an API key or bank details, exists, but its value cannot be read or changed here: say so and refer the merchant to the administration area it names. Never ask the merchant to tell you a secret.
