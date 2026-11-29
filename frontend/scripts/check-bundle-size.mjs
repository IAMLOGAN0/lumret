// Fails when the gzip size of the app shell (all JS + CSS emitted for index.html) exceeds the budget.
// Phase 01 acceptance criterion: app shell bundle < 250 kB gzip. Usage: npm run build && npm run size
import { readFileSync, readdirSync, statSync } from 'node:fs';
import { join } from 'node:path';
import { gzipSync } from 'node:zlib';

const BUDGET_BYTES = 250 * 1024;
const assets = join(import.meta.dirname, '..', 'dist', 'assets');

let files;
try {
  files = readdirSync(assets).filter((name) => /\.(js|css)$/.test(name) && statSync(join(assets, name)).isFile());
} catch {
  console.error(`No build output in ${assets} — run "npm run build" first.`);
  process.exit(2);
}

let total = 0;
for (const name of files.sort()) {
  const size = gzipSync(readFileSync(join(assets, name)), { level: 9 }).length;
  total += size;
  console.log(`${(size / 1024).toFixed(1).padStart(8)} kB  ${name}`);
}

const verdict = total <= BUDGET_BYTES ? 'PASS' : 'FAIL';
console.log(`${(total / 1024).toFixed(1).padStart(8)} kB  total gzip (budget ${BUDGET_BYTES / 1024} kB) → ${verdict}`);
process.exit(verdict === 'PASS' ? 0 : 1);
