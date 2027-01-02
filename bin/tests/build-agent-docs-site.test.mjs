import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { cp, mkdir, mkdtemp, readFile, readdir, rm, symlink, writeFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import test from 'node:test';
import { fileURLToPath } from 'node:url';

const builder = fileURLToPath(new URL('../build-agent-docs-site.mjs', import.meta.url));
const guides = fileURLToPath(new URL('../../docs/guides/', import.meta.url));

async function setup(t) {
  const root = await mkdtemp(join(tmpdir(), 'ml-docs-site-'));
  t.after(() => rm(root, { recursive: true, force: true }));
  const old = join(root, 'old checkout');
  const current = join(root, 'new=checkout');
  const out = join(root, 'site');
  for (const [dir, marker] of [[old, 'Older content'], [current, 'Newer content']]) {
    await cp(guides, join(dir, 'docs/guides'), { recursive: true });
    await writeFile(join(dir, 'docs/guides/getting-started.md'), `# ${marker}\n\n[Controllers](controllers.md#usage)\n`);
    await mkdir(join(dir, 'planning'));
    await writeFile(join(dir, 'planning/private.md'), 'Private planning sentinel');
  }
  // Model a release tag from before the migration guides were introduced.
  for (const slug of ['agent-workflow', 'support-windows', 'upgrading-2x', 'from-laravel', 'from-symfony']) {
    await rm(join(old, 'docs/guides', `${slug}.md`));
  }
  const run = (...args) => spawnSync(process.execPath, [builder, '--out', out, ...args], {
    cwd: root, encoding: 'utf8',
  });
  return { old, current, out, run };
}

async function assertLinks(out, path) {
  const content = await readFile(join(out, path), 'utf8');
  for (const [, target] of content.matchAll(/\]\(([^)#]+\.(?:md|txt))(?:#[^)]*)?\)/g)) {
    if (!target.includes('://')) await readFile(join(out, dirname(path), target));
  }
  return content;
}

test('builds site-wide indexes and keeps immutable releases separate from the default', async (t) => {
  const { old, current, out, run } = await setup(t);
  const args = ['--latest', '2.10.0', '--release', `2.9.0=${old}`, '--release', `2.10.0=${current}`];
  const result = run(...args);
  assert.equal(result.status, 0, result.stderr);
  const index = await assertLinks(out, 'llms.txt');
  assert.match(index, /^# MonkeysLegion 2\.10\.0/);
  assert.match(index, /\[2\.10\.0\]\(2\.10\.0\/llms\.txt\) \(default\)\n- \[2\.9\.0\]/);
  const full = await assertLinks(out, 'llms-full.txt');
  assert.match(full, /Newer content/);
  assert.match(full, /\(2\.10\.0\/guides\/controllers\.md#usage\)/);
  assert.doesNotMatch(full, /Older content|Private planning sentinel/);
  assert.deepEqual((await readdir(out)).sort(), ['2.10.0', '2.9.0', 'llms-full.txt', 'llms.txt']);
  for (const version of ['2.9.0', '2.10.0']) {
    await assertLinks(out, `${version}/llms.txt`);
    await assertLinks(out, `${version}/llms-full.txt`);
    await assertLinks(out, `${version}/guides/getting-started.md`);
    const files = await readdir(join(out, version, 'guides'));
    assert.ok(files.includes('security.md'));
    for (const slug of ['agent-workflow', 'support-windows', 'upgrading-2x', 'from-laravel', 'from-symfony']) {
      assert.equal(files.includes(`${slug}.md`), version === '2.10.0');
      if (version === '2.10.0') await assertLinks(out, `${version}/guides/${slug}.md`);
    }
  }
  assert.match(await readFile(join(out, '2.9.0/llms-full.txt'), 'utf8'), /Older content/);
  assert.equal(run(...args).status, 1);
  assert.equal(await readFile(join(out, 'llms.txt'), 'utf8'), index);
});

test('rejects unsupported, duplicate and unlisted versions before writing', async (t) => {
  const { old, out, run } = await setup(t);
  for (const args of [
    ['--latest', '3.0.0', '--release', `3.0.0=${old}`],
    ['--latest', '2.9.0', '--release', `../2.9.0=${old}`],
    ['--latest', '2.9.0', '--release', `2.9.0=${old}`, '--release', `2.9.0=${old}`],
    ['--latest', '2.10.0', '--release', `2.9.0=${old}`],
  ]) assert.equal(run(...args).status, 1);
  await assert.rejects(readdir(out), { code: 'ENOENT' });
});

test('rejects missing or symlinked curated guides without writing a partial site', async (t) => {
  const { old, out, run } = await setup(t);
  const file = join(old, 'docs/guides/getting-started.md');
  const args = ['--latest', '2.9.0', '--release', `2.9.0=${old}`];
  await rm(file);
  assert.equal(run(...args).status, 1);
  await symlink(join(old, 'planning/private.md'), file);
  const result = run(...args);
  assert.equal(result.status, 1);
  assert.match(result.stderr, /Unexpected symlink/);
  await assert.rejects(readdir(out), { code: 'ENOENT' });
});
