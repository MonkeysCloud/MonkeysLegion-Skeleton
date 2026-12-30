import assert from 'node:assert/strict';
import { execFileSync, spawnSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { mkdirSync, mkdtempSync, readFileSync, readdirSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, relative } from 'node:path';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';

const tool = fileURLToPath(new URL('../bin/monorepo-preflight.mjs', import.meta.url));
const env = {
    PATH: process.env.PATH,
    LC_ALL: 'C',
    GIT_CONFIG_NOSYSTEM: '1',
    GIT_CONFIG_GLOBAL: '/dev/null',
    GIT_ALLOW_PROTOCOL: 'file',
    GIT_AUTHOR_NAME: 'Fixture', GIT_AUTHOR_EMAIL: 'fixture@example.invalid',
    GIT_COMMITTER_NAME: 'Fixture', GIT_COMMITTER_EMAIL: 'fixture@example.invalid',
    GIT_AUTHOR_DATE: '2026-01-01T00:00:00Z', GIT_COMMITTER_DATE: '2026-01-01T00:00:00Z',
};

function git(repo, ...args) {
    return execFileSync('git', ['-C', repo, ...args], { env, encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'] }).trim();
}

function put(file, value) {
    writeFileSync(file, JSON.stringify(value));
}

function record(repo, subject, body = '') {
    git(repo, 'add', '.');
    git(repo, 'commit', '-m', subject, '-m', body);
    return git(repo, 'rev-parse', 'HEAD');
}

function fixture(t) {
    const root = mkdtempSync(join(tmpdir(), 'ml preflight '));
    t.after(() => rmSync(root, { recursive: true, force: true }));
    function init(name) {
        const repo = join(root, name);
        mkdirSync(repo);
        git(repo, 'init', '--initial-branch=main', '--template=');
        return repo;
    }
    const mono = init('mono');
    writeFileSync(join(mono, 'README.md'), 'fixture monorepo');
    const previous = record(mono, 'chore: initial monorepo');
    const packages = [];
    for (const slug of ['app', 'base']) {
        const name = `fixture/${slug}`;
        const source = init(slug);
        const path = `packages/${slug}`;
        put(join(source, 'composer.json'), { name });
        writeFileSync(join(source, 'README.md'), 'initial package history');
        record(source, 'chore: initialize package');
        writeFileSync(join(source, 'README.md'), 'source cutover');
        const sourceCommit = record(source, 'fix: prepare standalone release');
        git(mono, 'subtree', 'add', `--prefix=${path}`, source, sourceCommit);
        const importCommit = git(mono, 'rev-parse', 'HEAD');
        const sbom = `${slug}.cdx.json`;
        put(join(root, sbom), { bomFormat: 'CycloneDX', specVersion: '1.6', metadata: {
            component: { purl: `pkg:composer/${name}@2.3.0`, version: '2.3.0' },
        } });
        packages.push({ name, path, distribution: `example/${slug}`, import: importCommit,
            source: { repo: slug, commit: sourceCommit }, sbom });
    }
    put(join(mono, 'packages/app/composer.json'), { name: 'fixture/app', require: { 'fixture/base': '^2.3' } });
    const feature = record(mono, 'feat(app): use base');
    writeFileSync(join(mono, 'packages/base/README.md'), 'new release semantics');
    const candidate = record(mono, 'fix(base): adjust semantics', 'BREAKING CHANGE: semantics changed');
    for (const pkg of packages) {
        const splitCommit = git(mono, 'subtree', 'split', `--prefix=${pkg.path}`, candidate);
        const repo = `split-${pkg.source.repo}.git`;
        git(root, 'init', '--bare', '--template=', repo);
        git(join(root, repo), 'fetch', mono, `${splitCommit}:refs/heads/candidate`);
        pkg.split = { repo, commit: splitCommit };
    }
    const plan = { version: '2.3.0', monorepo: { repo: 'mono', candidate, previous }, packages };
    function run(overrides = {}) {
        const file = join(root, 'plan.json');
        put(file, plan);
        return spawnSync(process.execPath, [tool, file], { env: { ...env, ...overrides }, encoding: 'utf8' });
    }
    return { root, mono, plan, run, feature, candidate };
}

// Hash all files, including Git objects, refs, config, index, and any subtree cache.
function snapshot(root) {
    const result = {};
    function walk(dir) {
        for (const entry of readdirSync(dir, { withFileTypes: true })) {
            const path = join(dir, entry.name);
            if (entry.isDirectory()) walk(path);
            else result[relative(root, path)] = createHash('sha256').update(readFileSync(path)).digest('hex');
        }
    }
    walk(root);
    return result;
}

function fails(result, pattern) {
    assert.equal(result.error, undefined);
    assert.equal(result.status, 1, result.stderr);
    assert.equal(result.stdout, '');
    assert.match(result.stderr, pattern);
}

test('rehearses real history-preserving imports and splits without mutating the fixture repos', t => {
    const f = fixture(t);
    const baseline = snapshot(f.root);
    const first = f.run({ GIT_DIR: '/does-not-exist', GIT_CONFIG_COUNT: '1', GIT_CONFIG_KEY_0: 'log.showSignature', GIT_CONFIG_VALUE_0: 'true' });
    assert.equal(first.status, 0, first.stderr);
    const output = JSON.parse(first.stdout);
    assert.equal(output.mode, 'offline-preflight');
    assert.equal(output.tag, 'v2.3.0');
    assert.equal(output.candidate, f.candidate);
    assert.deepEqual(output.releaseOrder, ['fixture/base', 'fixture/app']);
    assert.deepEqual(output.changelog.breaking, [{ commit: f.candidate, subject: 'fix(base): adjust semantics' }]);
    assert.deepEqual(output.changelog.features, [{ commit: f.feature, subject: 'feat(app): use base' }]);
    assert.ok(!JSON.stringify(output.changelog).includes('initial monorepo'));
    for (const [i, pkg] of output.packages.entries()) {
        assert.equal(pkg.splitCommit, f.plan.packages[i].split.commit);
        assert.deepEqual(pkg.sbom, { status: 'identity-checked', asset: `${pkg.name.replace('/', '_')}-2.3.0.cdx.json`,
            sha256: baseline[f.plan.packages[i].sbom] });
    }
    assert.equal(f.run().stdout, first.stdout);
    const after = snapshot(f.root);
    delete after['plan.json'];
    assert.deepEqual(after, baseline);
});

test('rejects existing local bare or v-prefixed release tags without changing them', t => {
    const f = fixture(t);
    const split = join(f.root, f.plan.packages[1].split.repo);
    git(split, 'tag', '2.3.0', f.plan.packages[1].split.commit);
    fails(f.run(), /refs\/tags\/2\.3\.0 already exists/);
    git(f.mono, 'tag', 'v2.3.0', f.candidate);
    fails(f.run(), /refs\/tags\/v2\.3\.0 already exists/);
    assert.equal(git(f.mono, 'rev-parse', 'v2.3.0'), f.candidate);
});

test('fails on split tree drift and on a history rewrite with the right tree', t => {
    const f = fixture(t);
    const pkg = f.plan.packages[0];
    const split = join(f.root, pkg.split.repo);
    const correct = pkg.split.commit;
    pkg.split.commit = pkg.source.commit;
    fails(f.run(), /split tree differs from candidate/);
    pkg.split.commit = git(split, 'commit-tree', `${correct}^{tree}`, '-m', 'orphaned candidate');
    fails(f.run(), /split does not preserve source ancestry/);
    pkg.split.commit = correct;
    pkg.import = f.candidate;
    fails(f.run(), /imported tree differs from source/);
});

test('blocks mutable revisions, invalid paths, overlapping imports, and remote repository URLs', t => {
    const f = fixture(t);
    const pkg = f.plan.packages[0];
    f.plan.monorepo.candidate = 'HEAD';
    fails(f.run(), /full commit OID/);
    f.plan.monorepo.candidate = f.candidate;
    pkg.path = 'packages/../app';
    fails(f.run(), /invalid packages\/ path/);
    pkg.path = 'packages/app';
    f.plan.packages[1].path = 'packages/app/nested';
    fails(f.run(), /overlapping package path/);
    f.plan.packages[1].path = 'packages/base';
    pkg.source.repo = 'https://example.invalid/upstream.git';
    fails(f.run(), /must be a local path/);
});

test('reports missing SBOMs explicitly and rejects incorrectly identified SBOMs', t => {
    const f = fixture(t);
    delete f.plan.packages[0].sbom;
    const result = f.run();
    assert.equal(result.status, 0, result.stderr);
    assert.equal(JSON.parse(result.stdout).packages[0].sbom.status, 'missing');
    f.plan.packages[0].sbom = f.plan.packages[1].sbom;
    fails(f.run(), /expected CycloneDX JSON identifying fixture\/app@2\.3\.0/);
});

test('checks candidate ancestry and Composer identity at committed revisions', t => {
    const f = fixture(t);
    const pkg = f.plan.packages[0];
    f.plan.monorepo.previous = git(f.mono, 'commit-tree', `${f.candidate}^{tree}`, '-m', 'unrelated baseline');
    fails(f.run(), /previous commit is not an ancestor/);
    f.plan.monorepo.previous = null;
    const manifest = join(f.mono, pkg.path, 'composer.json');
    put(manifest, { name: 'fixture/wrong' });
    assert.equal(f.run().status, 0, 'working tree edits must not affect the pinned candidate');
    f.plan.monorepo.candidate = record(f.mono, 'chore: rename package');
    pkg.split.commit = git(f.mono, 'subtree', 'split', `--prefix=${pkg.path}`, f.plan.monorepo.candidate);
    git(join(f.root, pkg.split.repo), 'fetch', f.mono, pkg.split.commit);
    fails(f.run(), /Composer name mismatch/);
});

test('rejects a cycle in mapped runtime dependencies', t => {
    const f = fixture(t);
    const pkg = f.plan.packages[1];
    put(join(f.mono, pkg.path, 'composer.json'), { name: pkg.name, require: { 'fixture/app': '*' } });
    f.plan.monorepo.candidate = record(f.mono, 'feat!: add a cycle');
    pkg.split.commit = git(f.mono, 'subtree', 'split', `--prefix=${pkg.path}`, f.plan.monorepo.candidate);
    git(join(f.root, pkg.split.repo), 'fetch', f.mono, pkg.split.commit);
    fails(f.run(), /runtime dependency cycle/);
});
