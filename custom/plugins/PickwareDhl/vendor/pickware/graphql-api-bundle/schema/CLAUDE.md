# GraphQL SDL artifacts — editing rules

These files are the **public contract** of the Pickware GraphQL API, consumed by client codegen,
documentation tooling and CI breaking-change checks. Every file here is diff-guarded: CI fails on any
drift between a committed snapshot and the live schema. [`README.md`](README.md) explains what each
file is, the stability policy, and how the guard is wired. Every rule below applies to a version's
`.webhook-topics.json` exactly as it applies to its `.graphql`: the two are regenerated, cut and
mirrored together. Each version has that pair once per deployment — `<version>.graphql` for the cloud
and `<version>.on-premises.graphql` for Shopware 6 installations (see
[Cloud and on-premises schemas](../../../docs/agents/graphql-conventions.md#cloud-and-on-premises-schemas)) —
and every rule applies to both.

## Never hand-edit a snapshot

- **`<YYYY-MM>.graphql` (stable cut):** a frozen contract. Keep an additive change out of it by
  setting `sinceVersion` (and `fieldSinceVersions()`) to the version that introduced it — never by
  editing the file.
- **`<YYYY-MM>-unstable.graphql` (dated beta):** content still evolves, but only via regeneration.
- **`unstable.graphql` (floating channel):** regenerated for you; never edited by hand. It is the only
  snapshot that contains elements gated by a development feature flag, each marked `@featureFlag(name: "…")`
  (see [Development feature flags](../../../docs/agents/graphql-conventions.md#development-feature-flags)).

Fixing a drifted snapshot by editing it produces a file that no longer matches the schema it claims
to describe, which is worse than the drift CI reported.

## Regenerating after an additive change

An additive change (a new exposure, field or mutation with no `sinceVersion`) lands in every version
whose contract is not frozen — the floating channel **and** every dated `-unstable` snapshot. Both
need regenerating, by different means:

- floating `unstable.graphql`: the `hk` fixer, or
  [`tools/scripts/regenerate-graphql-unstable-sdl.sh`](../../../tools/scripts/regenerate-graphql-unstable-sdl.sh)
- each dated `<YYYY-MM>-unstable.graphql` and its topic dump, in both deployments: by hand — the
  fixer does not touch these:

  ```bash
  tools/scripts/dump-graphql-sdl.sh <version> cloud
  tools/scripts/dump-graphql-sdl.sh <version> on-premises
  ```

  Never call `pickware-graphql:dump-schema` or `pickware-webhook:dump-topics` directly for an
  artifact here: the script boots the on-premises shop without the Shopify integration bundle, which
  only runs in the cloud, and a direct on-premises dump includes whatever Shopify contributes.

Adding, renaming or describing a webhook topic is such an additive change: it changes the topic dump
of every version that exposes the subject type.

Commit both. The script needs a live Shopware install with the `shopware-bundle-container-plugin`
composer-required; it routes each dump into DDEV itself when the worktree is DDEV-backed.

## Adding, cutting or dropping a version

Filenames here are owned by the `cut-graphql-api-version` skill. Do not create, rename or delete a
version file by hand.

## Mirror every version change into the docs site

`api-docs/schemas/<version>/schema.graphql` and `api-docs/schemas/<version>/webhook-topics.json` are
copies of the cloud files, and `api-docs/schemas/<version>/on-premises/` holds the copies of the
on-premises ones. Whenever you add, regenerate or drop a version here, mirror the change under
`api-docs/schemas/` in the same commit — `tools/scripts/check-graphql-schema-mirrors.sh --fix` does
the copying, and the same script fails as an hk step when a mirror drifts. See
[`api-docs/README.md`](../../../api-docs/README.md#updating-the-schema).
