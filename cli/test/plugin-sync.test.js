import { test } from 'node:test';
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { readdirSync, readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

const SCRIPT = fileURLToPath(new URL('../scripts/sync-plugin.js', import.meta.url));
const PLUGIN = fileURLToPath(new URL('../../plugin/', import.meta.url));

const pluginTextFiles = () => readdirSync(PLUGIN, { recursive: true })
  .filter((file) => /\.(mjs|js|json|md)$/.test(file));

test('the copy of the CLI inside the Claude plugin matches cli/', () => {
  const { status, stderr } = spawnSync(process.execPath, [SCRIPT, '--check'], { encoding: 'utf8' });

  assert.equal(status, 0, stderr);
});

test('the plugin never runs an npx package', () => {
  const files = pluginTextFiles();

  assert.ok(files.length > 0);
  for (const file of files) {
    assert.doesNotMatch(readFileSync(PLUGIN + file, 'utf8'), /\b(npx|uvx)\b/, file);
  }
});

test('the plugin copy never reads the user environment', () => {
  for (const file of pluginTextFiles().filter((name) => name.endsWith('.mjs'))) {
    assert.doesNotMatch(readFileSync(PLUGIN + file, 'utf8'), /process\.env/, file);
  }
});

test('the bundled CLI runs with node alone', () => {
  const cli = fileURLToPath(new URL('../../plugin/skills/html-cloud/scripts/html-cloud.mjs', import.meta.url));
  const { status, stdout } = spawnSync(process.execPath, [cli, '--help'], { encoding: 'utf8' });

  assert.equal(status, 0);
  assert.match(stdout, /^html-cloud — private HTML file sharing/);
});
