// Fails when the public runtime bundle exceeds its gzip budget (30 kB). Usage: npm run build && npm run size
import { readFileSync, readdirSync } from 'node:fs';
import { join } from 'node:path';
import { gzipSync } from 'node:zlib';

const BUDGET_BYTES = 30 * 1024;
const assets = join(import.meta.dirname, '..', '..', 'backend', 'public', 'runtime', 'assets');

let files;
try {
  files = readdirSync(assets).filter((name) => /\.(js|css)$/.test(name));
} catch {
  console.error(`No build output in ${assets} — run "npm run build" first.`);
  process.exit(2);
}

let total = 0;
for (const name of files.sort()) {
  const size = gzipSync(readFileSync(join(assets, name)), { level: 9 }).length;
  total += size;
  console.log(`${(size / 1024).toFixed(2).padStart(8)} kB  ${name}`);
}

const verdict = total <= BUDGET_BYTES ? 'PASS' : 'FAIL';
console.log(`${(total / 1024).toFixed(2).padStart(8)} kB  total gzip (budget ${BUDGET_BYTES / 1024} kB) → ${verdict}`);
process.exit(verdict === 'PASS' ? 0 : 1);
