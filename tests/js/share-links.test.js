import { test } from 'node:test';
import assert from 'node:assert/strict';

import { viewBase, shareUrl, ownerUrl, parseFragment } from '../../resources/js/share-links.js';

const site  = { viewDomain: '', origin: 'https://html.test' };
const split = { viewDomain: 'shares.test', origin: 'https://html.test' };
const upload = { id: 'abcd123456', viewKey: 'VIEWKEY', editKey: 'EDITKEY', slug: 'q3-report' };

test('without a share domain a document lives under /v/ on the site', () => {
  assert.equal(viewBase('abcd123456', site), 'https://html.test/v/abcd123456');
});

test('with a share domain a lowercase id becomes its own host', () => {
  assert.equal(viewBase('abcd123456', split), 'https://abcd123456.shares.test');
});

test('a mixed-case id stays path-based on the share domain, since hostnames ignore case', () => {
  assert.equal(viewBase('AbC123xy', split), 'https://shares.test/v/AbC123xy');
});

test('the share link carries the slug and only the view key', () => {
  assert.equal(shareUrl('https://abcd123456.shares.test', 'q3-report', 'VIEWKEY'), 'https://abcd123456.shares.test/q3-report#VIEWKEY');
  assert.equal(shareUrl('https://abcd123456.shares.test', '', 'VIEWKEY'), 'https://abcd123456.shares.test#VIEWKEY');
});

test('the owner link hands the edit key to a share host on another origin', () => {
  assert.equal(ownerUrl(upload, 'uploaded', split), 'https://abcd123456.shares.test/q3-report#VIEWKEY.EDITKEY.uploaded');
  assert.equal(ownerUrl(upload, '', split), 'https://abcd123456.shares.test/q3-report#VIEWKEY.EDITKEY');
});

test('the owner link never carries the edit key on the same origin', () => {
  assert.equal(ownerUrl(upload, 'uploaded', site), 'https://html.test/v/abcd123456/q3-report#VIEWKEY');
});

test('an upload without an edit key gets the plain share link', () => {
  assert.equal(ownerUrl({ ...upload, editKey: undefined }, 'uploaded', split), 'https://abcd123456.shares.test/q3-report#VIEWKEY');
});

test('a fragment splits into view key, edit key and greeting', () => {
  assert.deepEqual(parseFragment('VIEWKEY'), { viewKey: 'VIEWKEY', editKey: '', greeting: '' });
  assert.deepEqual(parseFragment('VIEWKEY.EDITKEY.updated'), { viewKey: 'VIEWKEY', editKey: 'EDITKEY', greeting: 'updated' });
});

test('an unknown greeting in a fragment is ignored', () => {
  assert.equal(parseFragment('VIEWKEY.EDITKEY.<script>').greeting, '');
});
