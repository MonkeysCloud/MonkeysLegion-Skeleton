import { mkdir, readFile, realpath, rm, writeFile } from 'node:fs/promises';
import { dirname, resolve } from 'node:path';

// Read only curated public guides, never the entire checkout or docs tree.
const guides = [
  ['Getting started', 'getting-started', 'Install and run your first application.'],
  ['Architecture', 'architecture', 'Request lifecycle, dependency injection, and configuration.'],
  ['Controllers', 'controllers', 'Web and API controllers and request DTOs.'],
  ['Routing', 'routing', 'Route attributes, parameters, and middleware.'],
  ['Templates', 'templates', 'Layouts, components, and directives.'],
  ['Entities', 'entities', 'Entity mapping, attributes, and relations.'],
  ['CLI commands', 'cli', 'Application commands and generators.'],
  ['Authentication', 'authentication', 'Guards, tokens, and authorization.'],
  ['OAuth Socialite', 'oauth-socialite', 'Social login integration.'],
  ['Testing', 'testing', 'Test suites, test helpers, and assertions.'],
  ['Deployment', 'deployment', 'Production configuration and deployment.'],
];

export const isVersion = (version) => /^2\.(?:0|[1-9]\d*)\.(?:0|[1-9]\d*)$/.test(version);
const guidePaths = new Set(guides.map(([, slug]) => `guides/${slug}.md`));

export async function readGuides(source) {
  const root = await realpath(source);
  return Promise.all(guides.map(async ([name, slug, description]) => {
    const path = `guides/${slug}.md`;
    const file = resolve(root, 'docs', path);
    if (await realpath(file) !== file) throw new Error(`Unexpected symlink in documentation path: ${file}`);
    const content = (await readFile(file, 'utf8')).trimEnd();
    return { name, path, description, content };
  }));
}

export function renderSnapshot(version, files, prefix = '') {
  const title = `# MonkeysLegion ${version}\n\n> Application development guides for the MonkeysLegion skeleton.\n`;
  const index = files.map(({ name, path, description }) => `- [${name}](${prefix}${path}): ${description}`).join('\n');
  const full = files.map(({ path, content }) => {
    const linkedContent = content.replace(/\]\(([\w-]+\.md)(#[^)]*)?\)/g, (link, target, anchor = '') =>
      guidePaths.has(`guides/${target}`) ? `](${prefix}guides/${target}${anchor})` : link);
    return `<!-- Source: ${prefix}${path} -->\n\n${linkedContent}`;
  }).join('\n\n---\n\n');
  return {
    index: `${title}\n## Guides\n\n${index}\n\n## Optional\n\n- [Combined guides](llms-full.txt): All selected guides in one file.\n`,
    full: `${title}\n${full}\n`,
  };
}

export async function writeNewDirectory(destination, files) {
  await mkdir(dirname(destination), { recursive: true });
  await mkdir(destination); // An existing directory always belongs to the caller.
  try {
    for (const [path, content] of files) {
      const target = resolve(destination, path);
      await mkdir(dirname(target), { recursive: true });
      await writeFile(target, content, { flag: 'wx' });
    }
  } catch (error) {
    await rm(destination, { recursive: true, force: true });
    throw error;
  }
}

export function snapshotEntries(version, guides, prefix = '') {
  const { index, full } = renderSnapshot(version, guides);
  return [
    [`${prefix}llms.txt`, index],
    [`${prefix}llms-full.txt`, full],
    ...guides.map(({ path, content }) => [`${prefix}${path}`, `${content}\n`]),
  ];
}
