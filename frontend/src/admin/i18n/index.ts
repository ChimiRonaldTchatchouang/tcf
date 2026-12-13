import i18n from '../../i18n';
import fr from './fr.json';
import en from './en.json';

// Textes de l'espace admin : chargés avec le module admin seulement (hors du JS initial de l'app candidat).
export const NS = 'admin';
i18n.addResourceBundle('fr', NS, fr, true, true);
i18n.addResourceBundle('en', NS, en, true, true);
