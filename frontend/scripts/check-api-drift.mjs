// Fails when src/api/generated/schema.ts is not what openapi-typescript generates from api/openapi/lumret-v1.yaml.
// Fix: npm run api:generate (and commit the result).
import { execFileSync } from 'node:child_process';
import { mkdtempSync, readFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const root = join(import.meta.dirname, '..');
const committed = join(root, 'src', 'api', 'generated', 'schema.ts');
const dir = mkdtempSync(join(tmpdir(), 'lumret-api-'));
const fresh = join(dir, 'schema.ts');

try {
  const cli = join(root, 'node_modules', 'openapi-typescript', 'bin', 'cli.js');
  execFileSync(process.execPath, [cli, join(root, '..', 'api', 'openapi', 'lumret-v1.yaml'), '-o', fresh], {
    stdio: 'pipe',
  });
  const normalise = (text) => text.replace(/\r\n/g, '\n');
  if (normalise(readFileSync(fresh, 'utf8')) !== normalise(readFileSync(committed, 'utf8'))) {
    console.error('FAIL: src/api/generated/schema.ts is out of date with the OpenAPI contract. Run "npm run api:generate".');
    process.exit(1);
  }
  console.log('PASS: generated API types match api/openapi/lumret-v1.yaml');
} finally {
  rmSync(dir, { recursive: true, force: true });
}
