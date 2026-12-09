#!/usr/bin/env node
/**
 * Copy the CLI's source into the Claude plugin's skill
 * (plugin/skills/html-cloud/scripts/).
 *
 * The skill runs the CLI with `node ${CLAUDE_PLUGIN_ROOT}/skills/...` instead
 * of fetching it from npm, because the plugin directory refuses plugins whose
 * commands run an npx package. The CLI uses only Node's built-in modules, so
 * the three files are the whole program. The copies are generated: edit cli/,
 * then run this script.
 *
 *   node cli/scripts/sync-plugin.js          write the copies
 *   node cli/scripts/sync-plugin.js --check  exit 1 if a copy is stale
 */

import { readFileSync, writeFileSync, mkdirSync, existsSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const REPO = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const TARGET_DIR = 'plugin/skills/html-cloud/scripts';

const header = (source) => `// Generated from ${source} by cli/scripts/sync-plugin.js. Edit the original.\n`;

/**
 * Text changes for the plugin copy. Each search must match, so a change in
 * cli/ that breaks a rewrite fails loudly instead of shipping the original.
 *
 * - Files are .mjs so they run as ES modules without a package.json.
 * - The copy names itself `html-cloud`, never `npx html-cloud`.
 * - The copy does not read the environment: the directory treats a plugin
 *   that reads the user's environment as if it read a credential.
 */
const FILES = [
  {
    to: 'html-cloud.mjs',
    from: 'cli/bin/html-cloud.js',
    rewrites: [
      ["from '../share-core.js'", "from './share-core.mjs'"],
      [/npx html-cloud/g, 'html-cloud'],
      ['default: https://html.cloud,\n                          or $HTML_CLOUD_URL)', 'default: https://html.cloud)'],
      [' ?? process.env.HTML_CLOUD_URL', ''],
    ],
  },
  {
    to: 'share-core.mjs',
    from: 'cli/share-core.js',
    rewrites: [
      ["from './crypto.js'", "from './crypto.mjs'"],
      [/`npx html-cloud`/g, '`html-cloud`'],
    ],
  },
  { to: 'crypto.mjs', from: 'cli/crypto.js', rewrites: [] },
];

function applyRewrites(source, rewrites, from) {
  return rewrites.reduce((text, [search, replacement]) => {
    const matches = typeof search === 'string' ? text.includes(search) : search.test(text);
    if (!matches) {
      throw new Error(`${from}: rewrite target not found: ${search}`);
    }
    return text.replace(search, replacement);
  }, source);
}

/** Keep a shebang on the first line, where node expects it. */
function withHeader(source, from) {
  if (source.startsWith('#!')) {
    const firstLineEnd = source.indexOf('\n') + 1;
    return source.slice(0, firstLineEnd) + header(from) + source.slice(firstLineEnd);
  }
  return header(from) + source;
}

const check = process.argv.includes('--check');
const stale = [];

for (const { to, from, rewrites } of FILES) {
  const expected = withHeader(applyRewrites(readFileSync(join(REPO, from), 'utf8'), rewrites, from), from);
  const target = join(REPO, TARGET_DIR, to);
  const current = existsSync(target) ? readFileSync(target, 'utf8') : null;
  if (current === expected) {
    continue;
  }
  if (check) {
    stale.push(`${TARGET_DIR}/${to}`);
    continue;
  }
  mkdirSync(dirname(target), { recursive: true });
  writeFileSync(target, expected);
  console.log(`wrote ${TARGET_DIR}/${to}`);
}

if (stale.length > 0) {
  console.error(`Out of date (run: node cli/scripts/sync-plugin.js):\n  ${stale.join('\n  ')}`);
  process.exit(1);
}
