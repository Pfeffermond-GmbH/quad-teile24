# Clone overwrite preflight

This fix preserves association overwrites and uses the existing DAL to check their field protection and create/update privileges before the real clone insert.
This implementation is used on the 6.7 plugin line.

## Where it intercepts the clone

`PreflightVersionManager::clone()` remembers the original overwrites, caller context, root entity and new clone ID for the duration of the parent call.
Core still loads the source, filters its fields, applies the repository's clone ID and merges overwrites using its existing implementation.
`PreflightEntityWriter::insert()` intercepts that exact root insert before calling the original writer.
It hands the already merged payload to `CloneOverwritePreflight`.
Matching accounts for an explicit root `id` overwrite, so changing that value cannot bypass validation.
There is no second source read or copy of core's clone filtering logic.
The pending interception is consumed before validation and restored in `finally`, including after exceptions and nested clone calls.
Ordinary writes outside that call are unchanged.

The plugin substitutes subclasses for two core services, keeping their inherited constructors and all other methods.
It does not change core files, serializer implementations, command classes or `WriteContext`.
The existing controller subscriber retains its earlier entity restrictions, request field checks and compatibility payload cleanup.
The preflight also preserves its narrow legacy promotion-counter exception: only `orderCount = 0` and `ordersPerCustomerCount = null` may bypass field protection, so older Administration clients can reset usage on a clone.
Other counter values remain protected.

```mermaid
flowchart TD
    A["Remember caller context and original overwrites"] --> B["Core loads, filters and merges the clone"]
    B --> C["Intercept root insert before persistence"]
    C --> D["A: extract full candidate in system scope"]
    D --> E["B: extract caller fields in caller scope"]
    E --> F["ACL: caller paths from B, operation types from A"]
    F --> G["Original writer executes the clone once"]
    E --> H["Reject before persistence if validation fails"]
    F --> H
```

## The important distinction: extracting is not writing

`WriteCommandExtractor` builds PHP command objects describing intended database operations.
It can query the database for existence, normalize values, generate IDs and run serializers and constraints.
It does not execute those commands.
Only the original writer, called after validation succeeds, executes the real clone write.
The preflight never calls the gateway's `execute()` method or dispatches the normal write-validation event to all subscribers.
It calls the ACL validator directly; extensions listening to its command ACL events can still run.

## Example: clone a product and change its existing tax

Assume the user has `product:create` and `product:read`, but lacks `tax:update`.
The source product references tax T, and includes media with a protected `fileSize` value.
The caller supplies:

```php
[
    'productNumber' => 'COPY-123',
    'tax' => ['id' => 'T', 'taxRate' => 7],
]
```

The already merged clone contains both copied source values and these caller values.
We must permit copying the source media's protected size, reject a caller's explicit size overwrite, and require `tax:update` for changing T.
Validating the whole merged payload in caller scope would wrongly reject copied protected fields.
Validating only the partial overwrites as a standalone create can fail because required values are supplied by the source.

## Extraction A: describe the complete candidate

First normalize the caller overwrites to generate nested IDs, then put those normalized values into the merged candidate.
This makes both preflight extractions refer to the same hypothetical nested records.
Extract the complete candidate in system scope into a temporary queue.
This permits protected values copied from the source.
At this stage even the caller's values are not yet trusted; this queue is never executed.

The queue describes the real operation types:

| Record | Candidate command | Reason |
| --- | --- | --- |
| New product P2 | Insert | The clone does not exist |
| Existing tax T | Update | The supplied ID exists |
| New copied product-media row M2 | Insert | Core removed its original primary key |

The DAL also consults queued inserts when deciding whether subsequent extraction addresses an existing record.
That allows the next step to inspect a partial overwrite without requiring every field of the copied record again.

## Extraction B: check only caller-supplied fields

Extract only the normalized caller overwrites into the same temporary queue, now in the original caller scope.
The ordinary DAL field-protection checks run here.
An explicit nested `fileSize` fails here; a size present only in the copied source never enters this extraction.
Providing the same value as the source still counts as explicit caller input and gets checked.

The newly appended commands identify which entity paths the caller touched.
However, their operation types cannot directly drive ACL checks: the queued product insert from A makes P2 look like an update in B.
Checking B's root command would wrongly require `product:update` to create a clone.

## ACL selection: caller paths from B, actual operations from A

For every command appended by B, select A's command for the same entity and command path.
The root therefore requires `product:create`, while the nested existing tax requires `tax:update`.
For a new nested tax, A contains an insert and requires `tax:create` instead.
Commands representing only copied associations are excluded unless caller extraction touches that path.
Object IDs deduplicate selected commands because normalization can produce several caller commands referring to one candidate command.

Pass those selected commands to the existing `AclWriteValidator` with the caller context.
The user in the example is rejected for missing `tax:update` before any clone write occurs.
With the necessary privilege, validation returns and the original writer performs its normal single write.

The ACL validator receives complete candidate command payloads; it does not run field write-protection checks over those payloads.
Field protection was already checked on caller input in B.
This distinction is why copied protected fields do not accidentally become forbidden again.

## Compatibility considerations

- This is a dry run, not a database transaction or a lock; existence can change before the actual write.
- Normalization and serialization run additional times; third-party serializers with side effects or non-repeatable transformations need review.
- IDs generated for the dry run need to agree between A and B, but are not imposed on the actual write.
- The candidate starts from core's merged payload and remerges normalized caller input with `array_replace_recursive`; verify feature-enabled list-field and custom normalization behavior before release.
- Path matching, especially translations, extension aliases and many-to-many mapping commands, is part of the security boundary and needs regression coverage.
- The source context's system-scope callers remain trusted, as in the localized core preflight.
- Service class substitution can conflict with other plugins replacing `VersionManager` or `EntityWriter`; inherited constructors reduce version coupling but do not eliminate it.
- Normal ACL validation may require Commercial child-entity privileges that bundle callers previously bypassed; preserving payload support does not prove permission compatibility.

## Validation

The focused tests construct a test-owned container using `CloneWriteProtectedFieldFix::buildContainer()`, exercising both service substitutions and the real parent clone/write methods against a database.
The subscriber tests and promotion regression also cover the existing request compatibility cleanup.
The same behavior is tested on stock Shopware tags `v6.7.15.0`, `v6.6.10.30` and `v6.5.8.19` with the corresponding plugin branch.
This covers representative releases, rather than every supported patch version.

Three regressions were also checked with the writer interception disabled: unauthorized shared-tax updates, many-to-many target updates and explicit protected media values passed through, causing the tests to fail.
The interception was restored afterwards.
Full CI and Commercial bundle duplication require their own integration runs.
