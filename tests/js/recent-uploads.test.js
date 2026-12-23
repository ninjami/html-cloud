import { test } from 'node:test';
import assert from 'node:assert/strict';

import { recentUploadsHtml, sharedWhen } from '../../resources/js/recent-uploads.js';

const opts = { viewDomain: 'shares.test', origin: 'https://html.test' };
const upload = (n, extra = {}) => ({ id: `doc${n}`, viewKey: 'VIEW', editKey: 'EDIT', label: `${n}.html`, slug: `${n}`, ...extra });

test('each upload is listed with a link its owner can open and update', () => {
  const html = recentUploadsHtml([upload(1)], opts);

  assert.match(html, /href="https:\/\/doc1\.shares\.test\/1#VIEW\.EDIT"/);
  assert.match(html, />1\.html</);
  assert.match(html, /data-update="doc1"/);
});

test('only the three newest uploads that can be updated are listed', () => {
  const uploads = [upload(1, { editKey: '' }), upload(2), upload(3), upload(4), upload(5)];

  const ids = [...recentUploadsHtml(uploads, opts).matchAll(/data-update="(\w+)"/g)].map((m) => m[1]);

  assert.deepEqual(ids, ['doc2', 'doc3', 'doc4']);
});

test('nothing to list gives an empty string, which keeps the section hidden', () => {
  assert.equal(recentUploadsHtml([], opts), '');
  assert.equal(recentUploadsHtml([upload(1, { editKey: '' })], opts), '');
});

test('a file name cannot inject markup', () => {
  assert.doesNotMatch(recentUploadsHtml([upload(1, { label: '<img src=x onerror=alert(1)>' })], opts), /<img/);
});

test('recent dates read as words', () => {
  assert.equal(sharedWhen({ createdAt: Date.now() }), 'today');
  assert.equal(sharedWhen({ createdAt: Date.now() - 86400000 }), 'yesterday');
  assert.equal(sharedWhen({ createdAt: 1, updatedAt: Date.now() }), 'today');
  assert.equal(sharedWhen({}), 'earlier');
});
