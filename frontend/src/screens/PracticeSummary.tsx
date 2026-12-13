import { CheckCircle2, XCircle } from 'lucide-react';
import { useEffect } from 'react';
import { useTranslation } from 'react-i18next';
import { Navigate, useNavigate, useParams } from 'react-router';
import { Button } from '../components/Button';
import { Card } from '../components/Card';
import { ProgressRing } from '../components/ProgressRing';
import { Screen } from '../components/Screen';
import { getSession, syncPractice } from '../features/practice/store';
import { playFeedback } from '../lib/feedback';
import { useOnline } from '../lib/useOnline';

/** Bilan calculé sur le téléphone : il s'affiche même hors ligne. */
export function PracticeSummary() {
  const { t } = useTranslation();
  const { uuid: id = '' } = useParams();
  const navigate = useNavigate();
  const online = useOnline();
  const local = getSession(id);

  useEffect(() => {
    playFeedback('goal');
    void syncPractice();
  }, []);

  if (!local) return <Navigate to="/entrainement" replace />;

  const total = local.answers.length;
  const correct = local.answers.filter((a) => a.correct).length;
  const percent = total ? Math.round((100 * correct) / total) : 0;
  const byItem = new Map(local.questions.map((q) => [q.item, q]));
  const errors = local.answers
    .filter((a) => !a.correct)
    .map((a) => ({ a, q: byItem.get(a.item)! }));
  const levels = [...new Set(local.questions.map((q) => q.level))];

  return (
    <Screen
      title={t('practice.summary_title')}
      actions={<Button onClick={() => navigate('/accueil')}>{t('practice.done')}</Button>}
    >
      <div className="flex items-center gap-5">
        <ProgressRing
          skill={local.session.skill}
          value={percent}
          max={100}
          goal={80}
          label={`${percent} %`}
        />
        <div className="flex flex-col gap-1">
          <p className="text-title-2 text-ink tabular">
            {t('practice.score', { count: correct, total })}
          </p>
          <p className="text-callout text-ink-muted">
            {errors.length > 0
              ? t('practice.errors_review', { count: errors.length })
              : t('practice.perfect')}
          </p>
        </div>
      </div>

      {!online && !local.synced && (
        <p className="text-callout text-ink-muted">{t('practice.saved_offline')}</p>
      )}

      <Card tone="accent" className="flex flex-col gap-2">
        <h2 className="text-headline text-ink">{t('practice.by_level')}</h2>
        {levels.map((level) => {
          const items = local.answers.filter((a) => byItem.get(a.item)?.level === level);
          return (
            <p key={level} className="flex justify-between text-body text-ink tabular">
              <span>{level}</span>
              <span>
                {items.filter((a) => a.correct).length} / {items.length}
              </span>
            </p>
          );
        })}
      </Card>

      {errors.length > 0 && (
        <section className="flex flex-col gap-3">
          <h2 className="text-title-2 text-ink">{t('practice.errors_title')}</h2>
          {errors.map(({ a, q }) => (
            <Card key={a.item} className="flex flex-col gap-2">
              <p lang="fr" className="text-headline text-ink">
                {q.stem}
              </p>
              <p className="flex items-start gap-2 text-callout text-ink">
                <XCircle
                  size={20}
                  strokeWidth={1.75}
                  aria-hidden="true"
                  className="shrink-0 text-danger"
                />
                <span>
                  {t('practice.your_answer')}{' '}
                  <span lang="fr">{q.choices.find((c) => c.label === a.choice)?.text ?? '—'}</span>
                </span>
              </p>
              <p className="flex items-start gap-2 text-callout text-ink">
                <CheckCircle2
                  size={20}
                  strokeWidth={1.75}
                  aria-hidden="true"
                  className="shrink-0 text-success"
                />
                <span>
                  {t('practice.right_answer')}{' '}
                  <span lang="fr">{q.choices.find((c) => c.label === q.answer)?.text}</span>
                </span>
              </p>
              {q.explanation && <p className="text-callout text-ink-muted">{q.explanation}</p>}
            </Card>
          ))}
        </section>
      )}
      {errors.length > 0 && (
        <p className="rounded-md bg-accent-soft p-4 text-callout text-ink">
          {t('practice.spaced')}
        </p>
      )}
    </Screen>
  );
}
