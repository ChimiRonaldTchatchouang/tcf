import { api } from '../../lib/api';
import type { EoTask, Turn } from './types';

/** Réplique de l'examinateur IA (tâche 2). */
export async function askExaminer(task: EoTask, turns: Turn[]): Promise<string> {
  const r = await api<{ reply: string }>('/eo/turns', {
    body: { task: task.ref, turns: turns.map(({ role, text }) => ({ role, text })) },
  });
  return r.reply;
}
