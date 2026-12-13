/**
 * Thème jour / nuit. Clair par défaut, quel que soit le réglage du téléphone (choix de chimi) :
 * la nuit ne s'active que si la personne la choisit. Le choix est partagé avec le site public
 * (même clé, même domaine) et appliqué avant l'affichage par un script en ligne dans <head>.
 */
export type Theme = 'light' | 'dark';

export const THEME_KEY = 'cap7.theme';

export function getTheme(): Theme {
  return document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light';
}

export function setTheme(theme: Theme): void {
  const root = document.documentElement;
  if (theme === 'dark') root.dataset.theme = 'dark';
  else delete root.dataset.theme;
  try {
    localStorage.setItem(THEME_KEY, theme);
  } catch {
    // Navigation privée : le choix vaut pour la page en cours.
  }
}
