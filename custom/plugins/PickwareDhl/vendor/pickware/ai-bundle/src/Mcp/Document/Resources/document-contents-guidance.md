---
name: document-contents
description: 'Reading stored invoices, delivery notes, credit notes and uploads stored as `pickware_document` records when the answer needs their contents, not just document metadata.'
metadata:
  relevant-tools: get_document_contents
---

# Reading document contents

For content questions, load only the required files with `get_document_contents`, read the returned attachments and name the source. A document record proves neither that a stored file is available nor what it says; metadata alone needs no file loading.

Pass the backing document record's ID, not its owner's ID. Choose `documentType` from the parameter's live descriptions by the entity the ID belongs to, not its technical document type or filename. The default `native` is an order `document`, reached through `order.documents`.

Files larger than 10 MiB cannot be loaded. If a file is missing, unreadable or oversized, state the current limitation. Do not infer contents from its type, number or filename, call it empty, render a replacement or promise to read it later.
