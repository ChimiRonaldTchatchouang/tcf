import { load, save } from '../../lib/storage';
import { uuid } from '../practice/store';

const KEY = 'cap7.writing.v1';

/** Brouillon d'une tâche : gardé sur le téléphone, avec l'identifiant du dépôt (renvoi sans doublon). */
export interface Draft {
  text: string;
  clientUuid: string;
}

type Drafts = Record<string, Draft>;

export function getDraft(ref: string): Draft {
  return load<Drafts>(KEY, {})[ref] ?? { text: '', clientUuid: uuid() };
}

export function saveDraft(ref: string, draft: Draft): void {
  save(KEY, { ...load<Drafts>(KEY, {}), [ref]: draft });
}

export function clearDraft(ref: string): void {
  const all = load<Drafts>(KEY, {});
  delete all[ref];
  save(KEY, all);
}

export function clearDrafts(): void {
  save(KEY, {});
}
