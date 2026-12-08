/**
 * Where a shared document lives, and how its owner's keys reach it.
 *
 * With no share domain configured, documents are served from this site at
 * /v/{id}. With one (the hc-view-domain meta tag), each document has its own
 * host, {id}.{domain}, so an abusive upload can't get the main site flagged.
 * App\Support\ShareLinks applies the same rule on the server.
 *
 * A separate host can't read this site's upload registry (localStorage is per
 * origin), so the owner's edit key is handed over in the link fragment the
 * first time they open their own document there. The fragment never reaches a
 * server, and the viewer removes the edit key from the address bar at once.
 */

function pageViewDomain() {
  if (typeof document === 'undefined') return '';
  return document.querySelector('meta[name="hc-view-domain"]')?.content || '';
}

/**
 * The address of a document, without slug or key.
 * Hostnames ignore case, so only an all-lowercase id can be a subdomain; older
 * mixed-case ids stay path-based on the share domain's apex.
 */
export function viewBase(id, { viewDomain = pageViewDomain(), origin = location.origin } = {}) {
  if (!viewDomain) return `${origin}/v/${id}`;
  const scheme = origin.split('://')[0];
  return /^[a-z0-9]+$/.test(id) ? `${scheme}://${id}.${viewDomain}` : `${scheme}://${viewDomain}/v/${id}`;
}

/** The link to hand out: anyone with it can view, nothing more. */
export function shareUrl(base, slug, viewKey) {
  return `${base}${slug ? `/${slug}` : ''}#${viewKey}`;
}

/**
 * The link the owner opens on their own device. On another origin it also
 * carries the edit key, and optionally why they are arriving ('uploaded' or
 * 'updated') so the viewer can greet them; on this origin the registry and
 * sessionStorage already cover both.
 *
 * @param {{ id: string, viewKey: string, editKey?: string, slug?: string }} upload
 */
export function ownerUrl(upload, greeting = '', opts = {}) {
  const origin = opts.origin ?? location.origin;
  const base   = viewBase(upload.id, opts);
  const url    = shareUrl(base, upload.slug, upload.viewKey);
  if (!upload.editKey || new URL(base).origin === origin) return url;
  return `${url}.${upload.editKey}${greeting ? `.${greeting}` : ''}`;
}

/**
 * Split a viewer fragment into its parts. Keys are base64url, which has no
 * dot, so a dot can only be the separator ownerUrl() adds.
 *
 * @returns {{ viewKey: string, editKey: string, greeting: string }}
 */
export function parseFragment(fragment) {
  const [viewKey = '', editKey = '', greeting = ''] = String(fragment).split('.');
  return { viewKey, editKey, greeting: ['uploaded', 'updated'].includes(greeting) ? greeting : '' };
}
