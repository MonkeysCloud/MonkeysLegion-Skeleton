# Security and support

See the [security policy](https://github.com/MonkeysCloud/MonkeysLegion-Skeleton/blob/main/SECURITY.md) for private reporting. Do not post credentials or unpublished vulnerability details in public issues.

## 2.x support

The framework, skeleton, and starter kits continue on the [2.x release line](release-policy.md). Support windows are announced separately and do not depend on a future major release. Check the security policy for currently supported versions and install the latest security patch on your supported line.

## Production checklist

- Set `APP_ENV=production` and disable `APP_DEBUG`. Isolate configuration and writable storage from the web root; point the web server at `public/` only. The bundled Compose stack is intended for local development.
- Provision unique application and JWT keys from a secret manager. Do not copy example values or reuse the same key between environments. Confirm the deployed framework version supports the configuration you enable.
- Terminate HTTP over TLS. Set `Secure` and `HttpOnly` on session cookies where applicable and configure `SameSite` for your intended cross-site use. Limit CORS origins to those your app actually uses. Configure only proxies you control as trusted, and have them normalize forwarding headers.
- Run authentication throttling, revocation and single-use challenge storage on a shared backend in multi-instance deployments. Use network access controls and credentials for Redis, and avoid evicting security state.
- Keep health, diagnostics and administration interfaces private or authenticated. Publish only the minimum liveness signal needed by the platform.
- Run `composer audit --locked` and review results from the exact dependency set deployed. Rebuild from a clean artifact rather than editing `vendor/` on servers.

### Deployment diagnostics (Phase 1 preview)

With the Phase 1 framework and CLI installed, run `php bin/ml doctor --json` in the deployment environment. It reads configuration without booting the application or writing a config cache, returns a nonzero exit code on errors, and reports check IDs without echoing secrets. Keep running `composer audit --locked` separately; the diagnostic does not query a registry or start application services.

### Browser requests and CSRF (Phase 1 preview)

The framework's session-backed middleware verifies a token on state-changing methods and rejects a cross-site `Sec-Fetch-Site` or an `Origin` different from the origin of `APP_URL`. Set `APP_URL` to the externally visible URL, including any non-default port. Requests without an `Origin` still need a valid token. Forms can continue to use `csrf_field()` and clients can use `X-CSRF-Token`. Rejections return HTTP 419 with `application/problem+json`.

`security.csrf.except` is empty by default. Use exact paths where possible; an entry ending in `/` covers that subtree. Only exempt routes that never authenticate through cookies. An `Authorization` header alone does not disable verification. Remove the obsolete `mode`, `enabled`, and cookie settings from older `security.csrf` blocks before enabling strict configuration validation.

## Threat model at a glance

| Boundary | STRIDE concerns | What to verify |
| --- | --- | --- |
| Browser → proxy → app | Spoofing, information disclosure, denial of service | TLS, trusted proxy configuration, request limits, redacted logs |
| Routing → auth → handler | Elevation of privilege, spoofing, repudiation | Explicit access policies, request-scoped identity, revocation, auditable decisions |
| Handler → database and view | Tampering, information disclosure | Bound parameters, authorized data access and context-appropriate escaping |
| App → storage and workers | Tampering, denial of service, information disclosure | Authenticated producers, isolated stores, validated records and bounded worker retries |
| Build → release → deployment | Tampering, elevation of privilege | Reviewed changes, minimum-permission CI, dependency audit and verified artifacts |

## Key rotation checklist

The Phase 1 framework `Encrypter` binding reads a base64-encoded 32-byte `APP_KEY` and up to eight comma-separated `APP_PREVIOUS_KEYS` from the environment, newest first. New writes use the active derived key; reads can use previous derived keys. This does **not** recover data encrypted directly with a raw legacy key or rotate JWT, queue, or session keys. Migrate those formats separately. For a rolling deployment, make both roots available to readers before switching writers to the new root.

1. Identify which key may be exposed and which instances and data depend on it. Restrict access to the affected system first.
2. Rotate JWT signing keys on all issuers and validators together. Expect old tokens to stop working unless your deployed version explicitly supports a rotation overlap. Notify users if they must sign in again.
3. Before rotating an application encryption key, inventory encrypted data and backed-up state. Re-encrypt or migrate data using a supported procedure; replacing the key without a plan can make existing data unreadable. If a queue or scheduler uses derived signing keys, also plan how to drain or discard existing work.
4. Refresh environment and configuration caches, restart workers, and verify auth, sessions, job processing and decryption. Revoke old keys once they are no longer needed. If a key is confirmed exposed, do not extend its use solely for a convenience overlap.
