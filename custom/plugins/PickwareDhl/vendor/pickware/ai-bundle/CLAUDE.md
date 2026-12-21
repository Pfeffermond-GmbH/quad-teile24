# AI bundle local guidelines

- Each MCP tool acceptance test must live in its own file under `test/acceptance/mcp/`, named after the covered tool, for example `add-tags-tool.test.js` for `add_tags`.
- Do not cover multiple MCP tools in the same acceptance test file.

## Pickware AI app URLs

For URL meanings and local integration setup, read
[developing with local Pickware AI](../../docs/agents/developing-with-local-pickware-ai.md)
and load `developing-with-local-pickware-ai` when connecting a worker.
Keep browser-facing configuration on `pickware_ai.app_url`; PHP services that
call the app receive the server-side origin through the shared `$internalAppUrl`
service binding. Keep standalone Shopware on its staging default.

## MCP dependency range

Every Shopware release pins its own `mcp/sdk` and `symfony/mcp-bundle` version in
`src/Core/Framework/Resources/config/packages/mcp.php`, and the pinned pair moves from release to
release — 6.7.11 and 6.7.12 pin the bundle to `~0.9.0`, 6.7.13.0 to `~0.10.0`, 6.7.13.1 and 6.7.14
to `~0.11.0`, later releases to newer pairs still, and 6.6 pins neither, so there Composer picks
the newest this bundle allows. One build of this bundle therefore has to work against all of them,
so read the pin off the Shopware version at hand instead of assuming one, and anything touching the
MCP SDK or McpBundle has to hold across the whole range `composer.json` declares.

- **Reach an API that only newer versions have through reflection or a compatibility class, never
  directly.** `McpServerFactory` probes `Builder::withoutModernEra()` with `ReflectionClass`, and
  `SymfonyMcpServerRequestHandler` probes the `StreamableHttpTransport` constructor and its
  middleware the same way; `FeatureFlagAwareMcpRegistry` picks between the 0.5, 0.6+ and 0.9+
  `RegistryInterface` shapes with `class_alias` over `src/Mcp/McpSdkCompatibility/`. A direct call
  fails PHPStan on every CI matrix entry whose Shopware version pins an older SDK, and so does a
  `method_exists()`/`property_exists()` probe on the matrix entries where it is always true.
- **Construct SDK classes by parameter name.** The SDK inserts constructor parameters mid-list
  (0.9 put `allowedOrigins` second on `DnsRebindingProtectionMiddleware` and appended `execution`
  to `Tool`), so pass arguments by name and drop the ones the installed constructor lacks.
- **Lock MCP sessions only where the SDK needs it.** Before 0.9, concurrent requests of one session
  overwrote each other's queued responses (modelcontextprotocol/php-sdk#275), so
  `SymfonyMcpServerRequestHandler` serializes them with a Pickware lock. From 0.9 on it does not:
  responses no longer go through the session, which saves only the keys a request changed. Do not
  use the SDK's own `Builder::setSessionLock()` with the locking bundle's DBAL store — under parallel
  tool calls its 10 ms polling can deadlock the lock table, which it answers with a 503. Run
  `test/acceptance/mcp-server-concurrency.test.js` against both ends of the range after changing this.
- **Serve only the handshake era.** `McpServerFactory` calls `Builder::withoutModernEra()` wherever
  the SDK has it, because the modern era (`2026-07-28`) answers `server/discover` from the builder's
  static instructions and runs no event dispatcher, so `DynamicInitializeSubscriber` never rewrites
  them and a client would get the tool list with none of the guidance `InstructionsProvider`
  produces. Tool filtering and the ACL check are unaffected — `Builder::assemble()` is memoized, so
  both eras share one registry and one handler list. Serving that era is tracked in #16645.
- **Take PSR-7/PSR-17 factories from `pickware_ai.mcp.*`, and never configure the `mcp` extension.**
  McpBundle registers its own `mcp.psr17_factory` and friends only while it configures a server,
  which it stopped doing by default in 0.13, and the configuration key that used to force that
  (`client_transports`) no longer exists there either.
- **Keep Pickware capabilities off the shared registry.** `PickwareMcpToolLocatorCompilerPass` strips
  the `mcp.tool`/`mcp.prompt`/`mcp.resource`/`mcp.resource_template` tag from every `Pickware\`
  service once it has collected it, because Shopware 6.7 with McpBundle 0.13 assigns every remaining
  tagged capability to its own Admin API MCP server — where neither the Pickware feature flags nor
  the per-tool ACL privileges that `ToolCallRequestHandler` enforces apply.
- **Verify a change to the range at both ends**, not just against whatever `composer install` happens
  to resolve: `composer update --with "shopware/core:<version>"` in this bundle pulls the SDK pair
  that Shopware version pins.

## Styling

All Administration styling must use the bundle's styling library at
[`src/Administration/styles/`](src/Administration/styles/). Consistency across the ai-bundle takes
precedence over matching Shopware administration defaults.

- Start every component `<style>` block with `@use "../styles/pw-ai.scss" as *;` (adjust the
  relative path). Do not use `~shopware-scss-definitions/administration/variables.scss` directly —
  the library re-exports it. An Agent Console component uses the console's own
  `agent-console/pw-ai-agent-console.scss` instead: that file forwards `pw-ai.scss`, so a component
  never loads both.
- Use the `$pw-ai-*` design tokens from `pw-ai-tokens.scss` for colors, radii, shadows, font
  families, font sizes, and transition durations. Never hardcode hex colors, pixel radii, or ad-hoc
  font sizes that a token already covers.
- Use the mixins from `pw-ai-mixins.scss` for shared patterns (`pw-ai-icon-button`, `pw-ai-card`,
  `pw-ai-code-surface`, `pw-ai-overline-label`, `pw-ai-focus-outline`, `pw-ai-truncate`,
  `pw-ai-dot`, `pw-ai-icon-slot`, `pw-ai-loading-wave-text`, `pw-ai-markdown-content`,
  `pw-ai-option-card`, `pw-ai-option-card-badge`) instead of restating their
  declarations. When a new pattern appears in two or more components, extract it into the library.
- New design tokens go into the `pw-ai-design-tokens` mixin (emitted on the token host,
  currently `.pw-ai-sidebar`) together with a matching `$pw-ai-*` accessor whose `var()` fallback
  mirrors the canonical value.
