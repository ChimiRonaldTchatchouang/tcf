// Vérifie le budget de la charte : JS initial < 150 Ko compressé (gzip).
import { readFileSync } from 'node:fs';
import { resolve, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { gzipSync } from 'node:zlib';

const LIMIT_KB = 150;
const out = resolve(dirname(fileURLToPath(import.meta.url)), '../../backend/public/app');
const html = readFileSync(resolve(out, 'index.html'), 'utf8');
const scripts = [...html.matchAll(/<script[^>]+src="\/app\/([^"]+\.js)"/g)].map((m) => m[1]);
const total =
  scripts.reduce((sum, f) => sum + gzipSync(readFileSync(resolve(out, f))).length, 0) / 1024;

console.log(`JS initial : ${total.toFixed(1)} Ko gzip (budget ${LIMIT_KB} Ko)`);
if (total > LIMIT_KB) process.exit(1);
