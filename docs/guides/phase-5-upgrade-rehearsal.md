# Rehearse the Framework 2.3.2 → 2.4.0 upgrade

Run from a Skeleton source checkout. The rehearsal requires Python 3.10+, PHP 8.4+ with `pdo_sqlite` and `redis`, Composer, Redis, and Node.js 20+ with npm. It creates disposable app installations, databases and Redis services bound to `127.0.0.1`. Do not point it at real application data or a shared Redis instance.

```sh
python3 bin/phase-5-upgrade-rehearsal.py --report /tmp/ml-upgrade-report.json
```

The report path must be new. Use `--target api`, `--target live`, `--target inertia`, or `--target reference` to run one app. `--keep-work` retains the temporary installations and logs; keep them local. If your PHP installations use different extension directories, `--redis-extension` accepts the path to a compatible local module.

The rehearsal installs exact public starter archives and resolves exact Framework 2.3.2 and 2.4.0 distributions using stable Packagist packages, with no path repositories. It compares installed package references, audits each lock, checks platform requirements, hashes app files and SQLite state before and after the dependency update, and reinstalls from the resulting lock. It runs PHP suites and loopback HTTP probes; the Inertia frontend also builds before and after. The reference app additionally verifies an existing login session, a persisted task, and consumption of its pending notification by the upgraded worker.

| App | Starting distribution | Unmodified release result |
| --- | --- | --- |
| API | Starter API 2.3.0 | Pre-upgrade post detail returns 500 with a persisted author. |
| Live | Starter Live 2.4.0 | Same pre-upgrade failure. |
| Inertia | Starter Inertia 2.4.0 | Same pre-upgrade failure. |
| Reference | Skeleton 2.4.0 + team tasks example | Passed the before/after HTTP and worker checks. |

The starter fixes explicitly load the author before rendering the JSON:API resource. See [API #14](https://github.com/MonkeysCloud/MonkeysLegion-Starter-Api/pull/14), [Live #15](https://github.com/MonkeysCloud/MonkeysLegion-Starter-Live/pull/15), and [Inertia #16](https://github.com/MonkeysCloud/MonkeysLegion-Starter-Inertia/pull/16). To validate a reviewed fix on the old starter, select one target and pass its controller and matching unit test via `--candidate-controller` and `--candidate-test`. The runner reports the overlay and hashes it; a candidate result is not evidence that the old starter tag contains the fix.

All three starter candidates passed baseline and upgraded route checks (detail, list, search and not-found), audit, and clean locked reinstall without changes to app files or fixture data. PHPUnit after upgrade: API 152 tests with no skips; Live 161 and Inertia 162 tests with three MySQL fixture skips each. Inertia built successfully before and after. The Framework references were `e78353b892710291cb377352430704795fa34639` (2.3.2) and `60207209e67c6d68bfb1d21a60cbf1792d40a2d2` (2.4.0).

This is a local dependency and state-preservation test, not hosted qualification, a test of every intervening minor, or a guarantee about real schemas and migrations. Run the [upgrade checklist](upgrading-2x.md) on your own application before deploying.
