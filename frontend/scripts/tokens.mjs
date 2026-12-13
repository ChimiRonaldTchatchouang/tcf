// Génère src/styles/tokens.css à partir de docs/design/tokens.json (source unique de la charte).
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const source = resolve(here, '../../docs/design/tokens.json');
const target = resolve(here, '../src/styles/tokens.css');
const t = JSON.parse(readFileSync(source, 'utf8'));

const light = [];
const dark = [];
const theme = [];

for (const { name, value } of t.color.tokens) {
  light.push(`  --cap-${name}: ${value.light};`);
  dark.push(`  --cap-${name}: ${value.dark};`);
  theme.push(`  --color-${name}: var(--cap-${name});`);
}

theme.push(`  --font-sans: ${t.type.families.sans};`);
for (const group of t.type.groups) {
  for (const s of group.styles) {
    theme.push(`  --text-${s.name}: ${s.fontSize};`);
    theme.push(`  --text-${s.name}--line-height: ${s.lineHeight};`);
    theme.push(`  --text-${s.name}--font-weight: ${s.fontWeight};`);
  }
}

// Grille de 4 px : p-5 = space-5 = 20 px. Seuls les pas listés dans la charte sont autorisés (voir CLAUDE.md).
theme.push('  --spacing: 4px;');
// Largeur maximale du contenu sur ordinateur (charte : 640 px, centré).
theme.push('  --container-content: 640px;');
// Espace administrateur (ordinateur d'abord) : tableaux et graphiques, centré, 1280 px max.
theme.push('  --container-admin: 1280px;');
for (const r of t.radius.tokens) theme.push(`  --${r.name}: ${r.value};`);
for (const s of t.shadow.tokens) theme.push(`  --${s.name}: ${s.value};`);

const css = `/* Fichier généré par scripts/tokens.mjs : ne pas modifier à la main. */
:root {
${light.join('\n')}
  color-scheme: light;
}

@media (prefers-color-scheme: dark) {
  :root:not([data-theme='light']) {
${dark.map((l) => '  ' + l).join('\n')}
    color-scheme: dark;
  }
}

:root[data-theme='dark'] {
${dark.join('\n')}
  color-scheme: dark;
}

@theme {
  --color-*: initial;
  --text-*: initial;
  --radius-*: initial;
  --shadow-*: initial;
  --color-transparent: transparent;
  --color-current: currentColor;
${theme.join('\n')}
}
`;

writeFileSync(target, css);
console.log(`tokens.css généré (${t.color.tokens.length} couleurs)`);
