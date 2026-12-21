---
name: graphql
description: 'Reads shop data with GraphQL: discovers schema fields and runs read-only queries for lists, reports and exports, including related records in one query. Use for GraphQL requests or when selecting fields across related entities.'
metadata:
  relevant-tools: search_graphql_schema inspect_graphql_type execute_graphql_query
---

# Read shop data with GraphQL

Search for the fields the task needs with `search_graphql_schema`. It returns signatures, leading descriptions and a validated query template. Adapt that template to the requested fields, filters and page size; inspect unfamiliar types and input fields with `inspect_graphql_type`.

Run the query with `execute_graphql_query`. Select each record's `id`, including relationship rows and their related records. The result's `entityReferences` maps GraphQL IDs to record URNs: include each reported row's own URN and the related records' URNs beside the requested numbers or codes. Copy these references directly; no entity lookup is needed.

Schema visibility does not grant access. Report execution errors and distinguish partial data from an empty result. Request at most 50 records per connection and follow `pageInfo` when the task needs more. Mutations and subscriptions are unavailable.
