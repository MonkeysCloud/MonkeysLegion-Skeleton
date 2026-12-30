# MonkeysLegion for Laravel developers

Start a separate MonkeysLegion app. Move behavior a route at a time and keep the original app available until you can compare responses, authorization, and persisted data. This is a migration guide, not a drop-in compatibility layer.

| Laravel | MonkeysLegion | What to verify |
| --- | --- | --- |
| Route files and controllers | [Route attributes](routing.md) on [controllers](controllers.md) | Named paths, ordering and middleware on each endpoint. |
| Form requests and container injection | Controller DTOs and constructor injection | Validation errors, status codes and coercion; move authorization into an explicit policy or middleware. |
| Eloquent models and query scopes | [Entity mappings](entities.md) and repositories | Primary keys, casts, timestamps and relationship loading; keep queries outside controllers. |
| Blade | [MonkeysLegion templates](templates.md) | Convert to `.ml.php`. Verify escaping, component arguments, layout sections and form tokens. |
| Livewire | Live starter and Live components | Rebuild state and actions; verify authorization on each sensitive action. Do not carry over browser-supplied state as trusted data. |
| Sanctum | Explicit browser-session or API-token authentication | Preserve CSRF for cookie-authenticated requests and provision new API credentials; do not reuse token storage or assume cookie compatibility. |
| Horizon and Laravel queues | Queue workers and application monitoring | Do not share serialized job payloads. Drain or translate jobs before cutover; verify retries and failed-job handling. Do not assume Horizon dashboard parity. |

For a first vertical slice, port one read-only route and its repository, compare rendered output, then port a protected write with validation and authorization tests. Move stateful jobs and login last, and rehearse rollback. Use the [security guide](security.md) when changing browser authentication or trust boundaries.
