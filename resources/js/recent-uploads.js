/**
 * The start page's short list of this browser's own uploads. Markup only, free
 * of any DOM, so it can be tested; upload.js puts it on the page.
 */
import { ownerUrl } from './share-links.js';

export const RECENT_LIMIT = 3;

function esc(s) {
  return String(s).replace(/[&<>"']/g, (c) => (
    { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
  ));
}

/** "today", "yesterday" or "on Dec 8": when an upload was last updated, or else shared. */
export function sharedWhen(upload) {
  const ts = upload.updatedAt || upload.createdAt;
  if (!ts) return 'earlier';
  const days = Math.floor((Date.now() - ts) / 86400000);
  if (days < 1) return 'today';
  if (days === 1) return 'yesterday';
  return 'on ' + new Date(ts).toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
}

/**
 * List items for the newest uploads that can still be updated from here, or ''
 * when there are none. `opts` is passed on to ownerUrl().
 */
export function recentUploadsHtml(uploads, opts) {
  return uploads.filter((u) => u.editKey).slice(0, RECENT_LIMIT).map((u) => `
    <li class="recent-upload">
      <a class="recent-upload-name" href="${esc(ownerUrl(u, '', opts))}">${esc(u.label || u.id)}</a>
      <span class="recent-upload-when">${esc(sharedWhen(u))}</span>
      <button type="button" class="link-btn link-btn-ghost-sm" data-update="${esc(u.id)}">Update…</button>
    </li>`).join('');
}
