import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { mkdtemp, readFile, readdir, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import test from 'node:test';
import { fileURLToPath } from 'node:url';

const script = fileURLToPath(new URL('../export-agent-docs.mjs', import.meta.url));

async function fixture(t) {
  const root = await mkdtemp(join(tmpdir(), 'ml-agent-docs-'));
  t.after(() => rm(root, { recursive: true, force: true }));
  const out = join(root, 'output');
  const run = (version) => spawnSync(process.execPath, [script, '--version', version, '--out', out], {
    cwd: root, encoding: 'utf8',
  });
  return { out, root, run };
}

test('exports a versioned index, resolvable guide links and a complete combined file', async (t) => {
  const { out, run } = await fixture(t);
  const result = run('2.3.1');
  assert.equal(result.status, 0, result.stderr);
  const dest = join(out, '2.3.1');
  const index = await readFile(join(dest, 'llms.txt'), 'utf8');
  const full = await readFile(join(dest, 'llms-full.txt'), 'utf8');
  assert.match(index, /^# MonkeysLegion 2\.3\.1\n/);
  assert.match(index, /AGENTS\.md/);
  assert.ok(Buffer.byteLength(index) <= 4096, 'llms.txt should stay a small index');
  const instructions = await readFile(new URL('../../AGENTS.md', import.meta.url));
  assert.ok(instructions.length <= 4096, 'keep the always-loaded AGENTS.md under 4 KiB');
  assert.match(full, /\]\(guides\/entities\.md\)/);
  const guides = [...index.matchAll(/\]\((guides\/[\w-]+\.md)\)/g)].map((match) => match[1]);
  assert.ok(guides.includes('guides/authentication.md'));
  assert.ok(guides.includes('guides/agent-workflow.md'));
  assert.equal(guides.length, (await readdir(join(dest, 'guides'))).length);
  for (const path of guides) {
    const content = await readFile(join(dest, path), 'utf8');
    assert.ok(full.includes(`<!-- Source: ${path} -->`));
    for (const [, target] of content.matchAll(/\]\(([\w-]+\.md)(?:#[^)]*)?\)/g)) {
      assert.ok(guides.includes(`guides/${target}`), `${path}: missing ${target}`);
    }
  }
  assert.equal(run('2.3.2').status, 0);
  assert.deepEqual((await readdir(out)).sort(), ['2.3.1', '2.3.2']);
});

test('rejects traversal, labels and overwriting released versions', async (t) => {
  const { out, root, run } = await fixture(t);
  for (const version of ['../2.3.1', 'latest', '2.03.1', '2.3.1-rc.1']) {
    const result = run(version);
    assert.equal(result.status, 1);
    assert.match(result.stderr, /exact release version/);
  }
  assert.deepEqual(await readdir(root), []);
  assert.equal(run('2.3.1').status, 0);
  const path = join(out, '2.3.1', 'llms.txt');
  const before = await readFile(path, 'utf8');
  assert.equal(run('2.3.1').status, 1);
  assert.equal(await readFile(path, 'utf8'), before);
});
