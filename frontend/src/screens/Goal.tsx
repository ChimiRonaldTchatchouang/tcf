import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router';
import { Button } from '../components/Button';
import { Choice } from '../components/Choice';
import { Screen } from '../components/Screen';
import { getDiagnostic, updateDiagnostic } from '../features/diagnostic/store';
import type { Profile } from '../features/diagnostic/types';

const TARGETS = [5, 6, 7, 8, 9, 10];
const MINUTES: Profile['minutes_per_day'][] = [10, 20, 30];

function isoDate(d: Date): string {
  return d.toISOString().slice(0, 10);
}

export function Goal() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const saved = getDiagnostic().profile;
  const [examDate, setExamDate] = useState(saved?.exam_date ?? '');
  const [target, setTarget] = useState(saved?.target_nclc ?? 7);
  const [minutes, setMinutes] = useState<Profile['minutes_per_day']>(saved?.minutes_per_day ?? 20);

  const tomorrow = new Date();
  tomorrow.setDate(tomorrow.getDate() + 1);
  const max = new Date();
  max.setFullYear(max.getFullYear() + 2);
  const validDate = examDate >= isoDate(tomorrow) && examDate <= isoDate(max);

  const submit = () => {
    updateDiagnostic({
      profile: { exam: 'tcf', exam_date: examDate, target_nclc: target, minutes_per_day: minutes },
    });
    navigate('/diagnostic');
  };

  return (
    <Screen
      title={t('goal.title')}
      actions={
        <Button disabled={!validDate} onClick={submit}>
          {t('goal.continue')}
        </Button>
      }
    >
      <section className="flex flex-col gap-3">
        <h2 className="text-headline text-ink">{t('goal.exam')}</h2>
        <div className="flex gap-3">
          <Choice selected onSelect={() => undefined}>
            TCF Canada
          </Choice>
          <Choice selected={false} disabled onSelect={() => undefined} hint={t('goal.soon')}>
            TEF Canada
          </Choice>
        </div>
      </section>

      <section className="flex flex-col gap-2">
        <label htmlFor="exam-date" className="text-headline text-ink">
          {t('goal.date')}
        </label>
        <input
          id="exam-date"
          type="date"
          value={examDate}
          min={isoDate(tomorrow)}
          max={isoDate(max)}
          onChange={(e) => setExamDate(e.target.value)}
          className="min-h-12 rounded-sm border-2 border-line bg-bg px-4 text-body text-ink"
        />
        <p className="text-caption text-ink-muted">{t('goal.date_hint')}</p>
      </section>

      <section className="flex flex-col gap-3">
        <h2 className="text-headline text-ink">{t('goal.target')}</h2>
        <div className="grid grid-cols-6 gap-2">
          {TARGETS.map((n) => (
            <Choice key={n} selected={target === n} onSelect={() => setTarget(n)}>
              <span className="tabular">{n}</span>
            </Choice>
          ))}
        </div>
        <p className="text-caption text-ink-muted">{t('goal.target_hint')}</p>
      </section>

      <section className="flex flex-col gap-3">
        <h2 className="text-headline text-ink">{t('goal.minutes')}</h2>
        <div className="flex gap-3">
          {MINUTES.map((m) => (
            <Choice key={m} selected={minutes === m} onSelect={() => setMinutes(m)}>
              {t('goal.minutes_value', { count: m })}
            </Choice>
          ))}
        </div>
      </section>
    </Screen>
  );
}
