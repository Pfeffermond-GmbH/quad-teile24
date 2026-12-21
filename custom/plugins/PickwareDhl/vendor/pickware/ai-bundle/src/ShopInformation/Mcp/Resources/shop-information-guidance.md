---
name: shop-information
description: 'Shop identity settings for drafting customer/supplier messages, sender defaults and missing e-mail settings. For a sent message''s sender, use its actual From address rather than current configuration.'
metadata:
  relevant-tools: get_system_config_value
---

# The shop's name and contact address

The shop's base data (`Stammdaten`) are these system configuration values:

- `core.basicInformation.shopName`: the shop name used to write and sign messages.
- `core.basicInformation.email`: "Shop owner's email address" (DE: Shopbetreiber-E-Mail-Adresse), also a default mail sender. It does not establish a dedicated public contact mailbox.

## Drafting scope

For customer messages, use the relevant sales channel (`Verkaufskanal`), such as the order's channel. For supplier or other generic drafts, omit the channel ID to read global values. A channel's configured value overrides the global fallback; its `name`, `translated.name`, `shortName` and `homeName` are not the shop name.

## Mail sender

Sender resolution uses the message's channel regardless of recipient, including administrator mail: a message-specific sender first, then that channel's effective shop e-mail, then the mailer-configured sender if blank. The mailer fallback is not readable as a configuration value; ask the merchant for it when needed. Missing shop e-mail does not imply no sender.

For sent mail, inspect the message's actual From address; current settings do not prove its historical sender.

A `null` value means the requested setting is unconfigured. Ask the merchant for a missing name or address rather than inventing it.
