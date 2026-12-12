import { load, save } from '../../lib/storage';
import type { Label } from '../diagnostic/types';
import type { Recording } from '../speaking/types';
import type { LocalExam } from './types';

const KEY = 'cap7.exam.v1';

export function getExam(uuid: string): LocalExam | null {
  const exam = load<LocalExam | null>(KEY, null);
  return exam?.attempt.uuid === uuid ? exam : null;
}

export function currentExam(): LocalExam | null {
  return load<LocalExam | null>(KEY, null);
}

export function saveExam(exam: LocalExam): void {
  save(KEY, exam);
}

export function answerExam(uuid: string, item: string, label: Label): LocalExam | null {
  const exam = getExam(uuid);
  if (!exam) return null;
  const next = { ...exam, answers: { ...exam.answers, [item]: label } };
  save(KEY, next);
  return next;
}

export function writeExam(uuid: string, ref: string, text: string): LocalExam | null {
  const exam = getExam(uuid);
  if (!exam) return null;
  const next = { ...exam, texts: { ...exam.texts, [ref]: text } };
  save(KEY, next);
  return next;
}

export function recordExam(uuid: string, recording: Recording, current: number): LocalExam | null {
  const exam = getExam(uuid);
  if (!exam) return null;
  const next = {
    ...exam,
    current,
    recordings: { ...exam.recordings, [recording.task]: recording },
  };
  save(KEY, next);
  return next;
}

export function moveExam(uuid: string, current: number): LocalExam | null {
  const exam = getExam(uuid);
  if (!exam) return null;
  const next = { ...exam, current };
  save(KEY, next);
  return next;
}

export function clearExam(): void {
  save(KEY, null);
}

/** Secondes restantes selon l'horloge du serveur (le téléphone peut être mal réglé). */
export function secondsLeft(exam: LocalExam, now = Date.now()): number {
  return Math.max(
    0,
    Math.round((Date.parse(exam.attempt.deadline_at) - (now + exam.offset)) / 1000),
  );
}
