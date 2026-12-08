import { decryptViewKeyWithEditKey, b64url, b64urlDecode } from './crypto.js';
import { viewBase, shareUrl as buildShareUrl, ownerUrl } from './share-links.js';
import { updateDocument, MAX_SIZE } from './share-core.js';
import { getUpload } from './uploads-store.js';

if (!window.isSecureContext || !window.crypto?.subtle) {
  document.getElementById('editor-ui').innerHTML = `
    <div style="color:var(--warn);font-size:14px;line-height:1.6;text-align:center;max-width:480px;margin:64px auto;">
      <strong>HTTPS required</strong><br>
      The editor uses the browser's Web Crypto API, which only works over HTTPS.
    </div>`;
  throw new Error('Not a secure context.');
}

const docId       = window.__DOC_ID__;
const authError   = document.getElementById('auth-error');
const editorUi    = document.getElementById('editor-ui');
const shareUrlEl  = document.getElementById('share-url');
const shareActions = document.getElementById('share-actions');
const expiryRow   = document.getElementById('expiry-row');
const expiryText  = document.getElementById('expiry-text');
const dropzone    = document.getElementById('dropzone');
const fileInput   = document.getElementById('file-input');
const uploadingState = document.getElementById('uploading-state');
const updateSuccess  = document.getElementById('update-success');

const MONTHS = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
function fmtDate(d) { return `${MONTHS[d.getMonth()]} ${d.getDate()}, ${d.getFullYear()}`; }
function chipLabel(days) {
  const d = new Date(Date.now() + parseInt(days) * 86400000);
  return `${MONTHS[d.getMonth()]} ${d.getDate()}`;
}

// ─── Parse fragment ───

const fragment = window.location.hash.slice(1);
if (!fragment) {
  authError.classList.remove('hidden');
  editorUi.classList.add('hidden');
  throw new Error('No edit key in URL');
}

let editKeyRaw;
try {
  editKeyRaw = b64urlDecode(fragment);
} catch {
  authError.classList.remove('hidden');
  editorUi.classList.add('hidden');
  throw new Error('Could not decode edit key');
}

// ─── Load document + derive share URL ───

async function loadDocument() {
  const res = await fetch(`/api/documents/${docId}`);
  if (!res.ok) {
    authError.classList.remove('hidden');
    editorUi.classList.add('hidden');
    return null;
  }
  return res.json();
}

async function init() {
  const doc = await loadDocument();
  if (!doc) return;

  let viewKeyRaw;
  try {
    viewKeyRaw = await decryptViewKeyWithEditKey(doc.encrypted_view_key, editKeyRaw);
  } catch {
    authError.classList.remove('hidden');
    editorUi.classList.add('hidden');
    return;
  }

  // Re-attach the cosmetic slug if this device remembers it (shareable docs only).
  const owned    = getUpload(docId);
  const slug     = (!doc.sensitive && owned && owned.slug) ? owned.slug : '';
  const viewKey  = b64url(viewKeyRaw);
  const shareUrl = buildShareUrl(viewBase(docId), slug, viewKey);
  const manageUrl = window.location.href;

  // Show share link. The displayed link is the one to hand out; "Open" is the
  // owner's own way in, so on a separate share host it also carries the edit key
  // for the viewer's replace controls (see share-links.js).
  shareUrlEl.textContent = shareUrl;
  document.getElementById('open-share').href = ownerUrl({ id: docId, viewKey, editKey: fragment, slug });
  shareActions.style.opacity = '1';
  shareActions.style.pointerEvents = 'auto';
  document.getElementById('share-card-hint').style.opacity = '1';

  // Sensitive toggle — strips the key from the viewer's address bar.
  const sensitiveToggle = document.getElementById('sensitive-toggle');
  const sensitiveRow    = document.getElementById('sensitive-row');
  sensitiveToggle.checked = !!doc.sensitive;
  sensitiveRow.style.opacity = '1';
  sensitiveToggle.addEventListener('change', async () => {
    sensitiveToggle.disabled = true;
    try {
      const r = await fetch(`/api/documents/${docId}/settings`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ sensitive: sensitiveToggle.checked, edit_key: b64url(editKeyRaw) }),
      });
      if (!r.ok) throw new Error();
      const { sensitive } = await r.json();
      sensitiveToggle.checked = sensitive;
    } catch {
      sensitiveToggle.checked = !sensitiveToggle.checked; // revert on failure
      console.error('Could not update setting');
    } finally {
      sensitiveToggle.disabled = false;
    }
  });

  // Show management link
  document.getElementById('manage-url').textContent = manageUrl;
  document.getElementById('manage-card').style.opacity = '1';
  document.getElementById('copy-manage').addEventListener('click', function () {
    copyText(manageUrl, this);
  });

  // Expiry chips
  document.querySelectorAll('.expiry-chip-sm[data-value]').forEach(chip => {
    if (chip.dataset.value !== 'never') chip.textContent = chipLabel(chip.dataset.value);
  });

  function setExpiryDisplay(isoOrNull) {
    expiryText.textContent = isoOrNull
      ? `Expires ${fmtDate(new Date(isoOrNull))}`
      : 'No expiry';
    const activeVal = isoOrNull
      ? (Math.round((new Date(isoOrNull) - Date.now()) / 86400000) <= 7 ? '7' : '30')
      : 'never';
    document.querySelectorAll('.expiry-chip-sm').forEach(c =>
      c.classList.toggle('active', c.dataset.value === activeVal));
  }

  setExpiryDisplay(doc.expires_at);
  expiryRow.style.opacity = '1';

  // Expiry change
  document.querySelectorAll('.expiry-chip-sm').forEach(chip => {
    chip.addEventListener('click', async () => {
      try {
        const r = await fetch(`/api/documents/${docId}/expiry`, {
          method: 'PATCH',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ expires_in: chip.dataset.value, edit_key: b64url(editKeyRaw) }),
        });
        if (!r.ok) throw new Error();
        const { expires_at } = await r.json();
        setExpiryDisplay(expires_at);
      } catch { console.error('Expiry update failed'); }
    });
  });

  // Copy share link
  document.getElementById('copy-share').addEventListener('click', function () {
    copyText(shareUrl, this);
  });

  // Replace file — drag & drop
  dropzone.addEventListener('dragover', e => { e.preventDefault(); dropzone.classList.add('drag-over'); });
  dropzone.addEventListener('dragleave', e => { if (!dropzone.contains(e.relatedTarget)) dropzone.classList.remove('drag-over'); });
  dropzone.addEventListener('drop', e => { e.preventDefault(); dropzone.classList.remove('drag-over'); const f = e.dataTransfer?.files?.[0]; if (f) replaceFile(f); });
  fileInput.addEventListener('change', () => { if (fileInput.files?.[0]) replaceFile(fileInput.files[0]); });

  // Delete
  document.getElementById('delete-btn').addEventListener('click', async () => {
    if (!confirm('Delete this document? The share link will stop working immediately.')) return;
    try {
      const r = await fetch(`/api/documents/${docId}`, {
        method: 'DELETE',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ edit_key: b64url(editKeyRaw) }),
      });
      if (r.status === 403) { alert('Invalid edit key.'); return; }
      if (!r.ok) throw new Error();
      window.location.href = '/';
    } catch { alert('Could not delete the document. Please try again.'); }
  });
}

init();

// ─── Replace file ───

/**
 * Re-encrypt a dropped file under the document's existing view key and PUT it.
 * The encrypt-then-upload sequence itself lives in share-core.js, shared with
 * the CLI, extension and MCP server so the wire contract never diverges; this
 * function only owns the UI around it.
 */
async function replaceFile(file) {
  if (!file.name.match(/\.html?$/i)) { alert('Please drop an HTML file (.html or .htm).'); return; }
  if (file.size > MAX_SIZE) { alert('File is too large. Maximum size is 10 MB.'); return; }

  dropzone.classList.add('hidden');
  updateSuccess.classList.add('hidden');
  uploadingState.classList.remove('hidden');

  try {
    const plaintext = new Uint8Array(await file.arrayBuffer());
    await updateDocument(docId, b64url(editKeyRaw), plaintext);

    uploadingState.classList.add('hidden');
    dropzone.classList.remove('hidden');
    updateSuccess.classList.remove('hidden');
  } catch (err) {
    console.error(err);
    uploadingState.classList.add('hidden');
    dropzone.classList.remove('hidden');
    if (err.message === 'Invalid edit key for this document.') {
      authError.classList.remove('hidden');
      editorUi.classList.add('hidden');
      return;
    }
    alert('Something went wrong: ' + err.message);
  }
}

// ─── Copy ───

async function copyText(text, btn) {
  try { await navigator.clipboard.writeText(text); }
  catch {
    const ta = Object.assign(document.createElement('textarea'), { value: text, style: 'position:fixed;opacity:0' });
    document.body.appendChild(ta); ta.select(); document.execCommand('copy'); ta.remove();
  }
  const orig = btn.innerHTML;
  btn.textContent = 'Copied!';
  setTimeout(() => { btn.innerHTML = orig; }, 1800);
}
