#!/usr/bin/env node
/**
 * Generate the extension's PNG icons (16/48/128) from icon.svg.
 *
 * icon.svg is the source for 48 px and up: a page breaking up into pixels, in
 * white on the brand accent blue. 16 px uses the simpler public/favicon.svg,
 * whose edges all fall on whole pixels at that size.
 *
 * Run:  npm i --no-save sharp && node make-icons.mjs
 */
import sharp from 'sharp';

for (const s of [16, 48, 128]) {
  await sharp(s === 16 ? '../public/favicon.svg' : 'icon.svg', { density: Math.ceil(72 * s / 128) })
    .resize(s, s)
    .png()
    .toFile(`icons/icon${s}.png`);
  console.log(`wrote icons/icon${s}.png`);
}
