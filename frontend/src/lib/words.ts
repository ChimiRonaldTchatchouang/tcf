/** Nombre de mots, à la manière du TCF : les mots reliés par une apostrophe ou un trait d'union comptent pour un. */
export function countWords(text: string): number {
  return text
    .trim()
    .split(/\s+/)
    .filter((w) => /[\p{L}\p{N}]/u.test(w)).length;
}
