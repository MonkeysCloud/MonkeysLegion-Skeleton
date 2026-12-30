# MonkeysLegion for Symfony developers

Port a small feature into a new MonkeysLegion app before replacing the Symfony application. Reuse framework-independent PHP domain code where possible; adapt infrastructure contracts rather than assuming the two containers, template compilers, or transports are interchangeable.

| Symfony | MonkeysLegion | What to verify |
| --- | --- | --- |
| Attribute routes and HttpFoundation controllers | [Route attributes](routing.md), [controllers](controllers.md), and PSR-7 messages | Route names, parameter conversion, exception mapping and response types. Subscribers that affect the HTTP pipeline may become PSR-15 middleware. |
| Service container and bundle config | Constructor injection, providers, and `.mlc` configuration | Replace compile-time service aliases explicitly; review environment fallback and worker lifetimes. |
| Doctrine entities, repositories, migrations | [Entity mappings](entities.md), repositories, and SQL migrations | Validate mappings against a copy of the schema; compare joins, transactions and lifecycle behavior before switching writes. |
| Twig | [MonkeysLegion templates](templates.md) | Convert directives and components; verify escaping, URL generation, and CSRF fields instead of copying Twig extensions. |
| Security firewalls and voters | Authentication middleware and application authorization policies | Re-test anonymous, allowed, and denied requests; review policy semantics rather than copying voter priority rules. |
| Messenger transports and handlers | Queue jobs, workers, and handlers | Drain or translate messages; verify the retry schedule and failure handling. Do not reuse Symfony's serialized envelopes across runtimes. |

Start with a read-only endpoint and an integration fixture. Add an authenticated write and check that access decisions agree before migrating workers or sessions. Consult the [security guide](security.md) for TLS, trusted proxies, cookies, and key rotation.
