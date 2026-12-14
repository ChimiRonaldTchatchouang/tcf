const KEY = 'cap7.reloaded-at';

/**
 * Après une mise en ligne, un onglet resté ouvert peut demander des fichiers JS qui n'existent plus
 * (leurs noms changent à chaque version). Un rechargement suffit ; une seule fois par 30 s, pour ne
 * jamais boucler si le serveur est vraiment en panne. Renvoie true si la page se recharge.
 */
export function reloadOnce(): boolean {
  const last = Number(sessionStorage.getItem(KEY) ?? 0);
  if (Date.now() - last < 30_000) return false;
  sessionStorage.setItem(KEY, String(Date.now()));
  window.location.reload();
  return true;
}

/** Erreur de chargement d'un morceau de l'app (fichier JS d'une ancienne version). */
export function isChunkError(error: unknown): boolean {
  const message = error instanceof Error ? error.message : String(error);
  return /dynamically imported module|Importing a module script failed|error loading dynamically|Failed to fetch/i.test(
    message,
  );
}
