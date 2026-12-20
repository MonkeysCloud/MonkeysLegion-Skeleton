#!/usr/bin/env node
import { resolve } from 'node:path';
import { parseArgs } from 'node:util';
import { isVersion, readGuides, renderSnapshot, snapshotEntries, writeNewDirectory } from './agent-docs-bundle.mjs';

const usage = 'Usage: node bin/build-agent-docs-site.mjs --out <new-directory> --latest <2.minor.patch> --release <2.minor.patch>=<source-checkout> [--release ...]';

async function main() {
  const { values } = parseArgs({ options: {
    out: { type: 'string' }, latest: { type: 'string' },
    release: { type: 'string', multiple: true }, help: { type: 'boolean' },
  } });
  if (values.help) {
    console.log(usage);
    return;
  }
  if (!values.out || !isVersion(values.latest) || !values.release?.length) throw new Error(usage);

  const releases = new Map();
  for (const entry of values.release) {
    const separator = entry.indexOf('=');
    const version = entry.slice(0, separator);
    const source = entry.slice(separator + 1);
    if (separator < 0 || !isVersion(version) || !source) throw new Error(`Invalid release entry: ${entry}`);
    if (releases.has(version)) throw new Error(`Duplicate release: ${version}`);
    releases.set(version, source);
  }
  if (!releases.has(values.latest)) throw new Error('--latest must name one of the bundled releases.');
  const versions = [...releases.keys()].sort((a, b) => b.localeCompare(a, 'en', { numeric: true }));
  const snapshots = new Map(await Promise.all(versions.map(async (version) => [version, await readGuides(releases.get(version))])));

  const root = renderSnapshot(values.latest, snapshots.get(values.latest), `${values.latest}/`);
  const versionLinks = versions.map((version) => `- [${version}](${version}/llms.txt)${version === values.latest ? ' (default)' : ''}`).join('\n');
  const entries = [
    ['llms.txt', `${root.index}\n## Releases\n\n${versionLinks}\n`],
    ['llms-full.txt', root.full],
    ...versions.flatMap((version) => snapshotEntries(version, snapshots.get(version), `${version}/`)),
  ];
  const destination = resolve(values.out);
  await writeNewDirectory(destination, entries);
  console.log(destination);
}

main().catch((error) => {
  console.error(`Build failed: ${error.message}`);
  process.exitCode = 1;
});
