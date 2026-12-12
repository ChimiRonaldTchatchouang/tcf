import { useMutation } from '@tanstack/react-query';
import { useNavigate } from 'react-router';
import { api } from '../../lib/api';
import type { McqSkill } from '../diagnostic/types';
import { saveNewSession } from './store';
import type { PracticeQuestion, SessionInfo } from './types';

/** Démarre une séance : toutes les questions sont téléchargées d'un coup, puis la séance vit en local. */
export function useStartSession() {
  const navigate = useNavigate();
  return useMutation({
    mutationFn: (body: { skill?: McqSkill; kind?: SessionInfo['kind'] }) =>
      api<{ session: SessionInfo; questions: PracticeQuestion[] }>('/practice/sessions', { body }),
    onSuccess: ({ session, questions }) => {
      saveNewSession(session, questions);
      navigate(`/seance/${session.uuid}`);
    },
  });
}
