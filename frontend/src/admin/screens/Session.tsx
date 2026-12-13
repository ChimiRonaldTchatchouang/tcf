import { useQuery } from '@tanstack/react-query';
import { AlertTriangle, ArrowLeft, Check, ChevronDown } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { useParams } from 'react-router';
import { cx } from '../../lib/cx';
import { SKILLS } from '../../lib/skills';
import { adminApi } from '../api';
import { fmtPct } from '../format';
import { NS } from '../i18n';
import type { QuestionDetail, SessionDetail, TaskDetail } from '../types';
import { CircleLink } from '../ui/CircleButton';
import { PageHeader } from '../ui/PageHeader';
import { Panel } from '../ui/Panel';
import { EmptyState, ErrorState, OfflineNote, PageSkeleton } from '../ui/States';
import { StatusTag } from '../ui/StatusTag';

export function SessionScreen() {
  const { t } = useTranslation(NS);
  const { id } = useParams();
  const q = useQuery({
    queryKey: ['admin', 'session', id],
    queryFn: () => adminApi<SessionDetail>(`/content/sessions/${id}`),
  });

  if (q.isPending) return <PageSkeleton />;
  if (q.isError) return <ErrorState onRetry={() => void q.refetch()} />;
  const { session, questions, tasks } = q.data;
  const Icon = SKILLS[session.skill].icon;

  return (
    <>
      <OfflineNote />
      <PageHeader
        title={session.title}
        back={
          <CircleLink
            icon={ArrowLeft}
            label={t('content.back')}
            to={`/admin/contenu?epreuve=${session.skill}`}
            tone="bg"
          />
        }
      >
        <span className="flex items-center gap-3 text-callout">
          <Icon
            size={24}
            strokeWidth={1.75}
            className={SKILLS[session.skill].colorClass}
            aria-hidden="true"
          />
          {t(`skills.${session.skill}.name`, { ns: 'translation' })}
        </span>
        <StatusTag status={session.status} />
        <span className="text-callout text-ink-muted">
          {t('content.version', { version: session.content_version })}
        </span>
      </PageHeader>

      {questions.length === 0 && tasks.length === 0 && <EmptyState text={t('content.noItems')} />}
      <ul className="flex flex-col gap-3">
        {questions.map((item) => (
          <li key={item.ref}>
            <QuestionRow item={item} />
          </li>
        ))}
      </ul>
      {tasks.map((task) => (
        <TaskCard key={task.ref} task={task} />
      ))}
    </>
  );
}

function QuestionRow({ item }: { item: QuestionDetail }) {
  const { t } = useTranslation(NS);
  const s = item.stats;
  const total = Math.max(
    1,
    item.choices.reduce((n, c) => n + c.picked, 0),
  );
  return (
    <details className="group rounded-lg bg-bg">
      <summary className="flex min-h-12 cursor-pointer list-none flex-wrap items-center gap-3 p-4">
        <span className="flex size-12 shrink-0 items-center justify-center rounded-full bg-surface text-headline tabular">
          {item.position ?? '·'}
        </span>
        <span className="rounded-full bg-surface px-2 py-1 text-caption">{item.level}</span>
        <span className="min-w-48 flex-1 text-callout">{item.stem}</span>
        {s.flag && (
          <span className="inline-flex items-center gap-1 text-caption">
            <AlertTriangle
              size={20}
              strokeWidth={1.75}
              className="text-warning"
              aria-hidden="true"
            />
            {t(`content.${s.flag}`)}
          </span>
        )}
        <span className="w-16 text-right text-headline tabular">{fmtPct(s.success_rate)}</span>
        <ChevronDown
          size={20}
          strokeWidth={1.75}
          className="text-ink-muted transition-transform group-open:rotate-180"
          aria-hidden="true"
        />
      </summary>
      <div className="flex flex-col gap-4 border-t border-line p-5">
        <p className="text-caption text-ink-muted tabular">
          {s.answers
            ? t('content.stats', {
                rate: fmtPct(s.success_rate),
                answers: s.answers,
                seconds: s.avg_seconds ?? '—',
              })
            : t('content.noStats')}
        </p>
        {item.document && (item.document.text || item.document.title) && (
          <section className="flex flex-col gap-1">
            <h3 className="text-headline">{item.document.title ?? t('content.document')}</h3>
            <p className="rounded-md bg-surface p-4 text-callout whitespace-pre-line">
              {item.document.text}
            </p>
          </section>
        )}
        {item.document?.image && (
          <section className="flex flex-col gap-2">
            <h3 className="text-headline">{t('content.image')}</h3>
            {item.document.image.url ? (
              <img
                src={item.document.image.url}
                alt={item.document.image.description ?? ''}
                className="max-w-sm rounded-md bg-surface"
              />
            ) : (
              <p className="flex items-center gap-2 text-callout">
                <AlertTriangle
                  size={20}
                  strokeWidth={1.75}
                  className="text-warning"
                  aria-hidden="true"
                />
                {t('content.imageMissing')} : {item.document.image.description}
              </p>
            )}
          </section>
        )}
        {item.audio && (
          <section className="flex flex-col gap-2">
            <h3 className="text-headline">{t('content.audio')}</h3>
            {item.audio.url ? (
              <audio
                controls
                preload="none"
                src={item.audio.url}
                className="w-full max-w-content"
              />
            ) : (
              <p className="flex items-center gap-2 text-callout">
                <AlertTriangle
                  size={20}
                  strokeWidth={1.75}
                  className="text-warning"
                  aria-hidden="true"
                />
                {t('content.audioMissing')}
              </p>
            )}
            {item.audio.script.length > 0 && (
              <details className="text-callout">
                <summary className="min-h-12 cursor-pointer content-center text-accent">
                  {t('content.script')}
                </summary>
                <ul className="flex flex-col gap-1 rounded-md bg-surface p-4">
                  {item.audio.script.map((l, i) => (
                    <li key={i}>
                      <span className="text-ink-muted">{l.voice} : </span>
                      {l.text}
                    </li>
                  ))}
                </ul>
              </details>
            )}
          </section>
        )}
        <section className="flex flex-col gap-2">
          <h3 className="text-headline">{t('content.choices')}</h3>
          <ul className="flex flex-col gap-2">
            {item.choices.map((c) => (
              <li
                key={c.label}
                className={cx(
                  'flex items-start gap-3 rounded-sm border-2 p-3',
                  c.correct ? 'border-success bg-success-soft' : 'border-line',
                )}
              >
                <span className="text-headline">{c.label}</span>
                <span className="flex-1 text-callout">
                  {c.text}
                  {c.correct && (
                    <span className="mt-1 flex items-center gap-1 text-caption text-success">
                      <Check size={20} strokeWidth={1.75} aria-hidden="true" />
                      {t('content.correct')}
                    </span>
                  )}
                </span>
                <span className="text-caption text-ink-muted tabular">
                  {t('content.picked', { count: c.picked, rate: fmtPct(c.picked / total) })}
                </span>
              </li>
            ))}
          </ul>
        </section>
        {item.explanation && (
          <section className="flex flex-col gap-1">
            <h3 className="text-headline">{t('content.explanation')}</h3>
            <p className="text-callout">{item.explanation}</p>
          </section>
        )}
        {item.rule && (
          <section className="flex flex-col gap-1">
            <h3 className="text-headline">{t('content.rule')}</h3>
            <p className="text-callout">{item.rule}</p>
          </section>
        )}
      </div>
    </details>
  );
}

function TaskCard({ task }: { task: TaskDetail }) {
  const { t } = useTranslation(NS);
  return (
    <Panel
      title={`${t('content.task', { n: task.task_no })}${task.genre ? ` · ${task.genre}` : ''}`}
      hint={
        task.min_words !== null
          ? t('content.words', { min: task.min_words, max: task.max_words })
          : t('content.times', { prep: task.prep_seconds ?? 0, speak: task.speak_seconds ?? 0 })
      }
    >
      <p className="text-body whitespace-pre-line">{task.prompt}</p>
      {Array.isArray(task.documents) && task.documents.length > 0 && (
        <pre className="overflow-auto rounded-md bg-surface p-4 text-callout whitespace-pre-wrap">
          {JSON.stringify(task.documents, null, 2)}
        </pre>
      )}
      {task.model_answer && (
        <details className="text-callout">
          <summary className="min-h-12 cursor-pointer content-center text-accent">
            {task.min_words !== null ? t('content.model') : t('content.roleCard')}
          </summary>
          <p className="rounded-md bg-surface p-4 whitespace-pre-line">{task.model_answer}</p>
        </details>
      )}
      <p className="text-caption text-ink-muted tabular">
        {task.submissions
          ? t('content.submissions', { count: task.submissions, avg: task.avg_score_20 })
          : t('content.noStats')}
      </p>
    </Panel>
  );
}
