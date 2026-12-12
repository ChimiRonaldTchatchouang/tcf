import { useParams } from 'react-router';
import { getExam } from '../features/exam/store';
import { ExamRunner } from './ExamRunner';
import { ExamWriting } from './ExamWriting';

/** Un examen en cours : QCM (CO, CE) ou rédaction (EE). */
export function ExamRoute() {
  const { uuid = '' } = useParams();
  return getExam(uuid)?.attempt.skill === 'ee' ? <ExamWriting /> : <ExamRunner />;
}
