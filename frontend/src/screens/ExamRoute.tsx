import { useParams } from 'react-router';
import { getExam } from '../features/exam/store';
import { ExamRunner } from './ExamRunner';
import { ExamSpeaking } from './ExamSpeaking';
import { ExamWriting } from './ExamWriting';

/** Un examen en cours : QCM (CO, CE), rédaction (EE) ou prise de parole (EO). */
export function ExamRoute() {
  const { uuid = '' } = useParams();
  const skill = getExam(uuid)?.attempt.skill;
  if (skill === 'ee') return <ExamWriting />;
  if (skill === 'eo') return <ExamSpeaking />;
  return <ExamRunner />;
}
