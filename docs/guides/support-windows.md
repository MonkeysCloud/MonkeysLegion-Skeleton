# MonkeysLegion 2.x support windows

**Maintainer-approved maintenance policy.** The rolling window takes effect when this policy is published on the default branch. For private reporting, see the [security policy](https://github.com/MonkeysCloud/MonkeysLegion-Skeleton/blob/main/SECURITY.md).

| Release | Support window | What to install |
| --- | --- | --- |
| Framework, Skeleton, and each official starter: newest stable 2.x minor in its own release stream | From availability on Packagist until that project publishes its next stable minor | Latest patch of that minor |
| Earlier 2.x minors | No routine fixes after the successor minor is available; exceptions require an explicit maintainer announcement | Upgrade to the currently supported minor |
| Independently versioned components | Follow the component's own release and security policy; its number need not match the framework | Latest compatible supported patch for that component |
| Prereleases and development branches | No support window | Use a stable release for production |

This policy keeps PHP 8.4 as the 2.x minimum. It does not promise a fixed number of months, concurrent LTS lines, or a future major release date. A newer patch replaces the previous patch as the recommended deployment on the same minor; it does not start a new minor window.

### Baseline at policy approval

| Distribution | Supported minor at approval | Latest verified patch at approval |
| --- | --- | --- |
| Framework | 2.4 | 2.4.0 |
| Skeleton | 2.5 | 2.5.3 |
| API starter | 2.4 | 2.4.2 |
| Live starter | 2.6 | 2.6.1 |
| Inertia starter | 2.5 | 2.5.1 |

This is a snapshot, not a live registry lookup. A published successor minor supersedes this table under the rolling policy above.

Use `composer show --locked` to identify the exact versions you deploy. Compare each project with its stable releases on Packagist; do not infer starter or component support from the Skeleton version. Follow the [security guide](security.md) for private reporting and the [2.x upgrade guide](upgrading-2x.md) for a rehearsal checklist.
