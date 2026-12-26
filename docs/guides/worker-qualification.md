# Experimental worker qualification

PHP-FPM remains the production default. Passing these checks does not qualify a production deployment or change the default runtime.

## Two-pass isolation in CI

The **worker-isolation** job of the fresh-install workflow uses the published `monkeyslegion-testing` `WorkerTestCase`. Each case compares a clean worker's response with the response from an independent worker that has already handled a different request. Use fresh PSR-7 requests and body streams for each pass. Assert that the probe sees clean state before it establishes its own context, and compare stable response data and headers afterward.

The kernel fixture exercises the session manager and session guard after both successful and throwing requests, with authenticated and anonymous probes. The tenant, locale, and config resetters in that fixture are wired explicitly. The full Skeleton pipeline cases exercise `/` and a missing route in both orders. This is initial coverage, not a substitute for running every package's functional suite under the harness. The `/about` landing view currently emits missing-template-data warnings on this base and is not included in this CI fixture.

To run the same check, use a disposable checkout (the first two commands change its Composer manifest):

```sh
composer require --no-update --no-interaction 'monkeyscloud/monkeyslegion:2.3.0'
composer require --dev --no-update --no-interaction \
  'monkeyscloud/monkeyslegion-testing:^1.2' 'monkeyscloud/monkeyslegion-tenancy:1.1.0'
composer install --no-interaction --prefer-dist --no-scripts --no-plugins
vendor/bin/phpunit --fail-on-skipped --fail-on-warning --do-not-cache-result tests/Worker
```

## Local 24-hour FrankenPHP results

Both loopback runs used FrankenPHP 1.14.1 and verified the worker marker on the `/` and `/about` responses. Each run recorded 865,202 successful response checks, no HTTP errors or dropped iterations, and 1,441 RSS samples. Both routes met the 290 successful checks per minute floor for every one of the 1,440 measurement minutes.

| Run | Completed (UTC) | p95 latency | Peak sampled RSS | Last-hour minus first-hour median RSS |
| --- | --- | ---: | ---: | ---: |
| Baseline `ml-worker-proven-soak-gb23admq` | 2026-12-24 | 11.781 ms | 113,552 KiB | −28,864 KiB |
| Transaction observer `ml-worker-proven-soak-rv08jok3` | 2026-12-25 | 9.591 ms | 51,328 KiB | −1,272 KiB |

Both passed the local gates: p95 below 100 ms, peak RSS no more than 131,072 KiB, and median RSS growth no more than 8,192 KiB. The observer run's manifest records the SHA-256 of the observer source. These are isolated runs of a two-route workload on one macOS arm64 host, not comparative performance results. The raw reports remain local; this PR adds the CI fixture and the summary, not the experimental entry points or a benchmark dataset.

## Remaining release gates

- Extend the harness to bundled package functional suites and real application request contexts.
- Verify production container packaging, worker lifecycle and deployment configuration before changing runtime support status.
- Publish pinned, reproducible FPM and worker comparisons on the same hardware, with the configuration, methodology and raw results available for review.
