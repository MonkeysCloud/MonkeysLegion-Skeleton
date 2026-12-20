#!/usr/bin/env node
import { resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { parseArgs } from 'node:util';
import { isVersion, readGuides, snapshotEntries, writeNewDirectory } from './agent-docs-bundle.mjs';

async function main() {
  const { values } = parseArgs({ options: {
    version: { type: 'string' }, out: { type: 'string' }, help: { type: 'boolean' },
  } });
  if (values.help) {
    console.log('Usage: node bin/export-agent-docs.mjs --version <2.minor.patch> --out <directory>');
    return;
  }
  if (!isVersion(values.version) || !values.out) {
    throw new Error('Pass an exact release version (2.minor.patch) and an output directory.');
  }
  const files = await readGuides(fileURLToPath(new URL('../', import.meta.url)));
  const destination = resolve(values.out, values.version);
  await writeNewDirectory(destination, snapshotEntries(values.version, files));
  console.log(destination);
}

main().catch((error) => {
  console.error(`Export failed: ${error.message}`);
  process.exitCode = 1;
});
