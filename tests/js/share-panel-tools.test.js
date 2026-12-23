import { test } from 'node:test';
import assert from 'node:assert/strict';

import { decryptBytes, b64urlDecode, importViewKey, unpackCiphertext } from '../../cli/crypto.js';
import { PANEL_TOOLS, pageTask } from '../../resources/js/share-panel-tools.js';

const baseUrl = 'https://html.test';

/** A stand-in for html.cloud that keeps the one document it is sent. */
function fakeServer() {
  const requests = [];
  let stored;
  const fetchImpl = async (url, { method = 'GET', body } = {}) => {
    requests.push({ url, method, body: body ?? '' });
    if (body) stored = { ...stored, ...JSON.parse(body) };
    return Response.json({ id: 'abcd123456', view_url: 'https://abcd123456.shares.test', encrypted_view_key: stored.encrypted_view_key });
  };
  const decrypt = async (shareLink) => {
    const key = await importViewKey(b64urlDecode(new URL(shareLink).hash.slice(1)));
    const { iv, ciphertext } = unpackCiphertext(stored.ciphertext);
    return new TextDecoder().decode(await decryptBytes(key, iv, ciphertext));
  };
  return { requests, options: { baseUrl, fetchImpl }, decrypt };
}

const call = (name, args, options) => pageTask({ name, arguments: args })(options);

test('sharing uploads only ciphertext, which the share link decrypts', async () => {
  const server = fakeServer();

  const links = await call('share_page', { html: '<h1>SECRET</h1>', name: 'Q3 Report', expires: '7' }, server.options);

  assert.match(links.share, /^https:\/\/abcd123456\.shares\.test\/q3-report#[\w-]{43}$/);
  assert.match(links.edit, /^https:\/\/html\.test\/e\/abcd123456#[\w-]{43}$/);
  assert.equal(server.requests.length, 1);
  assert.doesNotMatch(server.requests[0].body, /SECRET|q3-report/i);
  for (const link of [links.share, links.edit]) {
    assert.ok(!server.requests[0].body.includes(new URL(link).hash.slice(1)), 'a key was uploaded');
  }
  assert.equal(await server.decrypt(links.share), '<h1>SECRET</h1>');
});

test('updating keeps the share link\'s key, so links already sent show the new page', async () => {
  const server = fakeServer();
  const first = await call('share_page', { html: 'first' }, server.options);

  const second = await call('update_page', { html: 'second', edit_link: first.edit }, server.options);

  assert.equal(second.share, first.share);
  assert.equal(await server.decrypt(first.share), 'second');
});

test('an edit link from another site is refused before anything is sent', async () => {
  const server = fakeServer();

  await assert.rejects(
    call('update_page', { html: 'page', edit_link: 'https://evil.test/e/abcd123456#key' }, server.options),
    /not from https:\/\/html\.test/,
  );
  assert.equal(server.requests.length, 0);
});

test('a call Claude got wrong says what to correct', async () => {
  const { options } = fakeServer();

  assert.throws(() => pageTask({ name: 'share_page' }), /html string/);
  assert.throws(() => pageTask({ name: 'update_page', arguments: { html: 'x' } }), /edit_link/);
  assert.throws(() => pageTask({ name: 'delete_page', arguments: {} }), /Unknown tool/);
  await assert.rejects(call('share_page', { html: '' }, options), /empty/);
  await assert.rejects(call('share_page', { html: 'x', expires: '90' }, options), /7, 30 or never/);
});

test('the first line of each description fits what Claude shows when listing tools', () => {
  for (const { description } of PANEL_TOOLS) {
    assert.ok(description.split('\n')[0].length <= 200);
  }
});
