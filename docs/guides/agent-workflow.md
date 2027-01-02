# Develop with a coding agent

Start with the project's `AGENTS.md` and the nearest working example or test. For a remote reference, open the matching release in `llms.txt`, then fetch only the guide you need. Use `llms-full.txt` for offline indexing or when you actually need the whole collection. The application template version and the framework dependency version are separate; check `composer.lock` or `composer show` before choosing examples.

## Pick the smallest useful context

| Task | Read first | Verify |
| --- | --- | --- |
| Add or change an endpoint | The nearest controller, route test, and [controller guide](controllers.md) | The focused HTTP test; include status, body, and denied access where applicable |
| Change routing or middleware | Existing route attributes and the [routing guide](routing.md) | The matching route and one request that should not match or pass |
| Change persistence | The repository, entity, and [entity guide](entities.md) | The repository test; check for per-row queries and unbounded results |
| Change a page | The template or frontend entry point and the [templates guide](templates.md) for `.ml.php` | The affected browser or HTTP path and an asset build if needed |
| Change auth | The existing guard and [authentication guide](authentication.md) | Allowed and denied requests; preserve the starter's session or bearer-token contract |
| Change config or services | The relevant `.mlc` block, DI definition, and [architecture guide](architecture.md) | Both HTTP and CLI startup; check production schema validation for new keys |

For Live and Inertia work, prefer the starter's local `AGENTS.md` and README over generic web examples. For a focused prompt, name the route or service, the behavior to preserve, and the test that should pass. Never paste a real `.env`, service credential, or production record into a prompt or test fixture.

Start with the smallest test that can prove the change. See [testing](testing.md) for broader verification. For long-lived workers, keep request and user state out of shared services; don't add new boot-time work just to make a dependency available.
