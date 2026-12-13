// Génère le composant Blade <x-icon> à partir des icônes Lucide (ISC) du front : pages publiques sans JS.
// Usage : node tools/site/icons.mjs (depuis la racine, après npm ci dans frontend/).
import { writeFileSync } from 'node:fs';
import { resolve, dirname } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '../..');
const NAMES = [
  'menu', 'x', 'arrow-right', 'check', 'lock', 'lock-open', 'message-circle', 'phone', 'mail', 'headphones',
  'book-open', 'pen-line', 'mic', 'timer', 'target', 'calendar-days', 'wifi-off', 'smartphone', 'route',
  'circle-check', 'shield-check', 'send', 'upload', 'chevron-down', 'quote', 'info', 'wallet', 'file-text',
  'list-checks', 'lightbulb', 'clock', 'graduation-cap', 'circle-exclamation-point', 'chart-no-axes-column', 'languages', 'clipboard-check', 'sun', 'moon', 'plus', 'map-pin', 'sparkle', 'eye', 'user-round', 'trending-up',
];

const attrs = (o) =>
  Object.entries(o)
    .filter(([k]) => k !== 'key')
    .map(([k, v]) => `${k}="${v}"`)
    .join(' ');

const icons = [];
for (const name of NAMES) {
  const file = resolve(root, `frontend/node_modules/lucide-react/dist/esm/icons/${name}.mjs`);
  const { __iconData } = await import(pathToFileURL(file).href);
  const inner = __iconData.node.map(([tag, a]) => `<${tag} ${attrs(a)}/>`).join('');
  icons.push(`    '${name}' => '${inner}',`);
}

const out = `{{-- Fichier généré par tools/site/icons.mjs (icônes Lucide, licence ISC) : ne pas modifier à la main. --}}
@props(['name', 'size' => 24])
@php
$icons = [
${icons.join('\n')}
];
@endphp
<svg xmlns="http://www.w3.org/2000/svg" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" {{ $attributes->merge(['class' => 'shrink-0']) }}>{!! $icons[$name] ?? '' !!}</svg>
`;
writeFileSync(resolve(root, 'backend/resources/views/components/icon.blade.php'), out);
console.log(`${NAMES.length} icônes écrites`);
