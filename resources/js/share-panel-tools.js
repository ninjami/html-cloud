/**
 * The tools the Claude connector's panel offers Claude, free of any DOM so they
 * can be tested. They run in the user's browser: the page Claude passes in is
 * encrypted here, and only ciphertext is uploaded.
 *
 * Inlined into the panel by App\Support\SharePanel after crypto.js and
 * share-core.js, sharing one scope with them: keep top-level names unique.
 */

import { shareDocument, updateDocument, parseEditLink, shareLink, slugify, MAX_SIZE } from '../../cli/share-core.js';

const PANEL_CLIENT = { 'X-HTML-Cloud-Client': 'mcp' };
const PANEL_EXPIRIES = ['7', '30', 'never'];
const HTML_INPUT = { type: 'string', description: 'The complete HTML document, with CSS and scripts inline' };

// Claude first sees only the first line of each description. Directory policy: say
// what the tool does, with no instructions for the model or mentions of other tools.
export const PANEL_TOOLS = [
  {
    name: 'share_page',
    title: 'Encrypt and share page',
    description: 'Encrypts a complete HTML page in this panel, uploads it, and returns a share link and an edit link.\n'
      + 'Anyone with the share link can read the page. Anyone with the edit link can change or delete it. '
      + 'Relative paths in the page do not resolve.',
    inputSchema: {
      type: 'object',
      properties: {
        html: HTML_INPUT,
        name: {
          type: 'string',
          description: 'Optional short name shown in the link. It is not encrypted, so it can be read by html.cloud',
        },
        expires: { type: 'string', enum: PANEL_EXPIRIES, description: 'Days until the link expires (default 30)' },
      },
      required: ['html'],
    },
    annotations: { title: 'Encrypt and share page', readOnlyHint: false, destructiveHint: false, openWorldHint: true },
  },
  {
    name: 'update_page',
    title: 'Update shared page',
    description: 'Replaces a page that is already shared, keeping the same share link. Requires its edit link.\n'
      + 'The whole page is replaced. The expiry stays the same.',
    inputSchema: {
      type: 'object',
      properties: {
        html: HTML_INPUT,
        edit_link: { type: 'string', description: 'The private edit link returned when the page was shared' },
      },
      required: ['html', 'edit_link'],
    },
    annotations: { title: 'Update shared page', readOnlyHint: false, destructiveHint: true, openWorldHint: true },
  },
];

function checkSize(bytes) {
  if (bytes.length === 0) throw new Error('The page is empty.');
  if (bytes.length > MAX_SIZE) throw new Error('The page is too large (max 10 MB).');
}

/** Encrypt and upload a page. @returns {Promise<{ share: string, edit: string, note: string }>} */
export async function sharePage(bytes, { baseUrl, name = '', expires = '30', fetchImpl }) {
  checkSize(bytes);
  if (!PANEL_EXPIRIES.includes(expires)) throw new Error('The expiry must be 7, 30 or never.');

  const { id, viewUrl, viewFrag, editFrag } = await shareDocument(bytes, {
    expiresIn: expires, baseUrl, headers: PANEL_CLIENT, fetchImpl,
  });
  return {
    share: shareLink(viewUrl, slugify(name), viewFrag),
    edit: `${baseUrl}/e/${id}#${editFrag}`,
    note: expires === 'never' ? 'The link never expires.' : `The link expires in ${expires} days.`,
  };
}

/** Replace a shared page under its existing key. Returns the same shape as sharePage. */
export async function updatePage(bytes, { baseUrl, editLink, fetchImpl }) {
  checkSize(bytes);
  const { baseUrl: linkHost, id, editFrag } = parseEditLink(editLink);
  if (linkHost !== new URL(baseUrl).origin) throw new Error(`That edit link is not from ${baseUrl}.`);

  const { viewUrl, viewFrag } = await updateDocument(id, editFrag, bytes, { baseUrl, headers: PANEL_CLIENT, fetchImpl });
  return {
    share: shareLink(viewUrl, '', viewFrag),
    edit: `${baseUrl}/e/${id}#${editFrag}`,
    note: 'Links already sent show the new version.',
  };
}

/**
 * Turn a tool call from Claude into the work to do, or throw with a message
 * that tells Claude what to correct.
 */
export function pageTask({ name, arguments: args = {} }) {
  if (!PANEL_TOOLS.some((tool) => tool.name === name)) throw new Error(`Unknown tool: ${name}`);
  if (typeof args.html !== 'string') throw new Error('Pass the complete page as the html string.');
  const bytes = new TextEncoder().encode(args.html);

  if (name === 'update_page') {
    if (typeof args.edit_link !== 'string') throw new Error('Pass the page\'s edit link as edit_link.');
    return (options) => updatePage(bytes, { ...options, editLink: args.edit_link });
  }
  return (options) => sharePage(bytes, { ...options, name: args.name ?? '', expires: args.expires ?? '30' });
}
