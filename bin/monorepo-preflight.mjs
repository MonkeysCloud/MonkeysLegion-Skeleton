#!/usr/bin/env node
import { spawnSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { readFileSync, realpathSync } from 'node:fs';
import { dirname, resolve } from 'node:path';

const gitEnv = {
    PATH: process.env.PATH,
    LC_ALL: 'C',
    GIT_CONFIG_NOSYSTEM: '1',
    GIT_CONFIG_GLOBAL: '/dev/null',
    GIT_ALLOW_PROTOCOL: '',
    GIT_TERMINAL_PROMPT: '0',
    GIT_NO_LAZY_FETCH: '1',
    GIT_NO_REPLACE_OBJECTS: '1',
    GIT_GRAFT_FILE: '/dev/null',
    GIT_OPTIONAL_LOCKS: '0',
};

function check(condition, message) {
    if (!condition) throw new Error(message);
}

// Call sites are limited to object and ref reads; never run commands from the plan.
function git(repo, args, { allowFailure = false } = {}) {
    const result = spawnSync('git', ['--no-pager', '-C', repo, ...args], {
        env: gitEnv, encoding: 'utf8', maxBuffer: 32 * 1024 * 1024, timeout: 60_000,
    });
    if (result.error) throw new Error(`git ${args[0]}: ${result.error.code ?? 'execution failed'}`);
    if (allowFailure && result.status === 1) return null;
    check(result.status === 0, `git ${args[0]} failed in ${repo} (exit ${result.status ?? result.signal})`);
    return result.stdout;
}

function object(value, label) {
    check(value !== null && typeof value === 'object' && !Array.isArray(value), `${label} must be an object`);
    return value;
}

function readJson(text, label) {
    try {
        return object(JSON.parse(text), label);
    } catch (error) {
        if (!(error instanceof SyntaxError)) throw error;
        throw new Error(`${label} is not valid JSON`);
    }
}

function localPath(base, value, label) {
    check(typeof value === 'string' && value.length && !/[:\x00-\x1f]/.test(value), `${label} must be a local path`);
    return resolve(base, value);
}

function repository(base, value, label) {
    const repo = realpathSync(localPath(base, value, label));
    const bare = git(repo, ['rev-parse', '--is-bare-repository']).trim() === 'true';
    const root = git(repo, ['rev-parse', bare ? '--absolute-git-dir' : '--show-toplevel']).trimEnd();
    check(realpathSync(root) === repo, `${label} must point to a repository root`);
    check(git(repo, ['rev-parse', '--is-shallow-repository']).trim() === 'false', `${label} is shallow; use full history`);
    return repo;
}

function commit(repo, oid, label) {
    check(typeof oid === 'string' && /^(?:[a-f0-9]{40}|[a-f0-9]{64})$/.test(oid), `${label} must be a full commit OID`);
    const format = git(repo, ['rev-parse', '--show-object-format']).trim();
    check((format === 'sha1' && oid.length === 40) || (format === 'sha256' && oid.length === 64),
        `${label} must match the repository object format`);
    check(git(repo, ['cat-file', '-t', oid]).trim() === 'commit', `${label} must identify a commit`);
    return oid;
}

function ancestor(repo, earlier, later, label) {
    check(git(repo, ['merge-base', '--is-ancestor', earlier, later], { allowFailure: true }) !== null, label);
}

function tree(repo, revision, directory = '') {
    const spec = `${revision}:${directory}`;
    check(git(repo, ['cat-file', '-t', spec]).trim() === 'tree', `${spec} is not a tree`);
    return git(repo, ['rev-parse', '--verify', spec]).trim();
}

function packageManifest(repo, treeId, name) {
    const entry = git(repo, ['ls-tree', treeId, '--', 'composer.json']);
    check(/^100(?:644|755) blob [a-f0-9]+\tcomposer\.json\n$/.test(entry), `${name}: missing regular composer.json`);
    const manifest = readJson(git(repo, ['cat-file', 'blob', `${treeId}:composer.json`]), `${name} composer.json`);
    check(manifest.name === name, `${name}: Composer name mismatch`);
    return manifest;
}

function checkTags(repo, refs) {
    const local = new Set(git(repo, ['for-each-ref', '--format=%(refname)', ...refs]).trim().split('\n'));
    for (const ref of refs) check(!local.has(ref), `${ref} already exists in ${repo}`);
}

function sbomEvidence(base, file, asset, name, version) {
    if (file === undefined) return { asset, status: 'missing' };
    const bytes = readFileSync(localPath(base, file, 'SBOM file'));
    const sbom = readJson(bytes.toString('utf8'), asset);
    const component = sbom.metadata?.component;
    check(sbom.bomFormat === 'CycloneDX' && /^1\.\d+$/.test(sbom.specVersion)
        && component?.purl === `pkg:composer/${name}@${version}` && component.version === version,
    `${asset}: expected CycloneDX JSON identifying ${name}@${version}`);
    return { asset, status: 'identity-checked', sha256: createHash('sha256').update(bytes).digest('hex') };
}

function releaseOrder(packages) {
    const remaining = new Map(packages.map(pkg => [pkg.name, pkg.releaseDependencies]));
    const order = new Set();
    while (remaining.size) {
        const next = [...remaining.keys()].find(name => remaining.get(name).every(dep => order.has(dep)));
        check(next !== undefined, `runtime dependency cycle blocks ordering: ${[...remaining.keys()].join(', ')}`);
        order.add(next);
        remaining.delete(next);
    }
    return [...order];
}

function changelog(repo, candidate, previous) {
    const range = previous === null ? candidate : `${previous}..${candidate}`;
    const raw = git(repo, ['log', '--topo-order', '--no-merges', '--no-show-signature', '--no-notes',
        '--no-decorate', '--no-patch', '-z', '--format=%H%x00%s%x00%B', range, '--']);
    const fields = raw ? raw.slice(0, -1).split('\0') : [];
    const sections = { breaking: [], features: [], fixes: [], other: [] };
    for (let i = 0; i < fields.length; i += 3) {
        const [commit, subject, message] = fields.slice(i, i + 3);
        check(/^[a-f0-9]+$/.test(commit) && message !== undefined, 'Could not parse changelog history');
        const header = /^([a-z]+)(?:\([^()]+\))?(!)?: .+/.exec(subject);
        const breaking = header?.[2] || /^BREAKING[ -]CHANGE: .+/m.test(message);
        const section = breaking ? 'breaking' : header?.[1] === 'feat' ? 'features' : header?.[1] === 'fix' ? 'fixes' : 'other';
        sections[section].push({ commit, subject });
    }
    return sections;
}

function preflight(planFile) {
    const base = dirname(resolve(planFile));
    const plan = readJson(readFileSync(planFile, 'utf8'), 'plan');
    const { version } = plan;
    check(typeof version === 'string' && /^(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)$/.test(version),
        'version must be a stable MAJOR.MINOR.PATCH without a v prefix');
    check(Array.isArray(plan.packages) && plan.packages.length > 0, 'packages must be a non-empty array');
    const tag = `v${version}`;
    const refs = [`refs/tags/${tag}`, `refs/tags/${version}`];
    const mono = object(plan.monorepo, 'monorepo');
    const repo = repository(base, mono.repo, 'monorepo.repo');
    const candidate = commit(repo, mono.candidate, 'monorepo.candidate');
    const previous = mono.previous === null ? null : commit(repo, mono.previous, 'monorepo.previous');
    if (previous !== null) {
        check(previous !== candidate, 'previous and candidate commits must differ');
        ancestor(repo, previous, candidate, 'previous commit is not an ancestor of candidate');
    }
    checkTags(repo, refs);

    const names = new Set();
    const paths = new Set();
    const distributions = new Set();
    const assets = new Set();
    const packages = [];
    for (const pkg of plan.packages) {
        const { name, path, distribution } = object(pkg, 'package');
        check(typeof name === 'string' && /^[a-z0-9][a-z0-9_.-]*\/[a-z0-9][a-z0-9_.-]*$/.test(name), 'invalid Composer name');
        check(!names.has(name), `duplicate package ${name}`);
        check(typeof path === 'string' && /^packages(?:\/[a-z0-9][a-z0-9_.-]*)+$/.test(path), `${name}: invalid packages/ path`);
        check(![...paths].some(p => p === path || p.startsWith(`${path}/`) || path.startsWith(`${p}/`)),
            `${name}: duplicate or overlapping package path`);
        check(typeof distribution === 'string' && /^[\w-]+\/[\w.-]+$/.test(distribution)
            && !['.', '..'].includes(distribution.split('/')[1]), `${name}: distribution must be an owner/repo label`);
        check(!distributions.has(distribution.toLowerCase()), `${name}: duplicate distribution`);
        names.add(name);
        paths.add(path);
        distributions.add(distribution.toLowerCase());

        const source = object(pkg.source, `${name}.source`);
        const split = object(pkg.split, `${name}.split`);
        const sourceRepo = repository(base, source.repo, `${name}.source.repo`);
        const splitRepo = repository(base, split.repo, `${name}.split.repo`);
        const sourceOid = commit(sourceRepo, source.commit, `${name}.source.commit`);
        const importOid = commit(repo, pkg.import, `${name}.import`);
        const splitOid = commit(splitRepo, split.commit, `${name}.split.commit`);
        ancestor(repo, sourceOid, importOid, `${name}: import does not preserve source ancestry`);
        ancestor(repo, importOid, candidate, `${name}: candidate does not contain import`);
        ancestor(splitRepo, sourceOid, splitOid, `${name}: split does not preserve source ancestry`);
        const importedTree = tree(sourceRepo, sourceOid);
        check(importedTree === tree(repo, importOid, path), `${name}: imported tree differs from source`);
        packageManifest(sourceRepo, importedTree, name);
        const candidateTree = tree(repo, candidate, path);
        check(candidateTree === tree(splitRepo, splitOid), `${name}: split tree differs from candidate`);
        const composer = packageManifest(repo, candidateTree, name);
        check(!Object.hasOwn(composer, 'version') || composer.version === version, `${name}: Composer version does not match ${version}`);
        checkTags(sourceRepo, refs);
        checkTags(splitRepo, refs);

        const requires = Object.hasOwn(composer, 'require') ? object(composer.require, `${name} require`) : {};
        const asset = `${name.replace('/', '_')}-${version}.cdx.json`;
        check(!assets.has(asset), `${name}: duplicate planned SBOM asset ${asset}`);
        assets.add(asset);
        packages.push({ name, path, distribution, sourceCommit: sourceOid, importCommit: importOid,
            splitCommit: splitOid, importedTree, candidateTree, tag,
            sbom: sbomEvidence(base, pkg.sbom, asset, name, version),
            releaseDependencies: Object.keys(requires).sort() });
    }
    packages.sort((a, b) => (a.name < b.name ? -1 : a.name > b.name ? 1 : 0));
    for (const pkg of packages) pkg.releaseDependencies = pkg.releaseDependencies.filter(dep => names.has(dep));
    return { schemaVersion: 1, mode: 'offline-preflight', version, tag, candidate, previous,
        packages, releaseOrder: releaseOrder(packages), changelog: changelog(repo, candidate, previous) };
}

if (process.argv.length === 3 && process.argv[2] === '--help') {
    console.log('Usage: node bin/monorepo-preflight.mjs <local-plan.json>');
} else if (process.argv.length !== 3 || process.argv[2].startsWith('-')) {
    console.error('Usage: node bin/monorepo-preflight.mjs <local-plan.json>');
    process.exitCode = 2;
} else {
    try {
        console.log(JSON.stringify(preflight(process.argv[2]), null, 2));
    } catch (error) {
        console.error(`Preflight failed: ${error.message}`);
        process.exitCode = 1;
    }
}
