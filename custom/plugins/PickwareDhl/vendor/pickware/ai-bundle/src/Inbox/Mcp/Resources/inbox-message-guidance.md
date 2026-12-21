---
name: inbox-messages
description: 'Inbox message types, field rendering, record references, translations and message-scoped replies. Read before sending an inbox message.'
metadata:
  relevant-tools: send_inbox_message
---

# Placing an inbox message

Your task determines whether to send a message and what to report. Put the finding and any required action in `body`; supporting details in the collapsed section are not immediately visible.

## `type`

- `contribution-required`: the message needs the operator to decide, answer or act. A deviation that needs the operator takes this type, not `deviation`.
- `deviation`: something went relevantly differently than intended, and nothing is needed from the operator.
- `result`: the message reports an outcome that was actually reached, such as an order created, an export written, a tag set or a check completed. A proposal or an expected effect is not a result.

Operators can discuss a message when its authoring agent still exists, chat is enabled and they have chat and MCP permissions. Completed messages and messages assigned to another user have locked input. The first conversational turn claims an unassigned message for that user; the conversation belongs to the shop, not privately to the user.

Ordinary messages use author-agent chat. Pickware working-method proposals tied to a review run use that run's review chat. The original message's actions decide the version as posted; a refined proposal is decided through its change card. Chatting does not overwrite the published message.

## Markdown and record references

`body` and the `text` of a `markdown` context element render GitHub-flavoured Markdown, including sanitized HTML.

In those two fields, `urn:pw:<entity-type>:<id>`, with the exact DAL `entityName` matching `[a-z_-]+` and the record's 32-character hexadecimal id, renders as a record reference. It shows a resolved label, otherwise the entity type. Navigation resolves independently: the reference is clickable only when a navigation target resolves.

Other displayed text fields are plain text: `subject`, `summary`, every `label`, `steps[].description`, key-value entries and `actions.description`. Markdown and URNs remain raw characters there. Structured machine payloads are not display text; an action's payload is handed to it when triggered.

## Deep dive

`steps` and `contextElements` render inside a "Deep dive" section below the body, which stays collapsed until the operator opens it.

`steps` lists the work steps behind the message, in order. Each step has a translated `label`, an optional plain-text `description` and an optional `confidenceScore` from 0 to 100.

`contextElements` render only in these three types:

| `type` | `payload` | Shown as |
| --- | --- | --- |
| `entity-reference` | `{ "entityName": "<DAL entityName>", "entityId": "<id>", "labelSnapshot": "<human-readable name>" }` | A record reference; the plain-text snapshot is a fallback between resolved label and entity type, not an override. Clickable only if navigation resolves. |
| `markdown` | `{ "text": "<Markdown>" }` | A Markdown text. |
| `key-value` | `{ "entries": [{ "label": "…", "value": "…" }] }` | A compact block of figures. |

Any other type shows the operator a "details unavailable" placeholder instead of its payload, and a context element's optional `label` is shown only then.

`actions` render separately as action buttons with an optional plain-text introduction, `actions.description`.

## Languages

`body`, every `steps[].description` and every key-value entry `label` are single strings in one language. `subject`, `summary`, every `steps[].label`, every context element `label`, `actions.description` and `actions.actions[].label` are translations: give both a `de` and an `en` text, each written in its own language. Machine values such as `type`, entity names and ids are never translated.

## Published messages

Sending always creates a new message; published text cannot be revised. Send a correction or a later outcome as a new message. State, assignment and chat session can change independently.
