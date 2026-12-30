# Maintainer CI baseline

The skeleton calls `.github/workflows/php-quality.yml` for PHP 8.4 and 8.5, testing both the lowest compatible and latest permitted dependencies. These are Composer resolutions against available package metadata, not a promise to support every possible combination of transitive dependencies.

The matrix validates the manifest, lints PHP, runs `composer test`, and audits the resolved lock file. A separate job checks coding standards and PHPStan. The Skeleton CI job fails on either check. `composer cs` uses PHP CS Fixer's built-in `@PSR12` rule set on `app/`, `src/`, and `tests/`, including the PHP 8.4 property hooks. `composer cs-fix` applies the same rules; `composer check` runs the read-only style check, PHPStan level 9, and PHPUnit. Semgrep runs the repository's local PHP policy rules. The workflow supports a repository-provided `composer taint` script (Psalm) and a separate, fail-closed `Infection mutation testing` job that runs `composer mutation`. Enable the mutation job in security-critical package callers and set the threshold to at least 70% total MSI; covered MSI is not a substitute for total MSI. These jobs are not enabled for the skeleton.

The separate `Fresh install smoke test` workflow preserves the existing required check names. It bootstraps a clean install and issues the first HTTP request, runs worker isolation on both PHP versions and dependency bounds, and exercises the RoadRunner adapter, the FrankenPHP image, and both Compose runtimes. The isolation suite checks per-request CSP nonce uniqueness and header/HTML agreement before comparing stable responses.

## Adopt in a package

1. Confirm `composer test`, `composer cs`, and `composer phpstan` work in a clean checkout without local path repositories. Set the PHPStan level to 9 and document any baseline.
2. Add the repository's required PHP extensions. Where tests use external services, arrange disposable services for those tests before requiring the check.
3. Select supported PHP versions. Expand the matrix to PHP 8.6 when that runtime and the package's tools support it. Add Psalm and Infection configuration and scripts before enabling their workflow inputs.
4. After CI is green on both dependency bounds, require the observed job names on `main`. Do not make a failing job required or use an advisory check to claim the security gate passed.
5. After the organization approves a central workflow repository, callers should reference an immutable commit SHA. Do not depend on an unpublished branch or the skeleton's local `local-packages/` directory.

## Run locally

Use a clean checkout for each dependency bound so you don't overwrite a development lockfile or `vendor/` directory:

```bash
composer validate --strict --no-check-lock
composer update --prefer-lowest --prefer-stable --no-scripts --no-audit
composer test
composer audit --locked
```

Repeat with `composer update --no-scripts --no-audit` for the latest permitted versions, then run `composer cs` and `composer phpstan`.

Keep the Queue dependency floor at `^2.0.3` or later: the skeleton uses Queue directly, and a lowest-dependency installation of Queue 2.0.0 does not provide the constructor signature used by the released framework.

## Dependency update automation

`.github/renovate.json` groups routine Composer, npm and GitHub Actions updates by ecosystem. Routine updates are scheduled weekly; security alerts bypass that schedule. GitHub Actions use immutable commit references, and Renovate does not auto-merge. A maintainer still needs to onboard the Renovate app and enable vulnerability alerts for the repository; adding the configuration alone does not enable either service.
