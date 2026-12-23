/**
 * The Claude connector's panel: its page, and its side of the MCP Apps protocol
 * (JSON-RPC over postMessage with Claude). Inlined by App\Support\SharePanel.
 */

import { PANEL_TOOLS, pageTask, sharePage } from './share-panel-tools.js';

const PANEL_BASE = document.documentElement.dataset.baseUrl;
const el = (id) => document.getElementById(id);

// ─── The page ───

function setStatus(state, message) {
  el('status').dataset.state = state;
  el('status').textContent = message;
}

/** Run one share or update, showing its progress and its links. */
async function run(task) {
  setStatus('working', 'Encrypting and uploading…');
  try {
    const links = await task({ baseUrl: PANEL_BASE });
    el('share').value = links.share;
    el('edit').value = links.edit;
    el('links').hidden = false;
    el('drop-label').textContent = 'Share another HTML file';
    document.querySelectorAll('[data-copy]').forEach((button) => { button.textContent = 'Copy'; });
    setStatus('done', `Encrypted and shared. ${links.note}`);
    return links;
  } catch (err) {
    // fetch throws a TypeError when the server cannot be reached.
    const message = err instanceof TypeError ? 'Could not reach html.cloud. Please try again.' : err.message;
    setStatus('error', message);
    throw new Error(message);
  }
}

async function shareFile(file) {
  if (!file) return;
  if (!/\.html?$/i.test(file.name)) {
    setStatus('error', 'That is not an HTML file. Choose one ending in .html.');
    return;
  }
  const bytes = new Uint8Array(await file.arrayBuffer());
  await run((options) => sharePage(bytes, { ...options, name: file.name })).catch(() => {}); // already on screen
}

el('file').addEventListener('change', ({ target }) => {
  shareFile(target.files[0]);
  target.value = '';
});
for (const type of ['dragover', 'dragleave', 'drop']) {
  document.addEventListener(type, (event) => {
    event.preventDefault(); // or the browser would open the file in place of the panel
    el('drop').classList.toggle('is-over', type === 'dragover');
    if (type === 'drop') shareFile(event.dataTransfer.files[0]);
  });
}

document.addEventListener('click', async ({ target }) => {
  if (target.id === 'open') {
    send('ui/open-link', { url: el('share').value }).catch(() => el('share').select());
    return;
  }
  const field = target.dataset.copy && el(target.dataset.copy);
  if (!field) return;
  field.select();
  try {
    await navigator.clipboard.writeText(field.value);
    target.textContent = 'Copied';
  } catch {
    target.textContent = document.execCommand('copy') ? 'Copied' : 'Selected';
  }
});

// ─── Claude ───

const post = (message) => window.parent.postMessage({ jsonrpc: '2.0', ...message }, '*');
const waiting = new Map();
let lastId = 0;

function send(method, params) {
  return new Promise((resolve, reject) => {
    const id = ++lastId;
    waiting.set(id, { resolve, reject });
    post({ id, method, params });
  });
}

async function callPanelTool(params) {
  const reply = (text) => ({ content: [{ type: 'text', text }] });
  try {
    const { share, edit, note } = await run(pageTask(params));
    return reply(`Share link: ${share}\nEdit link (private, only for the user: it can change or delete the page): ${edit}\n${note}`);
  } catch (err) {
    // A normal result, not isError, so that Claude can read what to correct.
    return reply(`Nothing was uploaded. ${err.message}`);
  }
}

const HANDLERS = {
  'ping': async () => ({}),
  'tools/list': async () => ({ tools: PANEL_TOOLS }),
  'tools/call': callPanelTool,
  'ui/resource-teardown': async () => ({}),
};

function applyTheme(context) {
  if (context?.theme) document.documentElement.style.colorScheme = context.theme;
}

window.addEventListener('message', async ({ source, data }) => {
  if (source !== window.parent || data?.jsonrpc !== '2.0') return;

  if (data.method === undefined) { // an answer to one of our requests
    const { resolve, reject } = waiting.get(data.id) ?? {};
    waiting.delete(data.id);
    if (data.error) reject?.(new Error(data.error.message));
    else resolve?.(data.result);
    return;
  }
  if (data.id === undefined) { // a notification
    if (data.method === 'ui/notifications/host-context-changed') applyTheme(data.params);
    return;
  }

  const handler = HANDLERS[data.method];
  post(handler
    ? { id: data.id, result: await handler(data.params ?? {}) }
    : { id: data.id, error: { code: -32601, message: `Method not found: ${data.method}` } });
});

const host = await send('ui/initialize', {
  protocolVersion: '2026-01-26',
  appInfo: { name: 'html-cloud', title: 'html.cloud', version: '1.0.0' },
  appCapabilities: { tools: { listChanged: true }, availableDisplayModes: ['inline'] },
});
applyTheme(host?.hostContext);
post({ method: 'ui/notifications/initialized', params: {} });

new ResizeObserver(() => post({
  method: 'ui/notifications/size-changed',
  params: { height: Math.ceil(document.body.getBoundingClientRect().height) },
})).observe(document.body);
