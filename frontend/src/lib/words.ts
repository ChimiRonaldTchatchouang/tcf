/** Nombre de mots, à la manière du TCF : les mots reliés par une apostrophe ou un trait d'union comptent pour un. */
export function countWords(text: string): number {
  return text
    .trim()
    .split(/\s+/)
    .filter((w) => /[\p{L}\p{N}]/u.test(w)).length;
}

/**
 * Applique la limite de mots à une modification de `prev` en `next`.
 * Une modification qui ne fait pas dépasser `max` (ou qui ne fait pas grandir un texte déjà trop long) passe telle quelle.
 * Sinon, seul le début du texte inséré qui tient dans la limite est gardé (collage d'un long passage, frappe d'un mot de trop).
 */
export function limitWords(
  prev: string,
  next: string,
  max: number,
): { text: string; blocked: boolean; caret: number } {
  const total = countWords(next);
  if (total <= max || total <= countWords(prev)) {
    return { text: next, blocked: false, caret: -1 };
  }
  let start = 0;
  while (start < prev.length && start < next.length && prev[start] === next[start]) start++;
  let end = 0;
  while (
    end < prev.length - start &&
    end < next.length - start &&
    prev[prev.length - 1 - end] === next[next.length - 1 - end]
  ) {
    end++;
  }
  const before = next.slice(0, start);
  const after = next.slice(next.length - end);
  const inserted = next.slice(start, next.length - end);
  // Coupe le texte inséré aux espaces : on garde le plus long début qui respecte la limite.
  const parts = inserted.split(/(\s+)/);
  let kept = '';
  let acc = '';
  for (const part of parts) {
    acc += part;
    if (countWords(before + acc + after) > max) break;
    kept = acc;
  }
  return { text: before + kept + after, blocked: true, caret: before.length + kept.length };
}
