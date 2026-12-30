# Performance tests

Run the PHPUnit time-budget checks locally from the repository root:

```sh
CI=false XDEBUG_MODE=off vendor/bin/phpunit --testsuite=Performance
```

The microbenchmarks use PHPBench 1.7+, which is not a project dependency. With
PHPBench on your `PATH`, run:

```sh
XDEBUG_MODE=off phpbench run --config=tests/Performance/phpbench.json --report=aggregate
```

For a quick smoke run, add `--iterations=1 --revs=1 --warmup=1 --stop-on-error`.
The benchmark-local configuration uses PHPBench's built-in reports instead of
the legacy table generator in the root configuration.
